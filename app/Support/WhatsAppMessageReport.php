<?php

namespace App\Support;

use App\Models\WhatsAppMessage;
use Illuminate\Support\Carbon;

/**
 * Explains the delivery state of one WhatsApp message.
 *
 * Meta reports delivery only through the `messages` webhook, so a message that
 * stays on "sent" with no status history means Meta accepted the request but
 * has not confirmed delivery to the handset yet.
 */
class WhatsAppMessageReport
{
    /**
     * Summarise the delivery state for the inbox.
     *
     * @return array{
     *     accepted: string|null,
     *     code: string|null,
     *     hint: string|null,
     *     waiting: bool,
     *     statuses: array<int, array{status: string, at: string|null}>
     * }
     */
    public function for(WhatsAppMessage $message): array
    {
        $error = (string) ($message->error ?? '');
        $code = preg_match('/\b(\d{1,6})\b/', $error, $matches) === 1 ? $matches[1] : null;

        $statuses = collect((array) data_get($message->meta, 'statuses', []))
            ->map(fn (mixed $status): array => [
                'status' => (string) data_get($status, 'status', ''),
                'at' => $this->timestamp(data_get($status, 'timestamp')),
            ])
            ->filter(fn (array $status): bool => $status['status'] !== '')
            ->values()
            ->all();

        $accepted = data_get($message->meta, 'messages.0.message_status');
        $accepted = is_string($accepted) && $accepted !== '' ? $accepted : null;

        return [
            'accepted' => $accepted,
            'code' => $code,
            'hint' => $this->hint($code),
            'waiting' => $message->direction === 'outbound'
                && $message->status === 'sent'
                && $statuses === [],
            'statuses' => $statuses,
        ];
    }

    /**
     * Turn a Meta error code into an operator-friendly explanation.
     */
    private function hint(?string $code): ?string
    {
        return match ($code) {
            '131026' => __('This number has not messaged you and has not opted in, so WhatsApp blocked the message.'),
            '131047' => __('The 24-hour window is closed. Only an approved template can reach this contact.'),
            '131049' => __('Meta limits marketing messages to this user, so the message was not delivered.'),
            '131000' => __('WhatsApp could not process the message. Send it again later.'),
            '131051' => __('This message type is not supported by the WhatsApp Cloud API.'),
            '132000' => __('The template expects a different number of variables. Check the parameter count.'),
            '132001' => __('This template name or language does not exist in your Meta account. Sync your templates.'),
            '132005' => __('A template variable is missing or longer than 1024 characters.'),
            '132007' => __('Meta paused this template after a policy violation.'),
            '132012' => __('A template variable contains a line break or unsupported character.'),
            '132015' => __('This template is disabled or paused in Meta Business Manager.'),
            '132016' => __('Meta rejected this template. Fix it in Meta Business Manager and sync again.'),
            '133010' => __('The WhatsApp Business account is not registered or verified.'),
            '190' => __('The WhatsApp access token is invalid or expired. Reconnect WhatsApp in Settings.'),
            '368' => __('The WhatsApp Business account is temporarily blocked for policy violations.'),
            '100' => __('Meta rejected the request parameters.'),
            default => null,
        };
    }

    /**
     * Render a webhook Unix timestamp for humans.
     */
    private function timestamp(mixed $value): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }

        return Carbon::createFromTimestamp((int) $value)->toDayDateTimeString();
    }
}
