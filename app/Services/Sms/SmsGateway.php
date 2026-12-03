<?php

namespace App\Services\Sms;

use App\Models\Order;
use App\Models\Profile;
use App\Models\Reservation;
use App\Models\SmsContact;
use App\Models\SmsMessage;
use Illuminate\Support\Str;

/**
 * Chooses the configured SMS provider and keeps one delivery ledger.
 *
 * Every driver produces its own id, so the provider name is stored with each
 * message and the admin can switch gateways without losing history.
 */
class SmsGateway
{
    public function __construct(
        private readonly TextBeeDriver $textBee,
        private readonly TwilioDriver $twilio,
        private readonly VonageDriver $vonage,
    ) {}

    /**
     * Every driver keyed by its setting value.
     *
     * @return array<string, SmsDriver>
     */
    public function drivers(): array
    {
        return [
            $this->textBee->key() => $this->textBee,
            $this->twilio->key() => $this->twilio,
            $this->vonage->key() => $this->vonage,
        ];
    }

    /**
     * The provider saved in admin, or TextBee when the value is unknown.
     */
    public function providerKey(): string
    {
        $provider = strtolower(trim((string) setting('sms_provider')));

        return array_key_exists($provider, $this->drivers()) ? $provider : $this->textBee->key();
    }

    /**
     * The driver selected by the saved provider.
     */
    public function driver(?string $key = null): SmsDriver
    {
        $drivers = $this->drivers();
        $key ??= $this->providerKey();

        return $drivers[$key] ?? $this->textBee;
    }

    /**
     * Whether sending is switched on and the selected provider has credentials.
     */
    public function enabled(): bool
    {
        return (bool) setting('sms_enabled') && $this->driver()->configured();
    }

    /**
     * The provider state the dashboards show.
     *
     * @return array{provider: string, label: string, configured: bool, enabled: bool}
     */
    public function status(): array
    {
        $driver = $this->driver();

        return [
            'provider' => $driver->key(),
            'label' => $driver->label(),
            'configured' => $driver->configured(),
            'enabled' => (bool) setting('sms_enabled'),
        ];
    }

    /**
     * Send one text and record what happened.
     */
    public function send(
        ?Profile $profile,
        string $recipient,
        string $body,
        ?Order $order = null,
        ?Reservation $reservation = null,
    ): ?SmsMessage {
        $recipient = SmsContact::normalisePhone($recipient);
        $body = trim($body);

        if ($recipient === '' || $body === '') {
            return null;
        }

        $driver = $this->driver();

        $message = SmsMessage::query()->create([
            'profile_id' => $profile?->id,
            'order_id' => $order?->id,
            'reservation_id' => $reservation?->id,
            'recipient' => Str::limit($recipient, 40, ''),
            'body' => Str::limit($body, 1600, ''),
            'provider' => $driver->key(),
            'status' => 'pending',
        ]);

        if (! $driver->configured()) {
            $message->update([
                'status' => 'failed',
                'error' => __('The SMS provider is not configured.'),
            ]);

            return $message;
        }

        $result = $driver->send($recipient, Str::limit($body, 1600, ''));

        if ($result['ok']) {
            $message->update([
                'status' => 'queued',
                'external_id' => $result['id'],
                // TextBee delivery webhooks look the batch up by this column.
                'sms_batch_id' => $driver->key() === 'textbee' ? $result['id'] : null,
                'sent_at' => now(),
                'error' => null,
            ]);
        } else {
            $message->update([
                'status' => 'failed',
                'error' => Str::limit((string) $result['error'], 490, ''),
            ]);
        }

        return $message;
    }
}
