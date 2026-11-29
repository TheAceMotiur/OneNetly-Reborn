<?php

namespace App\Services\Ai;

/**
 * The normalised answer returned to the browser.
 *
 * Campaign drafts carry subject variants and lint warnings; automation
 * suggestions carry rule proposals. Every other feature uses text only.
 */
final class AiReply
{
    /**
     * @param  list<string>  $subjects
     * @param  list<array{level: string, message: string}>  $lint
     * @param  list<array{name: string, keywords: string, message: string, match_mode: string, priority: int}>  $suggestions
     */
    public function __construct(
        public readonly string $text,
        public readonly ?string $subject = null,
        public readonly array $subjects = [],
        public readonly ?string $cta = null,
        public readonly array $lint = [],
        public readonly array $suggestions = [],
        public readonly string $provider = 'google',
        public readonly string $model = '',
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
        public readonly bool $cached = false,
    ) {}

    /**
     * The reply as the frontend and cache expect it.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'subject' => $this->subject,
            'subjects' => $this->subjects,
            'cta' => $this->cta,
            'lint' => $this->lint,
            'suggestions' => $this->suggestions,
            'cached' => $this->cached,
            'provider' => $this->provider,
            'model' => $this->model,
        ];
    }

    /**
     * Rebuild a reply from cached values.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $subjects */
        $subjects = array_values(array_filter((array) ($data['subjects'] ?? []), 'is_string'));
        /** @var list<array{level: string, message: string}> $lint */
        $lint = array_values(array_filter((array) ($data['lint'] ?? []), 'is_array'));
        /** @var list<array{name: string, keywords: string, message: string, match_mode: string, priority: int}> $suggestions */
        $suggestions = array_values(array_filter((array) ($data['suggestions'] ?? []), 'is_array'));

        return new self(
            text: (string) ($data['text'] ?? ''),
            subject: isset($data['subject']) ? (string) $data['subject'] : null,
            subjects: $subjects,
            cta: isset($data['cta']) ? (string) $data['cta'] : null,
            lint: $lint,
            suggestions: $suggestions,
            provider: (string) ($data['provider'] ?? 'google'),
            model: (string) ($data['model'] ?? ''),
            cached: true,
        );
    }
}
