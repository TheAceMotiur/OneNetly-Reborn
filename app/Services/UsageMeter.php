<?php

namespace App\Services;

use App\Models\UsageCounter;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;

class UsageMeter
{
    /**
     * Add billable usage to the current month's counter.
     */
    public function record(User $user, string $metric, int $quantity = 1, ?int $costMicros = null): void
    {
        $quantity = max(0, $quantity);

        if ($quantity === 0) {
            return;
        }

        $costMicros = max(0, $costMicros ?? $quantity * $this->unitCost($metric));
        $period = $this->period();

        $increments = [
            'quantity' => $quantity,
            'cost_micros' => $costMicros,
        ];

        $updated = $this->query($user, $metric, $period)->incrementEach($increments, ['updated_at' => now()]);

        if ($updated > 0) {
            return;
        }

        try {
            UsageCounter::query()->create([
                'user_id' => $user->id,
                'metric' => $metric,
                'period' => $period,
                'quantity' => $quantity,
                'cost_micros' => $costMicros,
            ]);
        } catch (QueryException) {
            // A concurrent send created the row first; add to it instead.
            $this->query($user, $metric, $period)->incrementEach($increments, ['updated_at' => now()]);
        }
    }

    /**
     * How much of a metric the account has used this month.
     */
    public function used(User $user, string $metric): int
    {
        return (int) $this->query($user, $metric, $this->period())->value('quantity');
    }

    /**
     * The monthly allowance for a metric, where zero means unlimited.
     */
    public function limit(User $user, string $metric): int
    {
        if ($user->is_admin) {
            return 0;
        }

        $limits = $user->activePlans()
            ->map(fn ($plan): ?int => $plan->usageLimit($metric))
            ->filter(fn (?int $limit): bool => $limit !== null);

        if ($limits->isNotEmpty()) {
            return $limits->contains(0) ? 0 : (int) $limits->max();
        }

        return (int) config("usage.defaults.{$metric}", 0);
    }

    /**
     * The allowance left this month, or null when the metric is unlimited.
     */
    public function remaining(User $user, string $metric): ?int
    {
        $limit = $this->limit($user, $metric);

        if ($limit === 0) {
            return null;
        }

        return max(0, $limit - $this->used($user, $metric));
    }

    /**
     * Whether the account may send this many more units right now.
     */
    public function allows(User $user, string $metric, int $quantity = 1): bool
    {
        $remaining = $this->remaining($user, $metric);

        return $remaining === null || $remaining >= $quantity;
    }

    /**
     * The estimated provider spend for a metric this month, in micros.
     */
    public function spend(User $user, string $metric): int
    {
        return (int) $this->query($user, $metric, $this->period())->value('cost_micros');
    }

    /**
     * The monthly usage rows shown on the settings page.
     *
     * @return array<int, array{key: string, label: string, description: string, used: int, limit: int|null, remaining: int|null, percent: int, spend: string}>
     */
    public function summary(User $user): array
    {
        $rows = [];

        foreach ((array) config('usage.metrics', []) as $metric => $definition) {
            $used = $this->used($user, (string) $metric);
            $limit = $this->limit($user, (string) $metric);
            $remaining = $limit === 0 ? null : max(0, $limit - $used);

            $rows[] = [
                'key' => (string) $metric,
                'label' => (string) ($definition['label'] ?? $metric),
                'description' => (string) ($definition['description'] ?? ''),
                'used' => $used,
                'limit' => $limit === 0 ? null : $limit,
                'remaining' => $remaining,
                'percent' => $limit === 0 ? 0 : min(100, (int) round($used / $limit * 100)),
                'spend' => number_format($this->spend($user, (string) $metric) / 1_000_000, 2),
            ];
        }

        return $rows;
    }

    /**
     * The billed unit cost of a metric in micros.
     */
    public function unitCost(string $metric): int
    {
        return (int) config("usage.metrics.{$metric}.unit_cost_micros", 0);
    }

    /**
     * The current billing period, keyed by calendar month.
     */
    public function period(): string
    {
        return now()->format('Y-m');
    }

    /**
     * @return Builder<UsageCounter>
     */
    private function query(User $user, string $metric, string $period): Builder
    {
        return UsageCounter::query()
            ->where('user_id', $user->id)
            ->where('metric', $metric)
            ->where('period', $period);
    }
}
