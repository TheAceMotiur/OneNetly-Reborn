<?php

namespace App\Services\Ai;

use App\Models\AiCredential;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Turns text into Gemini embedding vectors for knowledge retrieval.
 *
 * Embeddings are optional: when no key is saved or the call fails the caller
 * falls back to the lexical matcher, so knowledge still answers questions.
 */
class EmbeddingClient
{
    /**
     * The Google embedding model used for documents and questions.
     */
    public const MODEL = 'text-embedding-004';

    /**
     * How many texts one batch request may carry.
     */
    private const BATCH_SIZE = 50;

    /**
     * The longest text sent for one vector, in characters.
     */
    private const MAX_INPUT_CHARS = 8000;

    /**
     * Whether a key is available to embed with.
     */
    public function available(): bool
    {
        return $this->credential() instanceof AiCredential;
    }

    /**
     * The vector for one question or passage, or null when embedding is unavailable.
     *
     * @return list<float>|null
     */
    public function embed(string $text, string $taskType = 'RETRIEVAL_QUERY'): ?array
    {
        return $this->embedMany([$text], $taskType)[0] ?? null;
    }

    /**
     * Embed several passages, keyed by their position in the input.
     *
     * Missing vectors (a rejected batch) are absent from the result rather than
     * shifting every later passage onto the wrong text.
     *
     * @param  list<string>  $texts
     * @return array<int, list<float>>
     */
    public function embedMany(array $texts, string $taskType = 'RETRIEVAL_DOCUMENT'): array
    {
        $prepared = [];

        foreach ($texts as $text) {
            $text = trim($text);

            if ($text !== '') {
                $prepared[] = Str::limit($text, self::MAX_INPUT_CHARS, '');
            }
        }

        if ($prepared === []) {
            return [];
        }

        $credential = $this->credential();

        if (! $credential instanceof AiCredential) {
            return [];
        }

        $vectors = [];
        $offset = 0;

        foreach (array_chunk($prepared, self::BATCH_SIZE) as $batch) {
            foreach ($this->request($credential, $batch, $taskType) as $index => $vector) {
                if ($vector !== []) {
                    $vectors[$offset + $index] = $vector;
                }
            }

            $offset += count($batch);
        }

        return $vectors;
    }

    /**
     * Call batchEmbedContents for one batch and keep the vectors aligned by index.
     *
     * @param  list<string>  $batch
     * @return array<int, list<float>>
     */
    private function request(AiCredential $credential, array $batch, string $taskType): array
    {
        $requests = array_map(fn (string $text): array => [
            'model' => 'models/'.self::MODEL,
            'content' => ['parts' => [['text' => $text]]],
            'taskType' => $taskType,
        ], $batch);

        $response = Http::timeout(45)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => (string) $credential->api_key])
            ->post(
                'https://generativelanguage.googleapis.com/v1beta/models/'.self::MODEL.':batchEmbedContents',
                ['requests' => $requests],
            );

        if ($response->failed()) {
            Log::warning('Embedding request failed.', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 300),
            ]);

            return [];
        }

        $vectors = [];

        foreach ((array) $response->json('embeddings', []) as $index => $embedding) {
            $values = is_array($embedding) ? ($embedding['values'] ?? null) : null;

            if (! is_array($values) || $values === []) {
                continue;
            }

            $vectors[(int) $index] = array_map(
                fn ($value): float => round((float) $value, 6),
                array_values($values),
            );
        }

        return $vectors;
    }

    /**
     * The first key in the rotation that is not cooling down.
     */
    private function credential(): ?AiCredential
    {
        return AiCredential::query()
            ->ordered()
            ->get()
            ->first(fn (AiCredential $credential): bool => ! $credential->isFrozen());
    }
}
