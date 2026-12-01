<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanCoupon;
use App\Services\Payments\PaymentGateways;
use App\Services\PayPalCheckout;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PricingController extends Controller
{
    /** Show the pricing page with available plans and the applied coupon. */
    public function index(Request $request, PayPalCheckout $paypal, PaymentGateways $gateways): Response
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->get();

        $user = $request->user();
        $subscribedTools = $user?->availableTools() ?? [];
        $hasBundle = $user?->activePlans()->contains(fn (Plan $plan): bool => $plan->isBundlePlan()) ?? false;

        $cycle = $request->query('cycle') === 'yearly' ? 'yearly' : 'monthly';
        $code = trim((string) $request->query('code', ''));

        $appliedCoupon = null;
        $coupon = null;

        if ($code !== '') {
            $candidate = PlanCoupon::lookup($code);
            $reason = $candidate === null
                ? __('That coupon code is not valid.')
                : $candidate->unavailableReason();

            if ($candidate !== null && $reason === null) {
                $appliedCoupon = $candidate;
                $coupon = [
                    'code' => $candidate->code,
                    'valid' => true,
                    'label' => $candidate->label(),
                    'message' => __(':code applied — :label.', ['code' => $candidate->code, 'label' => $candidate->label()]),
                ];
            } else {
                $coupon = [
                    'code' => strtoupper($code),
                    'valid' => false,
                    'label' => null,
                    'message' => $reason,
                ];
            }
        }

        return Inertia::render('pricing/Index', [
            'plans' => $plans->map(fn (Plan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
                'type' => $plan->typeDisplayName(),
                'plan_type' => $plan->plan_type,
                'tool' => $plan->tool,
                'tool_label' => $plan->toolLabel(),
                'is_tool' => $plan->isToolPlan(),
                'is_bundle' => $plan->isBundlePlan(),
                'is_subscribed' => $plan->isToolPlan()
                    ? in_array($plan->tool, $subscribedTools, true)
                    : $plan->isBundlePlan() && $hasBundle,
                'price' => $plan->displayPrice(),
                'numeric_price' => (float) $plan->price,
                'yearly_price' => $plan->hasYearlyPrice()
                    ? number_format((float) $plan->yearly_price, 2).' '.$plan->currency
                    : null,
                'currency' => $plan->currency,
                'features' => $plan->featureList(),
                'is_free' => $plan->isFree(),
                'has_custom_domain' => $plan->has_custom_domain,
                'has_analytics' => $plan->has_analytics,
                'has_all_tools' => $plan->has_all_tools,
                'max_links' => $plan->max_links,
                'max_restaurants' => $plan->max_restaurants,
                'duration_days' => $plan->duration_days,
                'duration_label' => $plan->durationLabel(),
                'trial_days' => (int) ($plan->trial_days ?? 0),
                'can_trial' => $plan->hasTrial(),
                'yearly_savings' => $plan->yearlySavingsPercent(),
                'rates' => [
                    'monthly' => $this->rates($plan, 'monthly', $appliedCoupon),
                    'yearly' => $this->rates($plan, 'yearly', $appliedCoupon),
                ],
            ])->all(),
            'cycle' => $cycle,
            'coupon' => $coupon,
            'trialUsed' => $user?->hasUsedTrial() ?? false,
            'paypalConfigured' => $paypal->configured(),
            'paymentProviders' => $gateways->available(),
            'paymentsEnabled' => (bool) setting('payments_enabled'),
            'currentPlanId' => $user?->currentPlan()?->id,
            'subscribedTools' => $subscribedTools,
            'hasBundle' => $hasBundle,
        ]);
    }

    /**
     * The list, discount and payable amount for one billing cycle.
     *
     * @return array{list: float, discount: float, total: float}
     */
    private function rates(Plan $plan, string $cycle, ?PlanCoupon $coupon): array
    {
        $list = round($plan->priceFor($cycle), 2);
        $discount = $coupon?->discountFor($list) ?? 0.0;

        return [
            'list' => $list,
            'discount' => $discount,
            'total' => round(max(0, $list - $discount), 2),
        ];
    }
}
