<?php

namespace App\Services\Ai;

use Generator;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * OpenRouter chat completions, which normalises many models behind one API.
 *
 * @see https://openrouter.ai/docs/api/reference/overview
 */
class OpenRouter implements AiProvider
{
    use ReadsProviderStreams;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $siteUrl,
        private readonly string $siteName,
    ) {}

    public function key(): string
    {
        return 'openrouter';
    }

    public function model(): string
    {
        return $this->model;
    }

    public function generate(string $system, string $prompt, int $maxTokens): AiCompletion
    {
        $response = Http::timeout(30)
            ->acceptJson()
            ->withToken($this->apiKey)
            ->withHeaders($this->attribution())
            ->post('https://openrouter.ai/api/v1/chat/completions', $this->payload($system, $prompt, $maxTokens));

        if ($response->failed()) {
            throw new AiRequestFailed(
                __('The AI provider rejected the request.'),
                $response->status(),
                $response->body(),
            );
        }

        $text = $this->textFrom($response);

        if ($text === '') {
            throw new AiRequestFailed(__('The AI provider returned an empty response.'));
        }

        return new AiCompletion(
            text: $text,
            provider: $this->key(),
            model: $this->model,
            inputTokens: (int) $response->json('usage.prompt_tokens', 0),
            outputTokens: (int) $response->json('usage.completion_tokens', 0),
        );
    }

    public function stream(string $system, string $prompt, int $maxTokens): Generator
    {
        $response = Http::withOptions(['stream' => true])
            ->timeout(60)
            ->acceptJson()
            ->withToken($this->apiKey)
            ->withHeaders($this->attribution())
            ->post('https://openrouter.ai/api/v1/chat/completions', [
                ...$this->payload($system, $prompt, $maxTokens),
                'stream' => true,
            ]);

        if ($response->failed()) {
            throw new AiRequestFailed(
                __('The AI provider rejected the request.'),
                $response->status(),
                $response->body(),
            );
        }

        foreach ($this->dataLines($response) as $data) {
            $decoded = json_decode($data, true);

            if (! is_array($decoded)) {
                continue;
            }

            $text = data_get($decoded, 'choices.0.delta.content');

            if (is_string($text) && $text !== '') {
                yield $text;
            }
        }
    }

    /**
     * The optional attribution headers OpenRouter shows on its dashboard.
     *
     * @return array<string, string>
     */
    private function attribution(): array
    {
        return [
            'HTTP-Referer' => $this->siteUrl,
            'X-Title' => $this->siteName,
        ];
    }

    /**
     * The chat completions request body.
     *
     * @return array<string, mixed>
     */
    private function payload(string $system, string $prompt, int $maxTokens): array
    {
        return [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => 0.7,
            'max_tokens' => $maxTokens,
        ];
    }

    /**
     * Read the assistant message from a completed response.
     */
    private function textFrom(Response $response): string
    {
        $content = $response->json('choices.0.message.content', '');

        if (is_array($content)) {
            $content = collect($content)
                ->pluck('text')
                ->filter(fn ($part): bool => is_string($part))
                ->implode('');
        }

        return is_string($content) ? trim($content) : '';
    }
}
