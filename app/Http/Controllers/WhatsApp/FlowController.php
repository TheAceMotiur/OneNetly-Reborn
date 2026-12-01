<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FlowController extends Controller
{
    /**
     * Save a new flow with its ordered steps.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'trigger_keyword' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'steps' => ['required', 'array', 'min:1', 'max:20'],
            'steps.*.type' => ['required', Rule::in(['message', 'delay', 'tag'])],
            'steps.*.body' => ['required_if:steps.*.type,message', 'nullable', 'string', 'max:1000'],
            'steps.*.minutes' => ['required_if:steps.*.type,delay', 'nullable', 'integer', 'min:1', 'max:10080'],
            'steps.*.name' => ['required_if:steps.*.type,tag', 'nullable', 'string', 'max:40'],
        ]);

        $profile->whatsappFlows()->create([
            'name' => $data['name'],
            'trigger_keyword' => $data['trigger_keyword'],
            'description' => $data['description'] ?? null,
            'steps' => $this->normaliseSteps($data['steps']),
            'is_active' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Flow created.')]);

        return back();
    }

    /**
     * Update a flow.
     */
    public function update(Request $request, WhatsAppFlow $flow): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($flow->profile_id === $profile->id, 404);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'trigger_keyword' => ['sometimes', 'required', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'steps' => ['sometimes', 'array', 'min:1', 'max:20'],
            'steps.*.type' => ['required', Rule::in(['message', 'delay', 'tag'])],
            'steps.*.body' => ['required_if:steps.*.type,message', 'nullable', 'string', 'max:1000'],
            'steps.*.minutes' => ['required_if:steps.*.type,delay', 'nullable', 'integer', 'min:1', 'max:10080'],
            'steps.*.name' => ['required_if:steps.*.type,tag', 'nullable', 'string', 'max:40'],
        ]);

        if (isset($data['steps'])) {
            $data['steps'] = $this->normaliseSteps($data['steps']);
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
     * Keep only the fields the runner uses.
     *
     * @param  array<int, array<string, mixed>>  $steps
     * @return array<int, array<string, mixed>>
     */
    private function normaliseSteps(array $steps): array
    {
        return array_values(array_map(function (array $step): array {
            return match ($step['type']) {
                WhatsAppFlow::STEP_MESSAGE => ['type' => WhatsAppFlow::STEP_MESSAGE, 'body' => (string) ($step['body'] ?? '')],
                WhatsAppFlow::STEP_DELAY => ['type' => WhatsAppFlow::STEP_DELAY, 'minutes' => (int) ($step['minutes'] ?? 1)],
                WhatsAppFlow::STEP_TAG => ['type' => WhatsAppFlow::STEP_TAG, 'name' => (string) ($step['name'] ?? '')],
                default => ['type' => WhatsAppFlow::STEP_MESSAGE, 'body' => ''],
            };
        }, $steps));
    }
}
