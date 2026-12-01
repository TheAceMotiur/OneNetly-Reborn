<?php

namespace App\Services\Payments;

use App\Models\Purchase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripeCheckout
{
    /**
     * Whether the platform can start a Stripe checkout.
     */
    public function configured(): bool
    {
        return (bool) setting('stripe_enabled') && filled(setting('stripe_secret_key'));
    }

    /**
     * Create a hosted Checkout Session for a pending purchase.
     *
     * The plan's billing period decides between a one-off payment and an
     * automatically renewing subscription.
     *
     * @return array{id: string, url: string, subscription: string|null}
     */
    public function session(Purchase $purchase): array
    {
        if (! $this->configured()) {
            throw new RuntimeException(__('Stripe is not configured.'));
        }

        $purchase->loadMissing(['plan']);

        $plan = $purchase->plan;
        $recurring = $plan->durationDaysFor($purchase->billing_cycle) !== null;

        $params = [
            'mode' => $recurring ? 'subscription' : 'payment',
            'success_url' => route('purchase.return', $purchase).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('purchase.cancel'),
            'client_reference_id' => (string) $purchase->id,
            'metadata[purchase_id]' => (string) $purchase->id,
            'line_items[0][quantity]' => 1,
            'line_items[0][price_data][currency]' => strtolower((string) $purchase->currency),
            'line_items[0][price_data][unit_amount]' => (int) round((float) $purchase->amount * 100),
            'line_items[0][price_data][product_data][name]' => sprintf(
                '%s — %s',
                (string) config('app.name'),
                (string) $plan->name,
            ),
        ];

        if ($recurring) {
            $params['line_items[0][price_data][recurring][interval]'] = $purchase->billing_cycle === 'yearly' ? 'year' : 'month';
            $params['subscription_data[metadata][purchase_id]'] = (string) $purchase->id;
        }

        if (filled($purchase->payer_email)) {
            $params['customer_email'] = (string) $purchase->payer_email;
        }

        $response = Http::withToken((string) setting('stripe_secret_key'))
            ->asForm()
            ->acceptJson()
            ->timeout(20)
            ->post($this->baseUrl().'/v1/checkout/sessions', $params);

        if (! $response->successful()) {
            throw new RuntimeException((string) ($response->json('error.message') ?? __('Stripe could not start checkout.')));
        }

        return [
            'id' => (string) $response->json('id'),
            'url' => (string) $response->json('url'),
            'subscription' => filled($response->json('subscription')) ? (string) $response->json('subscription') : null,
        ];
    }

    /**
     * The Stripe API base URL.
     */
    private function baseUrl(): string
    {
        return rtrim((string) config('services.stripe.base_url', 'https://api.stripe.com'), '/');
    }
}
