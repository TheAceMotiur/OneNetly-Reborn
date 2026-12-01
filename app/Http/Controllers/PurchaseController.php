<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\PlanCoupon;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Payments\PaddleCheckout;
use App\Services\Payments\PaymentGateways;
use App\Services\Payments\PayPalClient;
use App\Services\Payments\SquareCheckout;
use App\Services\Payments\StripeCheckout;
use App\Services\PayPalCheckout;
use App\Services\PurchaseActivator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PurchaseController extends Controller
{
    /**
     * Show the purchase history of the signed-in user.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $purchases = $user->purchases()
            ->with('plan')
            ->latest('id')
            ->get();

        return Inertia::render('purchases/Index', [
            'purchases' => $purchases->map(fn (Purchase $purchase): array => [
                'id' => $purchase->id,
                'plan_name' => $purchase->plan->name,
                'plan_type' => $purchase->plan->typeDisplayName(),
                'amount' => $purchase->displayAmount(),
                'discount' => $purchase->discount_amount > 0
                    ? number_format($purchase->discount_amount, 2).' '.$purchase->currency
                    : null,
                'cycle' => $purchase->cycleLabel(),
                'is_trial' => $purchase->is_trial,
                'status' => $purchase->statusDisplay(),
                'status_class' => $purchase->statusClass(),
                'provider' => $purchase->providerLabel(),
                'transaction_id' => $purchase->provider_reference ?? $purchase->paypal_transaction_id,
                'payment_date' => $purchase->payment_date?->toDateString(),
                'access' => $purchase->accessLabel(),
                'created_at' => $purchase->created_at?->toDateString(),
            ])->all(),
        ]);
    }

    /**
     * Start a purchase by sending the buyer to the owner's PayPal checkout.
     */
    public function store(Request $request, PayPalCheckout $paypal, PaymentGateways $gateways): RedirectResponse|SymfonyResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'cycle' => ['nullable', 'string', Rule::in(['monthly', 'yearly'])],
            'code' => ['nullable', 'string', 'max:40'],
            'provider' => ['nullable', 'string', Rule::in(['paypal', 'stripe', 'paddle', 'square'])],
        ]);

        /** @var Plan $plan */
        $plan = Plan::query()->findOrFail($data['plan_id']);

        /** @var User $user */
        $user = $request->user();

        $cycle = $data['cycle'] ?? 'monthly';

        if ($cycle === 'yearly' && ! $plan->hasYearlyPrice()) {
            $cycle = 'monthly';
        }

        $alreadyOwned = $plan->isToolPlan()
            ? $user->hasToolAccess((string) $plan->tool)
            : $plan->isBundlePlan() && $user->activePlans()->contains(fn (Plan $active): bool => $active->isBundlePlan());

        if ($alreadyOwned) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __('You already have access to :plan.', ['plan' => $plan->name]),
            ]);

            return to_route('pricing.index');
        }

        if ($plan->isFree()) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('The :plan plan is free and already available to everyone.', ['plan' => $plan->name]),
            ]);

            return to_route('pricing.index');
        }

        $coupon = PlanCoupon::lookup($data['code'] ?? null);
        $couponError = $coupon?->unavailableReason();

        if ($coupon !== null && $couponError !== null) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $couponError,
            ]);

            return to_route('pricing.index', ['code' => $coupon->code, 'cycle' => $cycle]);
        }

        $subtotal = round($plan->priceFor($cycle), 2);
        $discount = $coupon?->discountFor($subtotal) ?? 0.0;
        $total = round(max(0, $subtotal - $discount), 2);

        $attributes = [
            'plan_id' => $plan->id,
            'coupon_id' => $coupon?->id,
            'amount' => $total,
            'list_amount' => $subtotal,
            'discount_amount' => $discount,
            'billing_cycle' => $cycle,
            'currency' => $plan->currency,
            'payer_email' => $user->email,
        ];

        if (! setting('payments_enabled') && $total > 0) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Payments are temporarily disabled. Please try again later.'),
            ]);

            return to_route('pricing.index');
        }

        $providers = $gateways->available();

        if ($total > 0 && $providers === []) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Payments are not configured yet. Please try again later.'),
            ]);

            return to_route('pricing.index');
        }

        $requested = (string) ($data['provider'] ?? '');
        $provider = array_key_exists($requested, $providers)
            ? $requested
            : (string) (array_key_first($providers) ?? 'paypal');

        $purchase = $user->purchases()->create([
            ...$attributes,
            'payment_provider' => $provider,
            'status' => PurchaseStatus::Pending,
        ]);

        $coupon?->increment('used_count');

        if ($total <= 0) {
            $purchase->update([
                'status' => PurchaseStatus::Completed,
                'payment_date' => now(),
                'expires_at' => $this->expiresAt($plan, $cycle),
            ]);

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Your coupon covered the full amount. :plan is active now.', ['plan' => $plan->name]),
            ]);

            return to_route('pricing.index');
        }

        return $this->redirectToProvider($provider, $purchase, $paypal);
    }

    /**
     * Send the buyer to the hosted checkout of the chosen provider.
     */
    private function redirectToProvider(string $provider, Purchase $purchase, PayPalCheckout $paypal): RedirectResponse|SymfonyResponse
    {
        try {
            if ($provider === 'stripe') {
                $session = app(StripeCheckout::class)->session($purchase);

                $purchase->update([
                    'provider_reference' => $session['id'],
                    'provider_subscription_id' => $session['subscription'],
                ]);

                return Inertia::location($session['url']);
            }

            if ($provider === 'paddle') {
                $checkout = app(PaddleCheckout::class)->checkout($purchase);

                $purchase->update([
                    'provider_reference' => $checkout['id'],
                    'provider_subscription_id' => $checkout['subscription'],
                ]);

                return Inertia::location($checkout['url']);
            }

            if ($provider === 'square') {
                $link = app(SquareCheckout::class)->link($purchase);

                $purchase->update([
                    'provider_reference' => $link['order_id'] ?? $link['id'],
                ]);

                return Inertia::location($link['url']);
            }

            $checkout = $paypal->checkout($purchase);

            $purchase->update([
                'provider_reference' => $checkout['id'],
                'provider_subscription_id' => $checkout['subscription'],
            ]);

            return Inertia::location($checkout['url']);
        } catch (RuntimeException $exception) {
            report($exception);

            $purchase->update(['status' => PurchaseStatus::Failed]);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __(':provider could not start checkout. Please try another payment method.', [
                    'provider' => ucfirst($provider),
                ]),
            ]);

            return to_route('pricing.index');
        }
    }

    /**
     * Start a free trial of a paid plan without any payment.
     */
    public function trial(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        /** @var User $user */
        $user = $request->user();

        if (! $plan->hasTrial()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __(':plan does not include a free trial.', ['plan' => $plan->name]),
            ]);

            return to_route('pricing.index');
        }

        if ($user->hasUsedTrial()) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __('You have already used your free trial. Pick a plan to keep going.'),
            ]);

            return to_route('pricing.index');
        }

        if ($user->currentPlan()?->id === $plan->id) {
            Inertia::flash('toast', [
                'type' => 'info',
                'message' => __('You are already on the :plan plan.', ['plan' => $plan->name]),
            ]);

            return to_route('pricing.index');
        }

        $user->purchases()->create([
            'plan_id' => $plan->id,
            'status' => PurchaseStatus::Completed,
            'amount' => 0,
            'list_amount' => (float) $plan->price,
            'discount_amount' => 0,
            'billing_cycle' => 'monthly',
            'is_trial' => true,
            'currency' => $plan->currency,
            'payer_email' => $user->email,
            'payment_date' => now(),
            'expires_at' => now()->addDays((int) $plan->trial_days),
        ]);

        $user->trial_used_at = now();
        $user->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Your :days-day :plan trial has started. No card needed.', [
                'days' => $plan->trial_days,
                'plan' => $plan->name,
            ]),
        ]);

        return to_route('dashboard');
    }

    /**
     * Show the confirmation screen after the buyer returns from PayPal.
     */
    public function getReturn(Request $request, Purchase $purchase): Response
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $purchase->user_id === $user->id || $user->is_admin,
            403,
        );

        $this->completePayPalCheckout($request, $purchase);

        return Inertia::render('purchases/Return', [
            'purchase' => [
                'id' => $purchase->id,
                'plan_name' => $purchase->plan->name,
                'amount' => $purchase->displayAmount(),
                'status' => $purchase->statusDisplay(),
            ],
        ]);
    }

    /**
     * Finish the PayPal payment that brought the buyer back.
     *
     * Subscriptions are confirmed with the subscription API; one-off plans
     * capture their approved order.
     */
    private function completePayPalCheckout(Request $request, Purchase $purchase): void
    {
        $client = app(PayPalClient::class);

        if ($purchase->payment_provider !== 'paypal'
            || $purchase->status !== PurchaseStatus::Pending
            || ! $client->configured()) {
            return;
        }

        $subscriptionId = (string) $request->query('subscription_id', '');

        if ($subscriptionId !== '' && $purchase->provider_subscription_id === $subscriptionId) {
            $this->activatePayPalSubscription($client, $purchase, $subscriptionId);

            return;
        }

        $orderId = (string) $request->query('token', '');

        if ($orderId === '' || $purchase->provider_reference !== $orderId) {
            return;
        }

        try {
            $capture = $client->capture($orderId);

            if ($capture['status'] !== 'COMPLETED') {
                return;
            }

            if ($capture['currency'] !== '' && strtoupper($capture['currency']) !== strtoupper((string) $purchase->currency)) {
                return;
            }

            if (round((float) $purchase->amount, 2) > $capture['amount'] + 0.01) {
                return;
            }

            app(PurchaseActivator::class)->activate($purchase, [
                'payment_provider' => 'paypal',
                'provider_reference' => $orderId,
                ...($capture['capture_id'] !== '' ? ['paypal_transaction_id' => $capture['capture_id']] : []),
                ...($capture['payer_email'] !== '' ? ['payer_email' => $capture['payer_email']] : []),
            ]);

            $purchase->refresh();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Activate a purchase once PayPal reports its subscription active.
     */
    private function activatePayPalSubscription(PayPalClient $client, Purchase $purchase, string $subscriptionId): void
    {
        try {
            $subscription = $client->subscription($subscriptionId);

            if ($subscription['status'] !== 'ACTIVE') {
                return;
            }

            app(PurchaseActivator::class)->activate($purchase, [
                'payment_provider' => 'paypal',
                'provider_reference' => $subscriptionId,
                'provider_subscription_id' => $subscriptionId,
                ...($subscription['payer_email'] !== '' ? ['payer_email' => $subscription['payer_email']] : []),
            ]);

            $purchase->refresh();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Send the buyer back to pricing after cancelling on PayPal.
     */
    public function getCancel(): RedirectResponse
    {
        Inertia::flash('toast', [
            'type' => 'info',
            'message' => __('Payment cancelled. You have not been charged.'),
        ]);

        return to_route('pricing.index');
    }

    /**
     * When access bought for this billing cycle should end.
     */
    private function expiresAt(Plan $plan, string $cycle): ?Carbon
    {
        $days = $plan->durationDaysFor($cycle);

        return $days === null ? null : Carbon::now()->addDays($days);
    }
}
