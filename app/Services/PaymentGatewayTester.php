<?php

namespace App\Services;

use App\Services\Payments\PayPalClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class PaymentGatewayTester
{
    /**
     * Check the saved credentials for one gateway without taking a payment.
     *
     * @return array{ok: bool, message: string}
     */
    public function test(string $provider): array
    {
        try {
            return match ($provider) {
                'paypal' => $this->paypal(),
                'stripe' => $this->stripe(),
                'paddle' => $this->paddle(),
                'square' => $this->square(),
                default => ['ok' => false, 'message' => __('Unknown payment provider.')],
            };
        } catch (Throwable $exception) {
            report($exception);

            return [
                'ok' => false,
                'message' => __('The provider could not be reached. Check the server connection and try again.'),
            ];
        }
    }

    /**
     * PayPal uses a plain payment address, so there is nothing to authenticate.
     *
     * @return array{ok: bool, message: string}
     */
    private function paypal(): array
    {
        $client = app(PayPalClient::class);

        if (! $client->configured()) {
            return ['ok' => false, 'message' => __('Add a PayPal client ID and secret first.')];
        }

        try {
            $client->verifyCredentials();

            return [
                'ok' => true,
                'message' => __('PayPal accepted the client ID and secret (:environment).', [
                    'environment' => setting('paypal_environment') === 'production' ? __('live') : __('sandbox'),
                ]),
            ];
        } catch (RuntimeException $exception) {
            return ['ok' => false, 'message' => $exception->getMessage()];
        }
    }

    /**
     * Read the Stripe balance to prove the secret key works.
     *
     * @return array{ok: bool, message: string}
     */
    private function stripe(): array
    {
        $key = (string) setting('stripe_secret_key');

        if ($key === '') {
            return ['ok' => false, 'message' => __('Add a Stripe secret key first.')];
        }

        $response = Http::withToken($key)
            ->acceptJson()
            ->timeout(15)
            ->get(rtrim((string) config('services.stripe.base_url', 'https://api.stripe.com'), '/').'/v1/balance');

        if ($response->successful()) {
            return [
                'ok' => true,
                'message' => __('Stripe accepted the key (:mode mode).', [
                    'mode' => str_starts_with($key, 'sk_live') ? __('live') : __('test'),
                ]),
            ];
        }

        return [
            'ok' => false,
            'message' => (string) ($response->json('error.message') ?? __('Stripe rejected the key.')),
        ];
    }

    /**
     * List one transaction to prove the Paddle API key works.
     *
     * @return array{ok: bool, message: string}
     */
    private function paddle(): array
    {
        $key = (string) setting('paddle_api_key');

        if ($key === '') {
            return ['ok' => false, 'message' => __('Add a Paddle API key first.')];
        }

        $environment = setting('paddle_environment') === 'production' ? 'production' : 'sandbox';
        $base = $environment === 'production'
            ? 'https://api.paddle.com'
            : 'https://sandbox-api.paddle.com';

        $response = Http::withToken($key)
            ->acceptJson()
            ->timeout(15)
            ->get($base.'/transactions', ['per_page' => 1]);

        if ($response->successful()) {
            return ['ok' => true, 'message' => __('Paddle accepted the API key (:environment).', ['environment' => $environment])];
        }

        return [
            'ok' => false,
            'message' => (string) (
                $response->json('error.detail')
                ?? $response->json('error.code')
                ?? __('Paddle rejected the API key.')
            ),
        ];
    }

    /**
     * Read the configured Square location to prove the token and location work.
     *
     * @return array{ok: bool, message: string}
     */
    private function square(): array
    {
        $token = (string) setting('square_access_token');
        $location = (string) setting('square_location_id');

        if ($token === '') {
            return ['ok' => false, 'message' => __('Add a Square access token first.')];
        }

        if ($location === '') {
            return ['ok' => false, 'message' => __('Add a Square location ID first.')];
        }

        $base = setting('square_environment') === 'production'
            ? 'https://connect.squareup.com'
            : 'https://connect.squareupsandbox.com';

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(15)
            ->get($base.'/v2/locations/'.rawurlencode($location));

        if ($response->successful()) {
            $name = $response->json('location.name');

            return [
                'ok' => true,
                'message' => filled($name)
                    ? __('Square is connected to :name.', ['name' => (string) $name])
                    : __('Square accepted the token and location.'),
            ];
        }

        if ($response->status() === 404) {
            return ['ok' => false, 'message' => __('Square could not find that location ID.')];
        }

        return [
            'ok' => false,
            'message' => (string) (
                $response->json('errors.0.detail')
                ?? __('Square rejected the access token.')
            ),
        ];
    }
}
