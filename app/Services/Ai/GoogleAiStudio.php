<?php

namespace App\Services\Ai;

use Generator;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Google AI Studio text generation through the Gemini API.
 *
 * @see https://ai.google.dev/api/generate-content
 */
class GoogleAiStudio implements AiProvider
{
    use ReadsProviderStreams;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    /**
     * The Gemini models one key may use for generateContent.
     *
     * @return list<array{id: string, label: string, description: string|null}>
     *
     * @throws AiRequestFailed when Google rejects the key.
     */
    public static function availableModels(string $apiKey): array
    {
        $response = Http::timeout(20)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->get('https://generativelanguage.googleapis.com/v1beta/models', ['pageSize' => 200]);

        if ($response->failed()) {
            throw new AiRequestFailed(
                __('Google rejected the API key.'),
                $response->status(),
                $response->body(),
            );
        }

        $models = [];

        foreach ((array) $response->json('models', []) as $model) {
            if (! is_array($model)) {
                continue;
            }

            $methods = (array) ($model['supportedGenerationMethods'] ?? []);

            if (! in_array('generateContent', $methods, true)) {
                continue;
            }

            $id = (string) ($model['name'] ?? '');
            $id = str_starts_with($id, 'models/') ? substr($id, 7) : $id;

            if ($id === '') {
                continue;
            }

            $models[$id] = [
                'id' => $id,
                'label' => (string) ($model['displayName'] ?? $id),
                'description' => isset($model['description']) ? (string) $model['description'] : null,
            ];
        }

        ksort($models);

        return array_values($models);
    }

    public function key(): string
    {
        return 'google';
    }

    public function model(): string
    {
        return $this->model;
    }

    public function generate(string $system, string $prompt, int $maxTokens): AiCompletion
    {
        $response = Http::timeout(30)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post($this->endpoint(), $this->payload($system, $prompt, $maxTokens));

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
            inputTokens: (int) $response->json('usageMetadata.promptTokenCount', 0),
            outputTokens: (int) $response->json('usageMetadata.candidatesTokenCount', 0),
        );
    }

    /**
     * Read the text of a document (such as a PDF) sent inline as base64.
     *
     * @throws AiRequestFailed when Google rejects the request or returns nothing.
     */
    public function extractText(string $base64, string $mimeType): string
    {
        $response = Http::timeout(120)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post($this->endpoint(), [
                'contents' => [[
                    'role' => 'user',
                    'parts' => [
                        ['inline_data' => ['mime_type' => $mimeType, 'data' => $base64]],
                        ['text' => 'Extract every piece of readable text from this document, in reading order. '
                            .'Keep headings and line breaks. Do not summarise, translate, explain or add commentary. '
                            .'Reply with the text only.'],
                    ],
                ]],
                'generationConfig' => [
                    'temperature' => 0,
                    'maxOutputTokens' => 8192,
                ],
            ]);

        if ($response->failed()) {
            throw new AiRequestFailed(
                __('The AI provider rejected the document.'),
                $response->status(),
                $response->body(),
            );
        }

        $text = $this->textFrom($response);

        if ($text === '') {
            throw new AiRequestFailed(__('The AI provider returned no text for the document.'));
        }

        return $text;
    }

    public function stream(string $system, string $prompt, int $maxTokens): Generator
    {
        $response = Http::withOptions(['stream' => true])
            ->timeout(60)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $this->apiKey])
            ->post($this->endpoint().'?alt=sse', $this->payload($system, $prompt, $maxTokens));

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

            $text = collect(data_get($decoded, 'candidates.0.content.parts', []))
                ->pluck('text')
                ->filter(fn ($part): bool => is_string($part))
                ->implode('');

            if ($text !== '') {
                yield $text;
            }
        }
    }

    /**
     * The generateContent endpoint for the configured model.
     */
    private function endpoint(): string
    {
        return 'https://generativelanguage.googleapis.com/v1beta/models/'
            .rawurlencode($this->model).':generateContent';
    }

    /**
     * The Gemini request body.
     *
     * @return array<string, mixed>
     */
    private function payload(string $system, string $prompt, int $maxTokens): array
    {
        return [
            'systemInstruction' => [
                'parts' => [['text' => $system]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => $maxTokens,
            ],
        ];
    }

    /**
     * Join the text parts of a completed response.
     */
    private function textFrom(Response $response): string
    {
        return trim(collect($response->json('candidates.0.content.parts', []))
            ->pluck('text')
            ->filter(fn ($part): bool => is_string($part))
            ->implode(''));
    }
}
