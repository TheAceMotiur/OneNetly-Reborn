<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends through TextBee, which relays SMS over an Android device.
 */
class TextBeeDriver implements SmsDriver
{
    public function key(): string
    {
        return 'textbee';
    }

    public function label(): string
    {
        return 'TextBee';
    }

    public function configured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function send(string $recipient, string $body): array
    {
        try {
            $response = Http::withHeaders(['x-api-key' => $this->apiKey()])
                ->acceptJson()
                ->timeout(15)
                ->post(rtrim($this->baseUrl(), '/').'/gateway/send-sms', [
                    'recipients' => [$recipient],
                    'message' => $body,
                    ...($this->deviceId() !== '' ? ['deviceId' => $this->deviceId()] : []),
                ]);

            $batchId = $response->json('data.smsBatchId');

            if ($response->successful() && is_string($batchId)) {
                return ['ok' => true, 'id' => $batchId, 'error' => null];
            }

            return [
                'ok' => false,
                'id' => null,
                'error' => (string) ($response->json('message') ?? $response->json('error') ?? 'TextBee rejected the message.'),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => false, 'id' => null, 'error' => $exception->getMessage()];
        }
    }

    /**
     * The key saved in admin, falling back to the environment.
     */
    private function apiKey(): string
    {
        return Str::limit(trim((string) (setting('textbee_api_key') ?: config('services.textbee.api_key'))), 255, '');
    }

    /**
     * The optional Android device the key sends from.
     */
    private function deviceId(): string
    {
        return trim((string) (setting('textbee_device_id') ?: config('services.textbee.device_id')));
    }

    /**
     * The TextBee API base address.
     */
    private function baseUrl(): string
    {
        return (string) (config('services.textbee.base_url') ?: 'https://api.textbee.dev/api/v1');
    }
}
