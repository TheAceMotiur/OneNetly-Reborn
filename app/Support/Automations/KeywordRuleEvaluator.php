<?php

namespace App\Support\Automations;

use App\Models\AutomationActivity;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Picks the winning keyword rule and reports whether it may reply right now.
 *
 * Rules are ordered by priority, so a specific rule can outrank a broad one.
 * A rule that recently replied to the same contact is held back by its cooldown,
 * and conversational replies stay silent outside business hours.
 *
 * The same evaluator serves WhatsApp, Instagram and Twitter rules.
 */
class KeywordRuleEvaluator
{
    public function __construct(
        private KeywordMatcher $matcher,
        private QuietHours $quietHours,
    ) {}

    /**
     * Evaluate the message against the page's keyword rules.
     *
     * @param  Collection<int, Model>  $rules
     * @return array{rule: Model, quiet: bool, cooldown_minutes: int}|null
     */
    public function evaluate(Profile $profile, Collection $rules, string $message, string $contact, string $tool = 'whatsapp'): ?array
    {
        $rule = $this->firstMatch($rules, $message);

        if (! $rule instanceof Model) {
            return null;
        }

        return [
            'rule' => $rule,
            'quiet' => $this->quietHours->isQuiet($profile),
            'cooldown_minutes' => $this->cooldownRemaining($profile, $rule, $contact, $tool),
        ];
    }

    /**
     * The highest priority enabled rule that matches the message.
     *
     * @param  Collection<int, Model>  $rules
     */
    public function firstMatch(Collection $rules, string $message): ?Model
    {
        return $rules
            ->sortBy([['priority', 'desc'], ['id', 'asc']])
            ->first(fn (Model $rule): bool => $this->matcher->matches(
                (string) $rule->getAttribute('keywords'),
                $message,
                (string) $rule->getAttribute('match_mode'),
            ));
    }

    /**
     * How many minutes remain before this rule may reply to the contact again.
     */
    public function cooldownRemaining(Profile $profile, Model $rule, string $contact, string $tool = 'whatsapp'): int
    {
        $cooldown = (int) $rule->getAttribute('cooldown_minutes');

        if ($cooldown <= 0) {
            return 0;
        }

        $lastSentAt = AutomationActivity::query()
            ->where('profile_id', $profile->id)
            ->where('tool', $tool)
            ->where('automation_key', 'keyword')
            ->where('rule_name', $rule->getAttribute('name'))
            ->where('contact', $contact)
            ->where('status', AutomationActivity::STATUS_SENT)
            ->latest('id')
            ->value('created_at');

        if ($lastSentAt === null) {
            return 0;
        }

        $elapsed = (int) Carbon::parse($lastSentAt)->diffInMinutes(now());

        return max(0, $cooldown - $elapsed);
    }
}
