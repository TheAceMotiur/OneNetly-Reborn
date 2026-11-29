<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppAutomation;
use App\Services\Ai\AiAssistant;
use App\Support\Automations\KeywordMatcher;
use App\Support\Automations\KeywordRuleEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AutomationController extends Controller
{
    /**
     * Update every automation in one submit.
     */
    public function update(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'automations' => ['required', 'array'],
            'automations.*.key' => ['required', 'string', Rule::in(array_keys(WhatsAppAutomation::DEFAULTS))],
            'automations.*.is_enabled' => ['required', 'boolean'],
            'automations.*.message' => ['nullable', 'string', 'max:1000'],
            'automations.*.template_name' => ['nullable', 'string', 'max:80'],
            'automations.*.language' => ['nullable', 'string', 'max:10'],
        ]);

        foreach ($data['automations'] as $automation) {
            $profile->whatsappAutomations()->updateOrCreate(
                ['key' => $automation['key']],
                [
                    'is_enabled' => (bool) $automation['is_enabled'],
                    'message' => $automation['message'] ?? null,
                    'template_name' => $automation['template_name'] ?? null,
                    'language' => $automation['language'] ?? 'en_US',
                ],
            );
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Automations updated.'),
        ]);

        return back();
    }

    /**
     * Add a keyword auto-reply.
     */
    public function storeKeyword(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'keywords' => ['required', 'string', 'max:500'],
            'message' => ['required', 'string', 'max:1000'],
            'is_enabled' => ['sometimes', 'boolean'],
            ...$this->ruleControls(),
        ]);

        $profile->whatsappAutomations()->create([
            'key' => 'keyword',
            'name' => $data['name'],
            'keywords' => $data['keywords'],
            'message' => $data['message'],
            'is_enabled' => (bool) ($data['is_enabled'] ?? true),
            'match_mode' => $data['match_mode'] ?? 'contains',
            'priority' => (int) ($data['priority'] ?? 0),
            'cooldown_minutes' => (int) ($data['cooldown_minutes'] ?? 0),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Keyword reply added.'),
        ]);

        return back();
    }

    /**
     * Update a keyword auto-reply.
     */
    public function updateKeyword(Request $request, WhatsAppAutomation $automation): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($automation->profile_id === $profile->id && $automation->key === 'keyword', 404);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'keywords' => ['sometimes', 'required', 'string', 'max:500'],
            'message' => ['sometimes', 'required', 'string', 'max:1000'],
            'is_enabled' => ['sometimes', 'boolean'],
            ...$this->ruleControls(),
        ]);

        $automation->update($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Keyword reply updated.'),
        ]);

        return back();
    }

    /**
     * Delete a keyword auto-reply.
     */
    public function destroyKeyword(Request $request, WhatsAppAutomation $automation): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($automation->profile_id === $profile->id && $automation->key === 'keyword', 404);

        $automation->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Keyword reply removed.'),
        ]);

        return back();
    }

    /**
     * Save the business hours that auto-replies are allowed in.
     */
    public function updateQuietHours(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
        ]);

        $profile->update([
            'automation_quiet_hours_enabled' => (bool) $data['enabled'],
            'automation_quiet_start' => $data['start'],
            'automation_quiet_end' => $data['end'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data['enabled']
                ? __('Auto-replies will pause between :start and :end.', [
                    'start' => $data['start'],
                    'end' => $data['end'],
                ])
                : __('Auto-replies will run at any hour.'),
        ]);

        return back();
    }

    /**
     * Save the optional AI fallback for messages no keyword rule matched.
     */
    public function updateAiFallback(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'daily_cap' => ['required', 'integer', 'min:0', 'max:200'],
        ]);

        $profile->update([
            'ai_fallback_enabled' => (bool) $data['enabled'],
            'ai_fallback_daily_cap' => (int) $data['daily_cap'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data['enabled']
                ? __('AI fallback is on. It answers up to :count messages a day when no rule matches.', ['count' => (int) $data['daily_cap']])
                : __('AI fallback is off. Only keyword rules reply.'),
        ]);

        return back();
    }

    /**
     * Preview which keyword rule answers a sample message.
     */
    public function test(Request $request, KeywordRuleEvaluator $evaluator): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $rules = $profile->whatsappAutomations()
            ->where('key', 'keyword')
            ->where('is_enabled', true)
            ->get();

        $evaluation = $evaluator->evaluate($profile, $rules, $data['message'], 'preview');

        if ($evaluation === null) {
            $fallbackReady = app(AiAssistant::class)->enabled() && $profile->ai_fallback_enabled;

            Inertia::flash('toast', [
                'type' => 'info',
                'message' => $fallbackReady
                    ? __('No keyword rule matches. The AI fallback would answer this message.')
                    : __('No enabled keyword rule matches that message.'),
            ]);

            return back();
        }

        $rule = $evaluation['rule'];

        Inertia::flash('toast', [
            'type' => $evaluation['quiet'] ? 'info' : 'success',
            'message' => $evaluation['quiet']
                ? __(':rule matches, but auto-replies are paused until :time.', [
                    'rule' => $rule->name,
                    'time' => $profile->automation_quiet_end,
                ])
                : __(':rule would reply immediately.', ['rule' => $rule->name]),
        ]);

        return back();
    }

    /**
     * Validation rules shared by the keyword rule forms.
     *
     * @return array<string, mixed>
     */
    private function ruleControls(): array
    {
        return [
            'match_mode' => ['sometimes', 'string', Rule::in(KeywordMatcher::MODES)],
            'priority' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'cooldown_minutes' => ['sometimes', 'integer', 'min:0', 'max:1440'],
        ];
    }
}
