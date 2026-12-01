<?php

namespace App\Services\Ai;

use RuntimeException;

class AiRequestFailed extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly ?int $providerStatus = null,
        private readonly ?string $detail = null,
        private readonly bool $cooldown = false,
    ) {
        parent::__construct($message);
    }

    /**
     * The HTTP status the provider returned, when there was one.
     */
    public function providerStatus(): ?int
    {
        return $this->providerStatus;
    }

    /**
     * The provider response body, kept for diagnostics and quota detection.
     */
    public function detail(): ?string
    {
        return $this->detail;
    }

    /**
     * Whether the key is out of quota rather than hitting a passing rate limit.
     *
     * Gemini reports a depleted daily quota as 429 with a per-day quota id,
     * while a per-minute limit carries a per-minute id. A 402, or a 429 that
     * mentions billing, also means the key cannot answer until it is topped up.
     */
    public function quotaExhausted(): bool
    {
        if ($this->cooldown) {
            return true;
        }

        if ($this->providerStatus === 402) {
            return true;
        }

        if ($this->providerStatus !== 429) {
            return false;
        }

        $detail = strtolower((string) $this->detail);

        if ($detail === '') {
            return false;
        }

        foreach ([
            'insufficient',
            'credit',
            'billing',
            'payment required',
            'quota exceeded',
            'quota_exceeded',
            'exceeded your current quota',
            'perday',
            'per day',
        ] as $signal) {
            if (str_contains($detail, $signal)) {
                return true;
            }
        }

        return false;
    }
}
