<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class WhatsAppEmbeddedSignup
{
    /**
     * Whether the platform Meta app can run the embedded signup.
     */
    public function isConfigured(): bool
    {
        return filled(setting('whatsapp_config_id'))
            && filled(setting('facebook_app_id'))
            && filled(setting('facebook_app_secret'));
    }

    /**
     * Exchange the signup code for a token and save the chosen number.
     *
     * @return array{ok: bool, message: string}
     */
    public function connect(User $account, string $code, string $wabaId, string $phoneNumberId): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'message' => __('Embedded signup is not configured yet. Ask an administrator to add the Meta app ID and configuration ID.'),
            ];
        }

        try {
            $token = $this->exchangeCode($code);

            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(20)
                ->get($this->baseUrl().'/'.rawurlencode($phoneNumberId), [
                    'fields' => 'display_phone_number,verified_name',
                ]);

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'message' => (string) ($response->json('error.message') ?? __('Meta rejected the WhatsApp number.')),
                ];
            }

            $number = $response->json('display_phone_number');

            $account->update([
                'whatsapp_enabled' => true,
                'whatsapp_phone_number_id' => $phoneNumberId,
                'whatsapp_business_account_id' => $wabaId,
                'whatsapp_access_token' => $token,
                'whatsapp_display_number' => filled($number)
                    ? (string) $number
                    : $account->whatsapp_display_number,
            ]);

            return [
                'ok' => true,
                'message' => __('WhatsApp is connected to :number.', [
                    'number' => filled($number) ? (string) $number : __('your number'),
                ]),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return [
                'ok' => false,
                'message' => __('Could not finish the WhatsApp connection. Please try again.'),
            ];
        }
    }

    /**
     * Swap the signup code for a business access token.
     */
    private function exchangeCode(string $code): string
    {
        $response = Http::acceptJson()
            ->timeout(20)
            ->get($this->baseUrl().'/oauth/access_token', [
                'client_id' => (string) setting('facebook_app_id'),
                'client_secret' => (string) setting('facebook_app_secret'),
                'code' => $code,
            ]);

        if (! $response->successful() || blank($response->json('access_token'))) {
            throw new RuntimeException((string) ($response->json('error.message') ?? __('Meta did not return an access token.')));
        }

        return (string) $response->json('access_token');
    }

    /**
     * The Graph API base URL for the configured version.
     */
    private function baseUrl(): string
    {
        $version = (string) (setting('whatsapp_api_version') ?: 'v21.0');

        return 'https://graph.facebook.com/'.trim($version, '/');
    }
}
