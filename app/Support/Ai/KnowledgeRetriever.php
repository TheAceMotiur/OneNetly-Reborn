<?php

namespace App\Support\Ai;

use App\Models\BusinessKnowledge;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Finds the business facts most relevant to an incoming question.
 *
 * A small lexical scorer is enough for the handful of entries a small
 * business writes, and it needs no embedding model or extra storage.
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
     * The most relevant active entries for a question.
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
     * The facts formatted for a prompt, or an empty array when nothing matches.
     *
     * @return array<string, string>
     */
    public function contextFor(User $user, string $question): array
    {
        $entries = $this->for($user, $question);

        if ($entries->isEmpty()) {
            return [];
        }

        $facts = $entries
            ->map(fn (BusinessKnowledge $entry): string => $entry->title.': '.$entry->content)
            ->implode("\n");

        return ['business_facts' => $facts];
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
}
