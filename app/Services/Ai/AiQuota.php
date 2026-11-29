<?php

namespace App\Services\Ai;

use App\Enums\AiFeature;
use App\Models\AiUsage;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\Ai\PromptGuard;
use Illuminate\Support\Str;
use Throwable;

/**
 * Enforces the AI allowance and records what every request cost.
 *
 * Limits are per plan tier, successful calls alone consume the daily quota,
 * and a monthly budget can pause the assistant before a provider invoice
 * surprises the owner.
 */
class AiQuota
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly PromptGuard $guard,
    ) {}

    /**
     * The plan tier used to pick the daily limit.
     */
    public function tier(User $user): string
    {
        $type = $user->currentPlan()?->plan_type;

        return in_array($type, ['free', 'pro', 'premium'], true) ? $type : 'free';
    }

    /**
     * The number of requests this account may make per day, 0 for unlimited.
     */
    public function limitFor(User $user): int
    {
        if ($user->is_admin) {
            return 0;
        }

        $specific = $this->settings->get('ai_limit_'.$this->tier($user));

        if ($specific !== null && $specific !== '') {
            return max(0, (int) $specific);
        }

        return max(0, (int) $this->settings->get('ai_daily_limit', 40));
    }

    /**
     * Successful, non-cached requests made today.
     */
    public function usedToday(User $user): int
    {
        try {
            return AiUsage::query()
                ->where('user_id', $user->id)
                ->where('status', AiUsage::STATUS_OK)
                ->where('cached', false)
                ->where('created_at', '>=', now()->startOfDay())
                ->count();
        } catch (Throwable) {
            // The ledger table has not been migrated yet.
            return 0;
        }
    }

    /**
     * Requests left today, or null when the account is uncapped.
     */
    public function remaining(User $user): ?int
    {
        $limit = $this->limitFor($user);

        return $limit === 0 ? null : max(0, $limit - $this->usedToday($user));
    }

    /**
     * Determine whether another request fits in today's allowance.
     */
    public function allows(User $user): bool
    {
        if ($user->is_admin) {
            return true;
        }

        $limit = $this->limitFor($user);

        return $limit === 0 || $this->usedToday($user) < $limit;
    }

    /**
     * The monthly spend ceiling in US dollars, 0 for no ceiling.
     */
    public function budget(): float
    {
        return max(0, (float) $this->settings->get('ai_budget_usd', 0));
    }

    /**
     * What the assistant has cost this calendar month.
     */
    public function monthSpend(): float
    {
        try {
            return (float) AiUsage::query()
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('cost_usd');
        } catch (Throwable) {
            return 0.0;
        }
    }

    /**
     * Determine whether the monthly budget has been used up.
     */
    public function budgetExceeded(): bool
    {
        $budget = $this->budget();

        return $budget > 0 && $this->monthSpend() >= $budget;
    }

    /**
     * The cost of one request from its token counts.
     */
    public function cost(int $inputTokens, int $outputTokens): float
    {
        $inputPrice = (float) $this->settings->get('ai_input_price', 0);
        $outputPrice = (float) $this->settings->get('ai_output_price', 0);

        return round(
            ($inputTokens / 1_000_000 * $inputPrice) + ($outputTokens / 1_000_000 * $outputPrice),
            6,
        );
    }

    /**
     * The allowance snapshot sent to the browser.
     *
     * @return array{used: int, limit: int, remaining: int|null, budget: float, month_spend: float}
     */
    public function snapshot(User $user): array
    {
        return [
            'used' => $this->usedToday($user),
            'limit' => $this->limitFor($user),
            'remaining' => $this->remaining($user),
            'budget' => $this->budget(),
            'month_spend' => round($this->monthSpend(), 4),
        ];
    }

    /**
     * Record a successful request.
     */
    public function record(User $user, AiFeature $feature, AiReply $reply, string $instruction, int $latencyMs): AiUsage
    {
        return AiUsage::query()->create([
            'user_id' => $user->id,
            'feature' => $feature->value,
            'provider' => $reply->provider,
            'model' => $reply->model,
            'status' => AiUsage::STATUS_OK,
            'input_tokens' => $reply->inputTokens,
            'output_tokens' => $reply->outputTokens,
            'cost_usd' => $reply->cached ? 0 : $this->cost($reply->inputTokens, $reply->outputTokens),
            'latency_ms' => $latencyMs,
            'cached' => $reply->cached,
            'prompt_excerpt' => Str::limit($this->guard->redact($instruction), 480),
            'output_excerpt' => Str::limit($reply->text !== '' ? $reply->text : (string) json_encode($reply->suggestions, JSON_UNESCAPED_UNICODE), 900),
        ]);
    }

    /**
     * Record a request the provider could not answer.
     */
    public function recordFailure(User $user, AiFeature $feature, string $message, string $instruction, int $latencyMs, string $provider = 'google'): AiUsage
    {
        return AiUsage::query()->create([
            'user_id' => $user->id,
            'feature' => $feature->value,
            'provider' => $provider,
            'model' => '',
            'status' => AiUsage::STATUS_FAILED,
            'cost_usd' => 0,
            'latency_ms' => $latencyMs,
            'prompt_excerpt' => Str::limit($this->guard->redact($instruction), 480),
            'error' => Str::limit($message, 480),
        ]);
    }
}
