<?php

namespace App\Http\Controllers\Twitter;

use App\Http\Controllers\Controller;
use App\Models\TwitterAutomation;
use App\Services\TwitterClient;
use App\Services\TwitterNotifier;
use App\Support\Automations\KeywordMatcher;
use App\Support\Automations\KeywordRuleEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AutomationController extends Controller
{
    /**
     * Update the mention auto-reply.
     */
    public function update(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'automations' => ['required', 'array'],
            'automations.*.key' => ['required', 'string', Rule::in(array_keys(TwitterAutomation::DEFAULTS))],
            'automations.*.is_enabled' => ['required', 'boolean'],
            'automations.*.message' => ['nullable', 'string', 'max:280'],
        ]);

        foreach ($data['automations'] as $automation) {
            $profile->twitterAutomations()->updateOrCreate(
                ['key' => $automation['key']],
                [
                    'is_enabled' => (bool) $automation['is_enabled'],
                    'message' => $automation['message'] ?? null,
                ],
            );
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Twitter automations updated.'),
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
            'message' => ['required', 'string', 'max:280'],
            'is_enabled' => ['sometimes', 'boolean'],
            ...$this->ruleControls(),
        ]);

        $profile->twitterAutomations()->create([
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
    public function updateKeyword(Request $request, TwitterAutomation $automation): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($automation->profile_id === $profile->id && $automation->key === 'keyword', 404);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'keywords' => ['sometimes', 'required', 'string', 'max:500'],
            'message' => ['sometimes', 'required', 'string', 'max:280'],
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
    public function destroyKeyword(Request $request, TwitterAutomation $automation): RedirectResponse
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
     * Poll X for new mentions now.
     */
    public function sync(Request $request, TwitterNotifier $notifier): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        if (! app(TwitterClient::class)->isConfigured($profile->user)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Connect your X account before syncing mentions.'),
            ]);

            return back();
        }

        $count = $notifier->sync($profile);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $count === 1
                ? __('Found new mentions and sent 1 reply.')
                : __('Synced mentions. :count replies sent.', ['count' => $count]),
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
     * Preview which keyword rule answers a sample mention.
     */
    public function test(Request $request, KeywordRuleEvaluator $evaluator): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $rules = $profile->twitterAutomations()
            ->where('key', 'keyword')
            ->where('is_enabled', true)
            ->get();

        $evaluation = $evaluator->evaluate($profile, $rules, $data['message'], 'preview', 'twitter');

        if ($evaluation === null) {
            $fallback = $profile->twitterAutomations()
                ->where('key', 'mention')
                ->where('is_enabled', true)
                ->exists();

            Inertia::flash('toast', [
                'type' => 'info',
                'message' => $fallback
                    ? __('No keyword rule matches. The mention auto-reply would answer this message.')
                    : __('No enabled keyword rule matches that message.'),
            ]);

            return back();
        }

        $rule = $evaluation['rule'];

        Inertia::flash('toast', [
            'type' => $evaluation['quiet'] ? 'info' : 'success',
            'message' => match (true) {
                $evaluation['quiet'] => __(':rule matches, but auto-replies are paused until :time.', [
                    'rule' => $rule->name,
                    'time' => $profile->automation_quiet_end,
                ]),
                $evaluation['cooldown_minutes'] > 0 => __(':rule matches, but it replied recently. It can answer again in :minutes minutes.', [
                    'rule' => $rule->name,
                    'minutes' => $evaluation['cooldown_minutes'],
                ]),
                default => __(':rule would reply immediately.', ['rule' => $rule->name]),
            },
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
