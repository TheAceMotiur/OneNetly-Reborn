<?php

namespace App\Http\Controllers\Ai;

use App\Enums\AiFeature;
use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Models\User;
use App\Services\Ai\AiQuota;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shows what the assistant has cost, how fast it answered and which runs failed.
 */
class UsageController extends Controller
{
    /**
     * The window shown in the interface, in days.
     */
    private const WINDOW_DAYS = 30;

    public function __invoke(Request $request, AiQuota $quota): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $rows = AiUsage::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(self::WINDOW_DAYS)->startOfDay())
            ->latest('id')
            ->get();

        $ok = $rows->where('status', AiUsage::STATUS_OK);
        $latencies = $rows->pluck('latency_ms')
            ->filter(fn (int $value): bool => $value > 0)
            ->sort()
            ->values();

        return Inertia::render('ai/usage/Index', [
            'windowDays' => self::WINDOW_DAYS,
            'summary' => [
                'runs' => $rows->count(),
                'ok' => $ok->count(),
                'failed' => $rows->where('status', AiUsage::STATUS_FAILED)->count(),
                'cached' => $rows->where('cached', true)->count(),
                'accepted' => $rows->whereNotNull('accepted_at')->count(),
                'tokens' => (int) $rows->sum(fn (AiUsage $row): int => $row->input_tokens + $row->output_tokens),
                'cost' => round((float) $rows->sum('cost_usd'), 4),
                'avg_latency' => $latencies->isEmpty() ? 0 : (int) round($latencies->avg()),
                'p95_latency' => $this->percentile($latencies, 0.95),
                'success_rate' => $rows->isEmpty() ? 0 : (int) round($ok->count() / $rows->count() * 100),
            ],
            'features' => $this->features($rows),
            'models' => $this->models($rows),
            'daily' => $this->daily($rows),
            'runs' => AiUsage::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->limit(25)
                ->get()
                ->map(fn (AiUsage $row): array => [
                    'id' => $row->id,
                    'feature' => $this->label($row->feature),
                    'model' => $row->model !== '' ? $row->model : '—',
                    'status' => $row->status,
                    'tokens' => $row->input_tokens + $row->output_tokens,
                    'cost' => round($row->cost_usd, 4),
                    'latency' => $row->latency_ms,
                    'cached' => $row->cached,
                    'accepted' => $row->accepted_at !== null,
                    'error' => $row->error,
                    'at' => $row->created_at?->toDayDateTimeString(),
                ])
                ->all(),
            'quota' => $quota->snapshot($user),
        ]);
    }

    /**
     * The latency at a percentile of the sorted values.
     *
     * @param  Collection<int, int>  $latencies
     */
    private function percentile(Collection $latencies, float $percentile): int
    {
        if ($latencies->isEmpty()) {
            return 0;
        }

        $index = min($latencies->count() - 1, (int) floor($latencies->count() * $percentile));

        return (int) $latencies->get($index);
    }

    /**
     * Runs grouped by feature.
     *
     * @param  Collection<int, AiUsage>  $rows
     * @return list<array<string, int|float|string>>
     */
    private function features(Collection $rows): array
    {
        return $rows
            ->groupBy('feature')
            ->map(fn (Collection $group, string $feature): array => [
                'feature' => $feature,
                'label' => $this->label($feature),
                'runs' => $group->count(),
                'failed' => $group->where('status', AiUsage::STATUS_FAILED)->count(),
                'tokens' => (int) $group->sum(fn (AiUsage $row): int => $row->input_tokens + $row->output_tokens),
                'cost' => round((float) $group->sum('cost_usd'), 4),
                'avg_latency' => (int) round((float) ($group->avg('latency_ms') ?? 0)),
            ])
            ->sortByDesc('runs')
            ->values()
            ->all();
    }

    /**
     * Runs grouped by model, most used first.
     *
     * @param  Collection<int, AiUsage>  $rows
     * @return list<array<string, int|float|string>>
     */
    private function models(Collection $rows): array
    {
        return $rows
            ->filter(fn (AiUsage $row): bool => $row->model !== '')
            ->groupBy('model')
            ->map(fn (Collection $group, string $model): array => [
                'model' => $model,
                'runs' => $group->count(),
                'failed' => $group->where('status', AiUsage::STATUS_FAILED)->count(),
                'tokens' => (int) $group->sum(fn (AiUsage $row): int => $row->input_tokens + $row->output_tokens),
                'cost' => round((float) $group->sum('cost_usd'), 4),
                'avg_latency' => (int) round((float) ($group->avg('latency_ms') ?? 0)),
            ])
            ->sortByDesc('runs')
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * Runs and cost for each of the last fourteen days.
     *
     * @param  Collection<int, AiUsage>  $rows
     * @return list<array<string, int|float|string>>
     */
    private function daily(Collection $rows): array
    {
        return collect(range(13, 0))
            ->map(function (int $daysAgo) use ($rows): array {
                $day = now()->subDays($daysAgo)->startOfDay();

                $dayRows = $rows->filter(
                    fn (AiUsage $row): bool => $row->created_at?->isSameDay($day) ?? false,
                );

                return [
                    'date' => $day->toDateString(),
                    'label' => $day->format('M j'),
                    'runs' => $dayRows->count(),
                    'failed' => $dayRows->where('status', AiUsage::STATUS_FAILED)->count(),
                    'cost' => round((float) $dayRows->sum('cost_usd'), 4),
                ];
            })
            ->all();
    }

    /**
     * A readable name for a stored feature key.
     */
    private function label(string $feature): string
    {
        return AiFeature::tryFrom($feature)?->label() ?? ucfirst(str_replace('_', ' ', $feature));
    }
}
