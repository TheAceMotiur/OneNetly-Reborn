<?php

namespace App\Http\Controllers\Automations;

use App\Http\Controllers\Controller;
use App\Models\AutomationFlow;
use App\Services\Automations\FlowRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AutomationFlowController extends Controller
{
    /**
     * Add a flow to the page for one platform.
     */
    public function store(Request $request): RedirectResponse
    {
        $platform = $this->platform($request);

        $profile = $this->automationAccount($request)->workspaceProfile();
        $data = $this->validated($request, $platform);

        $profile->automationFlows()->create([
            'platform' => $platform,
            ...$data,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Flow saved. It starts on the next matching message.'),
        ]);

        return back();
    }

    /**
     * Walk a flow without sending anything, for the builder's test panel.
     */
    public function simulate(Request $request, AutomationFlow $flow): JsonResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($flow->profile_id === $profile->id, 404);

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:500'],
            'answers' => ['array', 'max:10'],
            'answers.*' => ['string', 'max:120'],
        ]);

        return response()->json(app(FlowRunner::class)->simulate(
            $flow,
            (string) ($data['message'] ?? ''),
            array_values((array) ($data['answers'] ?? [])),
        ));
    }

    /**
     * Save an existing flow.
     */
    public function update(Request $request, AutomationFlow $flow): RedirectResponse
    {
        $platform = $this->platform($request);

        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($flow->profile_id === $profile->id && $flow->platform === $platform, 404);

        $flow->update($this->validated($request, $platform));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Flow updated.'),
        ]);

        return back();
    }

    /**
     * Remove a flow and any conversations still inside it.
     */
    public function destroy(Request $request, AutomationFlow $flow): RedirectResponse
    {
        $platform = $this->platform($request);

        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($flow->profile_id === $profile->id && $flow->platform === $platform, 404);

        $flow->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Flow removed.'),
        ]);

        return back();
    }

    /**
     * Validate one flow and normalise its steps.
     *
     * @return array{name: string, trigger: string, keywords: string|null, is_active: bool, steps: list<array{message: string, options: list<array{label: string, next: int}>}>}
     */
    private function validated(Request $request, string $platform): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'trigger' => ['required', 'string', Rule::in(array_keys(AutomationFlow::triggersFor($platform)))],
            'keywords' => ['nullable', 'string', 'max:500', 'required_if:trigger,keyword'],
            'is_active' => ['sometimes', 'boolean'],
            'steps' => ['required', 'array', 'min:1', 'max:10'],
            'steps.*.message' => ['required', 'string', 'max:1000'],
            'steps.*.options' => ['nullable', 'array', 'max:6'],
            'steps.*.options.*.label' => ['required', 'string', 'max:60'],
            'steps.*.options.*.next' => ['required', 'integer', 'min:0'],
        ]);

        $total = count($data['steps']);
        $steps = [];

        foreach (array_values($data['steps']) as $index => $step) {
            $options = [];

            foreach ((array) ($step['options'] ?? []) as $option) {
                $next = (int) $option['next'];

                if ($next <= $index || $next >= $total) {
                    throw ValidationException::withMessages([
                        "steps.$index.options" => __('Options can only jump to a later step.'),
                    ]);
                }

                $options[] = [
                    'label' => trim((string) $option['label']),
                    'next' => $next,
                ];
            }

            $steps[] = [
                'message' => trim((string) $step['message']),
                'options' => $options,
            ];
        }

        return [
            'name' => $data['name'],
            'trigger' => $data['trigger'],
            'keywords' => $data['keywords'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'steps' => $steps,
        ];
    }

    /**
     * The platform comes from the route name, never from the request body.
     */
    private function platform(Request $request): string
    {
        $route = (string) $request->route()?->getName();
        $platform = str_contains($route, '.') ? (string) strstr($route, '.', true) : '';

        abort_unless(in_array($platform, AutomationFlow::PLATFORMS, true), 404);

        return $platform;
    }
}
