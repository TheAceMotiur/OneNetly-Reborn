<?php

namespace App\Support\Ai;

/**
 * Checks a generated campaign draft before the customer sends it.
 *
 * These are advisory warnings shown next to the draft, never blocks.
 */
class CampaignLint
{
    /**
     * The subject length most inboxes display without truncating.
     */
    private const SUBJECT_LIMIT = 70;

    /**
     * The body length the campaign composer accepts.
     */
    private const BODY_LIMIT = 1200;

    /**
     * Words that make filters and readers distrust a marketing email.
     *
     * @var list<string>
     */
    private const RISKY_PHRASES = [
        'act now', 'buy now', 'cash', 'free money', 'guaranteed', 'limited time',
        '100% free', 'winner', 'no risk', 'urgent', 'cheapest',
    ];

    /**
     * Inspect a draft and return its warnings.
     *
     * @return list<array{level: string, message: string}>
     */
    public function inspect(?string $subject, string $body): array
    {
        $warnings = [];
        $subject = (string) $subject;

        if (mb_strlen($subject) > self::SUBJECT_LIMIT) {
            $warnings[] = $this->warning(__('The subject is longer than :limit characters and may be cut off.', [
                'limit' => self::SUBJECT_LIMIT,
            ]));
        }

        if (mb_strlen($body) > self::BODY_LIMIT) {
            $warnings[] = $this->warning(__('The body is longer than :limit characters.', [
                'limit' => self::BODY_LIMIT,
            ]));
        }

        $links = preg_match_all('#https?://#i', $body);

        if ($links !== false && $links > 3) {
            $warnings[] = $this->warning(__('The draft contains :count links. Three or fewer keeps filters happy.', [
                'count' => $links,
            ]));
        }

        $haystack = mb_strtolower($subject.' '.$body);

        foreach (self::RISKY_PHRASES as $phrase) {
            if (str_contains($haystack, $phrase)) {
                $warnings[] = $this->warning(__('“:phrase” can trigger spam filters. Consider softer wording.', [
                    'phrase' => $phrase,
                ]));

                break;
            }
        }

        if (preg_match('/\b[A-Z]{6,}\b/', $subject) === 1) {
            $warnings[] = $this->warning(__('Words in all capitals in the subject look like shouting.'));
        }

        if (! str_contains($haystack, 'unsubscribe')) {
            $warnings[] = [
                'level' => 'info',
                'message' => __('Add an unsubscribe line before sending to stay compliant.'),
            ];
        }

        return $warnings;
    }

    /**
     * One warning entry.
     *
     * @return array{level: string, message: string}
     */
    private function warning(string $message): array
    {
        return ['level' => 'warning', 'message' => $message];
    }
}
