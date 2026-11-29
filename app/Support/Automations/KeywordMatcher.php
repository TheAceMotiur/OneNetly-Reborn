<?php

namespace App\Support\Automations;

use Illuminate\Support\Str;

/**
 * Decides whether an inbound message matches a comma separated keyword list.
 *
 * The same matcher powers live replies, the keyword preview in the dashboard
 * and the "test a message" simulator, so all three always agree.
 */
class KeywordMatcher
{
    /**
     * The matching modes a rule may use.
     *
     * @var list<string>
     */
    public const MODES = ['contains', 'starts_with', 'exact'];

    /**
     * Determine whether the message matches any keyword in the rule.
     */
    public function matches(?string $keywords, string $message, ?string $mode = 'contains'): bool
    {
        $haystack = $this->normalise($message);

        if ($haystack === '') {
            return false;
        }

        $mode = in_array($mode, self::MODES, true) ? $mode : 'contains';

        foreach (explode(',', (string) $keywords) as $keyword) {
            $needle = $this->normalise($keyword);

            if ($needle === '') {
                continue;
            }

            $matched = match ($mode) {
                'exact' => $haystack === $needle,
                'starts_with' => Str::startsWith($haystack, $needle),
                default => Str::contains($haystack, $needle),
            };

            if ($matched) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lowercase the text and collapse repeated whitespace.
     */
    private function normalise(string $value): string
    {
        $collapsed = preg_replace('/\s+/', ' ', $value) ?? $value;

        return Str::lower(trim($collapsed));
    }
}
