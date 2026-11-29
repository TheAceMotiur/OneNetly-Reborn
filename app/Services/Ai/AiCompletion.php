<?php

namespace App\Services\Ai;

/**
 * One completed provider response, with the metadata needed for usage records.
 */
final class AiCompletion
{
    public function __construct(
        public readonly string $text,
        public readonly string $provider,
        public readonly string $model,
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
    ) {}

    /**
     * The total number of tokens billed for this request.
     */
    public function totalTokens(): int
    {
        return $this->inputTokens + $this->outputTokens;
    }
}
