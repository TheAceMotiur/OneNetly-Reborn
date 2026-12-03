<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sends through Vonage's SMS API.
 */
class VonageDriver implements SmsDriver
{
    public function key(): string
    {
        return 'vonage';
    }

    public function label(): string
    {
        return 'Vonage';
    }

    public function configured(): bool
    {
        return trim((string) setting('vonage_api_key')) !== ''
            && trim((string) setting('vonage_api_secret')) !== '';
    }

    public function send(string $recipient, string $body): array
    {
        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(20)
                ->post('https://rest.nexmo.com/sms/json', [
                    'api_key' => trim((string) setting('vonage_api_key')),
                    'api_secret' => trim((string) setting('vonage_api_secret')),
                    'from' => trim((string) setting('sms_from')) ?: 'Onetly',
                    'to' => $recipient,
                    'text' => $body,
                ]);

            $first = $response->json('messages.0');

            if (! $response->successful() || ! is_array($first)) {
                return [
                    'ok' => false,
                    'id' => null,
                    'error' => (string) ($response->json('error_text') ?? 'Vonage rejected the message.'),
                ];
            }

            $status = (string) ($first['status'] ?? '');

            if ($status !== '0') {
                return [
                    'ok' => false,
                    'id' => null,
                    'error' => (string) ($first['error-text'] ?? $first['error_text'] ?? 'Vonage rejected the message.'),
                ];
            }

            return [
                'ok' => true,
                'id' => (string) ($first['message-id'] ?? '') ?: null,
                'error' => null,
            ];
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => false, 'id' => null, 'error' => $exception->getMessage()];
        }
    }
}
