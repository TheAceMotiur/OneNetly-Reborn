<?php

namespace App\Services\Ai;

use Generator;

interface AiProvider
{
    /**
     * The setting value that identifies this provider.
     */
    public function key(): string;

    /**
     * The model slug used for requests and usage records.
     */
    public function model(): string;

    /**
     * Generate text from a system instruction and a user prompt.
     *
     * @throws AiRequestFailed when the provider rejects or empties the request.
     */
    public function generate(string $system, string $prompt, int $maxTokens): AiCompletion;

    /**
     * Stream text deltas from the provider.
     *
     * @return Generator<int, string>
     *
     * @throws AiRequestFailed when the provider rejects the request.
     */
    public function stream(string $system, string $prompt, int $maxTokens): Generator;
}
