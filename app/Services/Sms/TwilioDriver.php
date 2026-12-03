<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Sends through Twilio's Programmable Messaging REST API.
 */
class TwilioDriver implements SmsDriver
{
    public function key(): string
    {
        return 'twilio';
    }

    public function label(): string
    {
        return 'Twilio';
    }

    public function configured(): bool
    {
        return $this->accountSid() !== ''
            && trim((string) setting('twilio_auth_token')) !== ''
            && trim((string) setting('sms_from')) !== '';
    }

    public function send(string $recipient, string $body): array
    {
        $sid = $this->accountSid();

        try {
            $response = Http::withBasicAuth($sid, trim((string) setting('twilio_auth_token')))
                ->asForm()
                ->acceptJson()
                ->timeout(20)
                ->post('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($sid).'/Messages.json', [
                    'From' => trim((string) setting('sms_from')),
                    'To' => $recipient,
                    'Body' => $body,
                ]);

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'id' => null,
                    'error' => (string) ($response->json('message') ?? 'Twilio rejected the message.'),
                ];
            }

            $messageSid = $response->json('sid');

            return [
                'ok' => is_string($messageSid) && $messageSid !== '',
                'id' => is_string($messageSid) ? $messageSid : null,
                'error' => is_string($messageSid) && $messageSid !== '' ? null : 'Twilio did not return a message id.',
            ];
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => false, 'id' => null, 'error' => $exception->getMessage()];
        }
    }

    /**
     * The Twilio account SID saved in admin.
     */
    private function accountSid(): string
    {
        return trim((string) setting('twilio_account_sid'));
    }
}
