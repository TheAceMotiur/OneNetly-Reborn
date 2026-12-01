<?php

namespace App\Services\Payments;

use App\Models\Purchase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SquareCheckout
{
    /**
     * Whether the platform can start a Square checkout.
     */
    public function configured(): bool
    {
        return (bool) setting('square_enabled')
            && filled(setting('square_access_token'))
            && filled(setting('square_location_id'));
    }

    /**
     * Create a hosted Square payment link for a pending purchase.
     *
     * @return array{id: string, url: string, order_id: string|null}
     */
    public function link(Purchase $purchase): array
    {
        if (! $this->configured()) {
            throw new RuntimeException(__('Square is not configured.'));
        }

        $purchase->loadMissing(['plan']);

        $payload = [
            'idempotency_key' => 'purchase-'.$purchase->id,
            'order' => [
                'location_id' => (string) setting('square_location_id'),
                'reference_id' => (string) $purchase->id,
                'line_items' => [[
                    'name' => sprintf(
                        '%s — %s',
                        (string) config('app.name'),
                        (string) $purchase->plan->name,
                    ),
                    'quantity' => '1',
                    'base_price_money' => [
                        'amount' => (int) round((float) $purchase->amount * 100),
                        'currency' => strtoupper((string) $purchase->currency),
                    ],
                ]],
            ],
            'checkout_options' => [
                'redirect_url' => route('purchase.return', $purchase),
                'ask_for_shipping_address' => false,
            ],
        ];

        if (filled($purchase->payer_email)) {
            $payload['pre_populated_data'] = ['buyer_email' => (string) $purchase->payer_email];
        }

        $response = Http::withToken((string) setting('square_access_token'))
            ->withHeaders(['Square-Version' => (string) config('services.square.api_version')])
            ->acceptJson()
            ->timeout(20)
            ->post($this->baseUrl().'/v2/online-checkout/payment-links', $payload);

        if (! $response->successful()) {
            throw new RuntimeException((string) (data_get($response->json(), 'errors.0.detail') ?? __('Square could not start checkout.')));
        }

        return [
            'id' => (string) $response->json('payment_link.id'),
            'url' => (string) $response->json('payment_link.url'),
            'order_id' => filled($response->json('payment_link.order_id'))
                ? (string) $response->json('payment_link.order_id')
                : null,
        ];
    }

    /**
     * The Square API base URL for the selected environment.
     */
    private function baseUrl(): string
    {
        $key = setting('square_environment') === 'production' ? 'production_url' : 'sandbox_url';

        return rtrim((string) config('services.square.'.$key), '/');
    }
}
