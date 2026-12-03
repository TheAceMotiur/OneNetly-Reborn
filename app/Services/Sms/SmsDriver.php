<?php

namespace App\Services\Sms;

/**
 * One SMS gateway the platform can send through.
 *
 * A driver only dispatches a message; SmsGateway records the attempt in
 * sms_messages so every provider shares one delivery history.
 */
interface SmsDriver
{
    /**
     * The setting value that selects this driver.
     */
    public function key(): string;

    /**
     * The provider name shown to administrators.
     */
    public function label(): string;

    /**
     * Whether the credentials needed to send are present.
     */
    public function configured(): bool;

    /**
     * Send one text and report the provider's identifier or its error.
     *
     * @return array{ok: bool, id: string|null, error: string|null}
     */
    public function send(string $recipient, string $body): array;
}
