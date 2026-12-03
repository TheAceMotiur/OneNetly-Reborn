<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\WhatsAppFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class FlowController extends Controller
{
    /**
     * Save a new flow with its ordered, branching steps.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $request->merge(['trigger_type' => $request->input('trigger_type', WhatsAppFlow::TRIGGER_KEYWORD)]);

        $data = $request->validate($this->rules(creating: true));

        $steps = $this->normaliseSteps($data['steps'], $profile);

        $this->assertTargetsExist($steps);

        $profile->whatsappFlows()->create([
            'name' => $data['name'],
            'trigger_type' => (string) $data['trigger_type'],
            'trigger_keyword' => (string) ($data['trigger_keyword'] ?? ''),
            'description' => $data['description'] ?? null,
            'steps' => $steps,
            'is_active' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Flow created.')]);

        return back();
    }

    /**
     * Update a flow, its trigger and its steps.
     */
    public function update(Request $request, WhatsAppFlow $flow): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($flow->profile_id === $profile->id, 404);

        $data = $request->validate($this->rules(creating: false));

        if (isset($data['steps'])) {
            $steps = $this->normaliseSteps($data['steps'], $profile);

            $this->assertTargetsExist($steps);

            $data['steps'] = $steps;
        }

        $flow->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Flow updated.')]);

        return back();
    }

    /**
     * Delete a flow and its sessions.
     */
    public function destroy(Request $request, WhatsAppFlow $flow): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($flow->profile_id === $profile->id, 404);

        $flow->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Flow deleted.')]);

        return back();
    }

    /**
     * The validation rules shared by creating and editing a flow.
     *
     * @return array<string, mixed>
     */
    private function rules(bool $creating): array
    {
        return [
            'name' => $creating ? ['required', 'string', 'max:80'] : ['sometimes', 'required', 'string', 'max:80'],
            'trigger_type' => ['sometimes', Rule::in(WhatsAppFlow::TRIGGERS)],
            'trigger_keyword' => ['required_if:trigger_type,keyword', 'nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
            'steps' => [$creating ? 'required' : 'sometimes', 'array', 'min:1', 'max:20'],
            'steps.*.id' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'steps.*.type' => ['required', Rule::in(WhatsAppFlow::STEP_TYPES)],
            'steps.*.body' => ['required_if:steps.*.type,message', 'nullable', 'string', 'max:1000'],
            'steps.*.minutes' => ['required_if:steps.*.type,delay', 'nullable', 'integer', 'min:1', 'max:10080'],
            'steps.*.name' => ['required_if:steps.*.type,tag', 'nullable', 'string', 'max:40'],
            'steps.*.field' => ['required_if:steps.*.type,condition', Rule::in(WhatsAppFlow::CONDITIONS)],
            'steps.*.value' => [
                'required_if:steps.*.type,condition',
                'required_if:steps.*.type,assign',
                'nullable',
                'string',
                'max:500',
            ],
            'steps.*.when_matched' => ['nullable', 'string', 'max:20'],
            'steps.*.when_not' => ['nullable', 'string', 'max:20'],
            'steps.*.url' => ['required_if:steps.*.type,webhook', 'nullable', 'url:http,https', 'max:500'],
            'steps.*.payload' => ['nullable', 'string', 'max:2000'],
            'steps.*.variable' => [
                'required_if:steps.*.type,assign',
                'required_if:steps.*.type,form',
                'nullable',
                'string',
                'max:40',
                'regex:/^[a-z][a-z0-9_]*$/',
            ],
            'steps.*.flow_id' => ['required_if:steps.*.type,subflow', 'nullable', 'integer'],
        ];
    }

    /**
     * Keep only the fields the runner uses, giving every step a stable id.
     *
     * @param  array<int, array<string, mixed>>  $steps
     * @return array<int, array<string, mixed>>
     */
    private function normaliseSteps(array $steps, Profile $profile): array
    {
        $used = [];
        $normalised = [];

        foreach (array_values($steps) as $index => $step) {
            $id = $this->uniqueId(WhatsAppFlow::nodeId($step, $index), $used);
            $used[] = $id;

            $normalised[] = match ($step['type']) {
                WhatsAppFlow::STEP_MESSAGE => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_MESSAGE,
                    'body' => (string) ($step['body'] ?? ''),
                ],
                WhatsAppFlow::STEP_DELAY => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_DELAY,
                    'minutes' => (int) ($step['minutes'] ?? 1),
                ],
                WhatsAppFlow::STEP_TAG => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_TAG,
                    'name' => (string) ($step['name'] ?? ''),
                ],
                WhatsAppFlow::STEP_CONDITION => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_CONDITION,
                    'field' => (string) ($step['field'] ?? WhatsAppFlow::CONDITION_MESSAGE),
                    'value' => (string) ($step['value'] ?? ''),
                    'when_matched' => (string) ($step['when_matched'] ?? ''),
                    'when_not' => (string) ($step['when_not'] ?? ''),
                ],
                WhatsAppFlow::STEP_ASSIGN => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_ASSIGN,
                    'variable' => strtolower(trim((string) ($step['variable'] ?? ''))),
                    'value' => (string) ($step['value'] ?? ''),
                ],
                WhatsAppFlow::STEP_WEBHOOK => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_WEBHOOK,
                    'url' => trim((string) ($step['url'] ?? '')),
                    'payload' => (string) ($step['payload'] ?? ''),
                ],
                WhatsAppFlow::STEP_SUBFLOW => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_SUBFLOW,
                    'flow_id' => $this->subflowId($step, $profile),
                ],
                WhatsAppFlow::STEP_FORM => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_FORM,
                    'body' => (string) ($step['body'] ?? ''),
                    'variable' => strtolower(trim((string) ($step['variable'] ?? ''))),
                ],
                WhatsAppFlow::STEP_APPOINTMENT => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_APPOINTMENT,
                    'body' => (string) ($step['body'] ?? ''),
                    'name' => trim((string) ($step['name'] ?? '')),
                ],
                default => [
                    'id' => $id,
                    'type' => WhatsAppFlow::STEP_MESSAGE,
                    'body' => '',
                ],
            };
        }

        return $normalised;
    }

    /**
     * A subflow must point at another flow on this same page.
     *
     * @param  array<string, mixed>  $step
     */
    private function subflowId(array $step, Profile $profile): int
    {
        $id = (int) ($step['flow_id'] ?? 0);

        $exists = WhatsAppFlow::query()
            ->where('profile_id', $profile->id)
            ->whereKey($id)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'steps' => __('A subflow step points at a flow that no longer exists. Pick it again.'),
            ]);
        }

        return $id;
    }

    /**
     * Keep step ids unique without discarding the ones the builder sent.
     *
     * @param  list<string>  $used
     */
    private function uniqueId(string $id, array $used): string
    {
        $candidate = $id;
        $suffix = 2;

        while (in_array($candidate, $used, true)) {
            $candidate = $id.'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Refuse branch targets that do not point at a step in this flow.
     *
     * @param  array<int, array<string, mixed>>  $steps
     */
    private function assertTargetsExist(array $steps): void
    {
        $ids = array_map(fn (array $step): string => (string) $step['id'], $steps);

        foreach ($steps as $step) {
            if ($step['type'] !== WhatsAppFlow::STEP_CONDITION) {
                continue;
            }

            foreach (['when_matched', 'when_not'] as $key) {
                $target = (string) ($step[$key] ?? '');

                if ($target === '' || $target === WhatsAppFlow::END || in_array($target, $ids, true)) {
                    continue;
                }

                throw ValidationException::withMessages([
                    'steps' => __('A branch points at a step that no longer exists. Pick the target again.'),
                ]);
            }
        }
    }
}
