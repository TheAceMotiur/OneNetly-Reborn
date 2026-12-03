<?php

namespace App\Support\Ai;

use App\Models\BusinessKnowledge;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\User;
use App\Services\Ai\EmbeddingClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Finds the business facts and document passages most relevant to a question.
 *
 * Passages are compared by embedding when a Google key can produce vectors, and
 * by keyword overlap otherwise, so retrieval keeps working without an AI key.
 */
class KnowledgeRetriever
{
    /**
     * Words that carry no signal when matching a question.
     *
     * @var list<string>
     */
    private const STOPWORDS = [
        'the', 'and', 'for', 'you', 'your', 'with', 'have', 'has', 'are', 'was',
        'what', 'when', 'where', 'which', 'who', 'how', 'can', 'could', 'would',
        'does', 'did', 'this', 'that', 'there', 'from', 'about', 'please', 'thanks',
        'hello', 'hi', 'hey', 'our', 'we', 'us', 'any', 'all', 'get', 'got',
    ];

    /**
     * Passages read per question, at most.
     */
    private const CHUNK_SCAN_LIMIT = 300;

    /**
     * The similarity a passage needs before an embedding match counts.
     */
    private const MIN_SIMILARITY = 0.45;

    public function __construct(private readonly EmbeddingClient $embeddings) {}

    /**
     * The most relevant active fact sheets for a question.
     *
     * @return Collection<int, BusinessKnowledge>
     */
    public function for(User $user, string $question, int $limit = 3): Collection
    {
        $terms = $this->terms($question);

        if ($terms === []) {
            return collect();
        }

        $entries = BusinessKnowledge::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->limit(100)
            ->get();

        $scored = [];

        foreach ($entries as $entry) {
            $bodyHits = count(array_intersect($terms, $this->terms($entry->content)));
            $titleHits = count(array_intersect($terms, $this->terms($entry->title)));
            $score = $bodyHits + ($titleHits * 2);

            if ($score > 0) {
                $scored[] = ['score' => $score, 'entry' => $entry];
            }
        }

        usort($scored, fn (array $left, array $right): int => $right['score'] <=> $left['score']);

        return collect($scored)
            ->take($limit)
            ->pluck('entry')
            ->values();
    }

    /**
     * The most relevant passages from indexed knowledge sources.
     *
     * @return Collection<int, KnowledgeChunk>
     */
    public function documentExcerpts(User $user, string $question, int $limit = 3): Collection
    {
        $terms = $this->terms($question);

        if ($terms === []) {
            return collect();
        }

        $chunks = KnowledgeChunk::query()
            ->with('document')
            ->where('user_id', $user->id)
            ->whereHas('document', fn ($query) => $query->where('status', KnowledgeDocument::STATUS_READY))
            ->latest('id')
            ->limit(self::CHUNK_SCAN_LIMIT)
            ->get();

        if ($chunks->isEmpty()) {
            return collect();
        }

        $vector = $this->embeddings->embed($question);

        if (is_array($vector)) {
            $matches = $chunks
                ->map(fn (KnowledgeChunk $chunk): array => [
                    'chunk' => $chunk,
                    'score' => is_array($chunk->embedding) ? $this->cosine($vector, $chunk->embedding) : 0.0,
                ])
                ->filter(fn (array $row): bool => $row['score'] >= self::MIN_SIMILARITY)
                ->sortByDesc('score')
                ->take($limit)
                ->values();

            if ($matches->isNotEmpty()) {
                return $matches->pluck('chunk')->values();
            }
        }

        $scored = [];

        foreach ($chunks as $chunk) {
            $hits = count(array_intersect($terms, $this->terms($chunk->content)));

            if ($hits > 0) {
                $scored[] = ['score' => $hits, 'chunk' => $chunk];
            }
        }

        usort($scored, fn (array $left, array $right): int => $right['score'] <=> $left['score']);

        return collect($scored)
            ->take($limit)
            ->pluck('chunk')
            ->values();
    }

    /**
     * The facts and passages formatted for a prompt, or an empty array on no match.
     *
     * @return array<string, string>
     */
    public function contextFor(User $user, string $question): array
    {
        $facts = $this->for($user, $question)
            ->map(fn (BusinessKnowledge $entry): string => $entry->title.': '.$entry->content)
            ->implode("\n");

        $excerpts = $this->documentExcerpts($user, $question)
            ->map(fn (KnowledgeChunk $chunk): string => ($chunk->document?->title ?? 'Document').': '.$chunk->content)
            ->implode("\n\n");

        $context = trim(implode("\n\n", array_filter([$facts, $excerpts])));

        return $context === '' ? [] : ['business_facts' => Str::limit($context, 6000, '')];
    }

    /**
     * Lowercase meaningful tokens from a piece of text.
     *
     * @return list<string>
     */
    private function terms(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);

        /** @var list<string> $terms */
        $terms = array_values(array_unique(array_filter(
            $matches[0] ?? [],
            fn (string $word): bool => mb_strlen($word) > 2 && ! in_array($word, self::STOPWORDS, true),
        )));

        return $terms;
    }

    /**
     * Cosine similarity between two vectors.
     *
     * @param  array<int, mixed>  $left
     * @param  array<int, mixed>  $right
     */
    private function cosine(array $left, array $right): float
    {
        $size = min(count($left), count($right));

        if ($size === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $leftNorm = 0.0;
        $rightNorm = 0.0;

        for ($index = 0; $index < $size; $index++) {
            $a = (float) $left[$index];
            $b = (float) $right[$index];

            $dot += $a * $b;
            $leftNorm += $a * $a;
            $rightNorm += $b * $b;
        }

        if ($leftNorm <= 0.0 || $rightNorm <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($leftNorm) * sqrt($rightNorm));
    }
}
