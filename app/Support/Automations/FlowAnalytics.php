<?php

namespace App\Support\Automations;

use App\Models\AutomationActivity;
use App\Models\AutomationFlow;
use Illuminate\Support\Collection;

/**
 * Turns the flow entries in the activity log into per-flow numbers.
 */
class FlowAnalytics
{
    /**
     * Stats for each flow, keyed by flow id.
     *
     * @param  Collection<int, AutomationFlow>  $flows
     * @return array<int, array{starts: int, completed: int, failed: int, completion_rate: int, steps: array<int, array{index: int, reached: int}>, options: array<int, array{label: string, picks: int}>}>
     */
    public function forFlows(Collection $flows, int $days = 30): array
    {
        if ($flows->isEmpty()) {
            return [];
        }

        $rows = AutomationActivity::query()
            ->whereIn('flow_id', $flows->pluck('id'))
            ->where('automation_key', 'flow')
            ->where('created_at', '>=', now()->subDays($days))
            ->get(['flow_id', 'step_index', 'option_label', 'status']);

        return $flows
            ->mapWithKeys(function (AutomationFlow $flow) use ($rows): array {
                $mine = $rows->where('flow_id', $flow->id);
                $delivered = $mine->where('status', AutomationActivity::STATUS_SENT);
                $last = max(0, count((array) $flow->steps) - 1);
                $starts = $delivered->where('step_index', 0)->count();
                $completed = $delivered->where('step_index', $last)->count();

                $steps = [];

                for ($index = 0; $index <= $last; $index++) {
                    $steps[] = [
                        'index' => $index,
                        'reached' => $delivered->where('step_index', $index)->count(),
                    ];
                }

                $options = $delivered
                    ->whereNotNull('option_label')
                    ->groupBy('option_label')
                    ->map(fn (Collection $group, string $label): array => [
                        'label' => $label,
                        'picks' => $group->count(),
                    ])
                    ->values()
                    ->all();

                return [
                    $flow->id => [
                        'starts' => $starts,
                        'completed' => $completed,
                        'failed' => $mine->where('status', AutomationActivity::STATUS_FAILED)->count(),
                        'completion_rate' => $starts === 0 ? 0 : (int) round($completed / $starts * 100),
                        'steps' => $steps,
                        'options' => $options,
                    ],
                ];
            })
            ->all();
    }
}
