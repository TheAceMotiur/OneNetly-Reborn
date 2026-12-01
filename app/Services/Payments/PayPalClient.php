<?php

namespace App\Services\Payments;

use App\Models\Purchase;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PayPalClient
{
    /**
     * Currencies PayPal can charge in.
     *
     * @var list<string>
     */
    private const CURRENCIES = [
        'AUD', 'BRL', 'CAD', 'CHF', 'CNY', 'CZK', 'DKK', 'EUR', 'GBP', 'HKD',
        'HUF', 'ILS', 'JPY', 'MXN', 'MYR', 'NOK', 'NZD', 'PHP', 'PLN', 'SEK',
        'SGD', 'THB', 'TWD', 'USD',
    ];

    /**
     * Whether a PayPal Business app is configured.
     */
    public function configured(): bool
    {
        return filled(setting('paypal_client_id')) && filled(setting('paypal_client_secret'));
    }

    /**
     * Create an Orders v2 order and return its approval link.
     *
     * @return array{id: string, url: string, subscription: string|null}
     */
    public function createOrder(Purchase $purchase): array
    {
        $this->ensureConfigured();

        $currency = $this->currencyFor($purchase);

        $purchase->loadMissing('plan');

        $response = $this->request()->post($this->baseUrl().'/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => (string) $purchase->id,
                'custom_id' => (string) $purchase->id,
                'description' => sprintf(
                    '%s: %s (%s)',
                    (string) config('app.name'),
                    (string) $purchase->plan?->name,
                    $purchase->billing_cycle === 'yearly' ? __('yearly') : __('monthly'),
                ),
                'amount' => [
                    'currency_code' => $currency,
                    'value' => number_format((float) $purchase->amount, 2, '.', ''),
                ],
            ]],
            'payment_source' => [
                'paypal' => [
                    'experience_context' => [
                        'brand_name' => (string) config('app.name'),
                        'landing_page' => 'LOGIN',
                        'shipping_preference' => 'NO_SHIPPING',
                        'user_action' => 'PAY_NOW',
                        'return_url' => route('purchase.return', $purchase),
                        'cancel_url' => route('purchase.cancel'),
                    ],
                ],
            ],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), __('PayPal could not start checkout.')));
        }

        $url = $this->approvalLink((array) $response->json('links', []));

        if ($url === null) {
            throw new RuntimeException(__('PayPal did not return an approval link.'));
        }

        return [
            'id' => (string) $response->json('id'),
            'url' => $url,
            'subscription' => null,
        ];
    }

    /**
     * Create an auto-renewing subscription and return its approval link.
     *
     * @return array{id: string, url: string, subscription: string}
     */
    public function createSubscription(Purchase $purchase): array
    {
        $this->ensureConfigured();

        $currency = $this->currencyFor($purchase);

        $purchase->loadMissing('plan');

        $response = $this->request()->post($this->baseUrl().'/v1/billing/subscriptions', [
            'plan_id' => $this->createBillingPlan($purchase, $currency),
            'custom_id' => (string) $purchase->id,
            'intent' => 'SUBSCRIBE_NOW',
            'application_context' => [
                'brand_name' => (string) config('app.name'),
                'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'SUBSCRIBE_NOW',
                'return_url' => route('purchase.return', $purchase),
                'cancel_url' => route('purchase.cancel'),
            ],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), __('PayPal could not start the subscription.')));
        }

        $id = (string) $response->json('id');
        $url = $this->approvalLink((array) $response->json('links', []));

        if ($id === '' || $url === null) {
            throw new RuntimeException(__('PayPal did not return a subscription approval link.'));
        }

        return [
            'id' => $id,
            'url' => $url,
            'subscription' => $id,
        ];
    }

    /**
     * Fetch a subscription's current state from PayPal.
     *
     * @return array{id: string, status: string, payer_email: string}
     */
    public function subscription(string $subscriptionId): array
    {
        $this->ensureConfigured();

        $response = $this->request()->get(
            $this->baseUrl().'/v1/billing/subscriptions/'.rawurlencode($subscriptionId),
        );

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), __('PayPal could not load the subscription.')));
        }

        return [
            'id' => (string) $response->json('id'),
            'status' => strtoupper((string) $response->json('status')),
            'payer_email' => (string) data_get($response->json(), 'subscriber.email_address', ''),
        ];
    }

    /**
     * Create (and cache) the catalog product subscriptions are sold against.
     */
    private function productId(): string
    {
        $key = 'paypal:product:'.$this->environment();
        $cached = Cache::get($key);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = $this->request()->post($this->baseUrl().'/v1/catalogs/products', [
            'name' => mb_substr((string) config('app.name'), 0, 127),
            'type' => 'SERVICE',
            'category' => 'SOFTWARE',
        ]);

        if (! $response->successful() || blank($response->json('id'))) {
            throw new RuntimeException($this->errorMessage($response->json(), __('PayPal could not create the billing product.')));
        }

        $id = (string) $response->json('id');

        Cache::put($key, $id, now()->addDays(30));

        return $id;
    }

    /**
     * Create a monthly or yearly billing plan for one purchase.
     */
    private function createBillingPlan(Purchase $purchase, string $currency): string
    {
        $yearly = $purchase->billing_cycle === 'yearly';

        $response = $this->request()->post($this->baseUrl().'/v1/billing/plans', [
            'product_id' => $this->productId(),
            'name' => mb_substr(sprintf(
                '%s — %s (%s)',
                (string) config('app.name'),
                (string) $purchase->plan?->name,
                $yearly ? __('Yearly') : __('Monthly'),
            ), 0, 127),
            'status' => 'ACTIVE',
            'billing_cycles' => [[
                'frequency' => [
                    'interval_unit' => $yearly ? 'YEAR' : 'MONTH',
                    'interval_count' => 1,
                ],
                'tenure_type' => 'REGULAR',
                'sequence' => 1,
                // 0 keeps the subscription renewing until it is cancelled.
                'total_cycles' => 0,
                'pricing_scheme' => [
                    'fixed_price' => [
                        'value' => number_format((float) $purchase->amount, 2, '.', ''),
                        'currency_code' => $currency,
                    ],
                ],
            ]],
            'payment_preferences' => [
                'auto_bill_outstanding' => true,
                'payment_failure_threshold' => 2,
            ],
        ]);

        $id = (string) $response->json('id');

        if (! $response->successful() || $id === '') {
            throw new RuntimeException($this->errorMessage($response->json(), __('PayPal could not create the billing plan.')));
        }

        return $id;
    }

    /**
     * The first usable approval link in a PayPal response.
     *
     * @param  array<int, mixed>  $links
     */
    private function approvalLink(array $links): ?string
    {
        foreach (['payer-action', 'approve'] as $rel) {
            foreach ($links as $link) {
                if (is_array($link) && ($link['rel'] ?? null) === $rel && filled($link['href'] ?? null)) {
                    return (string) $link['href'];
                }
            }
        }

        return null;
    }

    /**
     * Return the purchase currency, or fail when PayPal cannot charge it.
     */
    private function currencyFor(Purchase $purchase): string
    {
        $currency = strtoupper((string) $purchase->currency);

        if (! in_array($currency, self::CURRENCIES, true)) {
            throw new RuntimeException(__('PayPal does not support :currency. Use a plan priced in GBP, USD or EUR.', ['currency' => $currency]));
        }

        return $currency;
    }

    /**
     * Capture an approved order and normalise the result.
     *
     * @return array{order_id: string, status: string, capture_id: string, amount: float, currency: string, payer_email: string}
     */
    public function capture(string $orderId): array
    {
        $this->ensureConfigured();

        $response = $this->request()
            ->withBody('{}', 'application/json')
            ->post($this->baseUrl().'/v2/checkout/orders/'.rawurlencode($orderId).'/capture');

        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response->json(), __('PayPal could not capture the payment.')));
        }

        $capture = (array) data_get($response->json(), 'purchase_units.0.payments.captures.0', []);

        return [
            'order_id' => (string) ($response->json('id') ?? $orderId),
            'status' => strtoupper((string) $response->json('status')),
            'capture_id' => (string) ($capture['id'] ?? ''),
            'amount' => (float) data_get($capture, 'amount.value', 0),
            'currency' => strtoupper((string) data_get($capture, 'amount.currency_code', '')),
            'payer_email' => (string) data_get($response->json(), 'payment_source.paypal.email_address', ''),
        ];
    }

    /**
     * Ask PayPal whether a webhook notification really came from them.
     *
     * @param  array<string, string|null>  $headers
     * @param  array<string, mixed>  $event
     */
    public function verifyWebhook(array $headers, array $event): bool
    {
        $webhookId = (string) setting('paypal_webhook_id');

        if ($webhookId === '' || ! $this->configured()) {
            return false;
        }

        $response = $this->request()->post($this->baseUrl().'/v1/notifications/verify-webhook-signature', [
            'auth_algo' => (string) ($headers['auth_algo'] ?? ''),
            'cert_url' => (string) ($headers['cert_url'] ?? ''),
            'transmission_id' => (string) ($headers['transmission_id'] ?? ''),
            'transmission_sig' => (string) ($headers['transmission_sig'] ?? ''),
            'transmission_time' => (string) ($headers['transmission_time'] ?? ''),
            'webhook_id' => $webhookId,
            'webhook_event' => $event,
        ]);

        return $response->successful()
            && $response->json('verification_status') === 'SUCCESS';
    }

    /**
     * Check the client ID and secret by requesting an OAuth token.
     */
    public function verifyCredentials(): void
    {
        $this->ensureConfigured();
        $this->requestToken(fresh: true);
    }

    /**
     * The PayPal REST base URL for the configured environment.
     */
    public function baseUrl(): string
    {
        return setting('paypal_environment') === 'production'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    /**
     * An authenticated request to the PayPal REST API.
     */
    private function request(): PendingRequest
    {
        return Http::withToken($this->accessToken())
            ->withHeaders(['PayPal-Request-Id' => (string) Str::uuid()])
            ->acceptJson()
            ->timeout(20);
    }

    /**
     * A cached OAuth access token, refreshed shortly before it expires.
     */
    private function accessToken(): string
    {
        $key = 'paypal:token:'.$this->environment();
        $cached = Cache::get($key);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $token = $this->requestToken();

        Cache::put($key, $token, now()->addMinutes(8));

        return $token;
    }

    /**
     * Request a client-credentials token from PayPal.
     */
    private function requestToken(bool $fresh = false): string
    {
        $response = Http::withBasicAuth(
            (string) setting('paypal_client_id'),
            (string) setting('paypal_client_secret'),
        )
            ->asForm()
            ->acceptJson()
            ->timeout(15)
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (! $response->successful() || blank($response->json('access_token'))) {
            throw new RuntimeException($this->errorMessage($response->json(), __('PayPal rejected the client ID or secret.')));
        }

        return (string) $response->json('access_token');
    }

    private function ensureConfigured(): void
    {
        if (! $this->configured()) {
            throw new RuntimeException(__('PayPal Business credentials are not configured.'));
        }
    }

    private function environment(): string
    {
        return setting('paypal_environment') === 'production' ? 'production' : 'sandbox';
    }

    /**
     * Pull a readable message out of a PayPal error payload.
     *
     * @param  array<string, mixed>|null  $payload
     */
    private function errorMessage(?array $payload, string $fallback): string
    {
        $message = data_get($payload, 'error_description')
            ?? data_get($payload, 'message')
            ?? data_get($payload, 'details.0.description');

        return filled($message) ? (string) $message : $fallback;
    }
}
