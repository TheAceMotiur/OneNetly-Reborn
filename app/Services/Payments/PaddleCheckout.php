<?php

namespace App\Services\Payments;

use App\Models\Purchase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaddleCheckout
{
    /**
     * The currencies Paddle Billing can charge in.
     *
     * @var list<string>
     */
    private const CURRENCIES = ['USD', 'EUR', 'GBP'];

    /**
     * Whether the platform can start a Paddle checkout.
     */
    public function configured(): bool
    {
        return (bool) setting('paddle_enabled') && filled(setting('paddle_api_key'));
    }

    /**
     * Create a Paddle transaction and return its hosted checkout link.
     *
     * Paddle is a merchant of record, so it calculates and remits VAT on the
     * sale. Prices are sent inline (non-catalog), and a plan with a duration
     * becomes a recurring price so Paddle bills renewals itself.
     *
     * @return array{id: string, url: string, subscription: string|null}
     */
    public function checkout(Purchase $purchase): array
    {
        if (! $this->configured()) {
            throw new RuntimeException(__('Paddle is not configured.'));
        }

        $purchase->loadMissing(['plan']);

        $plan = $purchase->plan;
        $currency = strtoupper((string) $purchase->currency);

        if (! in_array($currency, self::CURRENCIES, true)) {
            throw new RuntimeException(__('Paddle only supports USD, EUR and GBP. Change the plan currency to one of these.'));
        }

        $recurring = $plan->durationDaysFor($purchase->billing_cycle) !== null;

        $price = [
            'description' => sprintf(
                '%s — %s',
                (string) config('app.name'),
                (string) $plan->name,
            ),
            'name' => (string) $plan->name,
            'unit_price' => [
                'amount' => (string) max(0, (int) round((float) $purchase->amount * 100)),
                'currency_code' => $currency,
            ],
            'product' => [
                'name' => (string) config('app.name').' '.(string) $plan->name,
                'tax_category' => 'saas',
                'description' => (string) __('Subscription access to :plan.', ['plan' => (string) $plan->name]),
            ],
        ];

        if ($recurring) {
            $price['billing_cycle'] = [
                'interval' => $purchase->billing_cycle === 'yearly' ? 'year' : 'month',
                'frequency' => 1,
            ];
        }

        $body = [
            'items' => [
                [
                    'quantity' => 1,
                    'price' => $price,
                ],
            ],
            'custom_data' => [
                'purchase_id' => (string) $purchase->id,
            ],
        ];

        // Keep the checkout on our own domain at /pay, where Paddle.js opens it.
        $body['checkout'] = ['url' => route('paddle.pay')];

        $response = Http::withToken((string) setting('paddle_api_key'))
            ->acceptJson()
            ->timeout(20)
            ->post($this->baseUrl().'/transactions', $body);

        if (! $response->successful()) {
            throw new RuntimeException((string) (
                $response->json('error.detail')
                ?? $response->json('error.code')
                ?? __('Paddle could not start checkout.')
            ));
        }

        $url = $response->json('data.checkout.url');

        if (blank($url)) {
            throw new RuntimeException(__('Paddle did not return a checkout link. Set a default payment link in Paddle pointing at /pay.'));
        }

        return [
            'id' => (string) $response->json('data.id'),
            'url' => (string) $url,
            'subscription' => filled($response->json('data.subscription_id'))
                ? (string) $response->json('data.subscription_id')
                : null,
        ];
    }

    /**
     * The Paddle API base URL for the configured environment.
     */
    private function baseUrl(): string
    {
        return setting('paddle_environment') === 'production'
            ? 'https://api.paddle.com'
            : 'https://sandbox-api.paddle.com';
    }
}
