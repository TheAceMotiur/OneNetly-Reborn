<?php

namespace App\Http\Controllers\Instagram;

use App\Http\Controllers\Controller;
use App\Models\AutomationActivity;
use App\Models\AutomationFlow;
use App\Models\AutomationPause;
use App\Models\InstagramAutomation;
use App\Models\InstagramMessage;
use App\Services\MetaOAuth;
use App\Support\Automations\FlowAnalytics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show Instagram connection, automations and the direct message inbox.
     */
    public function __invoke(Request $request): Response
    {
        $account = $this->automationAccount($request);
        $profile = $account->workspaceProfile();

        InstagramAutomation::ensureDefaults($profile);

        $automationRows = $profile->instagramAutomations()->whereIn('key', array_keys(InstagramAutomation::DEFAULTS))->get()->keyBy('key')->all();
        $keywordRules = $profile->instagramAutomations()->where('key', 'keyword')->get();
        $flows = $profile->automationFlows()->where('platform', 'instagram')->get();

        $ruleReplies = $profile->automationActivities()
            ->where('tool', 'instagram')
            ->where('automation_key', 'keyword')
            ->where('status', AutomationActivity::STATUS_SENT)
            ->where('created_at', '>=', now()->subDays(30))
            ->whereNotNull('rule_name')
            ->selectRaw('rule_name, COUNT(*) as total')
            ->groupBy('rule_name')
            ->pluck('total', 'rule_name');

        $messages = $profile->instagramMessages()
            ->where('channel', 'messenger')
            ->limit(200)
            ->get();

        $activity = $profile->instagramMessages()->limit(12)->get();

        $sent = $profile->instagramMessages()
            ->where('direction', 'outbound')
            ->whereIn('status', ['sent', 'delivered', 'read'])
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        $received = $profile->instagramMessages()
            ->where('direction', 'inbound')
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        $conversations = $profile->instagramMessages()
            ->where('channel', 'messenger')
            ->whereNotNull('igsid')
            ->distinct()
            ->count('igsid');

        return Inertia::render('instagram/Index', [
            'profile' => [
                'username' => $profile->username,
                'name' => $profile->display_name ?: $profile->username,
            ],
            'connection' => [
                'platform_enabled' => (bool) setting('instagram_enabled', true),
                'enabled' => $account->instagram_enabled,
                'username' => $account->instagram_username,
                'account_id' => $account->instagram_account_id,
                'has_token' => filled($account->instagram_access_token),
                'webhook_url' => route('webhooks.instagram'),
                'graph_version' => (string) (setting('instagram_graph_version') ?: 'v21.0'),
                'oauth_available' => app(MetaOAuth::class)->isConfigured(),
                'connect_url' => route('meta.connect'),
            ],
            'automations' => collect(InstagramAutomation::DEFAULTS)
                ->map(function (array $definition, string $key) use ($automationRows): array {
                    $row = $automationRows[$key] ?? null;

                    return [
                        'key' => $key,
                        'label' => $definition['label'],
                        'description' => $definition['description'],
                        'is_enabled' => (bool) data_get($row, 'is_enabled', true),
                        'message' => (string) data_get($row, 'message', $definition['message']),
                        'keywords' => (string) data_get($row, 'keywords', ''),
                    ];
                })
                ->values()
                ->all(),
            'keywordRules' => $keywordRules
                ->sortBy([['priority', 'desc'], ['id', 'asc']])
                ->map(fn (InstagramAutomation $rule): array => [
                    'id' => $rule->id,
                    'name' => $rule->name,
                    'keywords' => $rule->keywords,
                    'match_mode' => $rule->match_mode ?: 'contains',
                    'priority' => (int) $rule->priority,
                    'cooldown_minutes' => (int) $rule->cooldown_minutes,
                    'replies_30d' => (int) ($ruleReplies[$rule->name] ?? 0),
                    'message' => $rule->message,
                    'is_enabled' => $rule->is_enabled,
                ])
                ->values()
                ->all(),
            'quietHours' => [
                'enabled' => (bool) $profile->automation_quiet_hours_enabled,
                'start' => (string) ($profile->automation_quiet_start ?: '22:00'),
                'end' => (string) ($profile->automation_quiet_end ?: '08:00'),
                'timezone' => $profile->timezone ?: (string) config('app.timezone'),
            ],
            'flows' => $flows->map->payload()->all(),
            'flowTriggers' => AutomationFlow::triggersFor('instagram'),
            'flowStats' => app(FlowAnalytics::class)->forFlows($flows),
            'paused' => $profile->automationsPaused('instagram'),
            'pauses' => AutomationPause::activeFor($profile, 'instagram'),
            'automationActivity' => AutomationActivity::panelFor($profile, 'instagram'),
            'messages' => $messages
                ->map(fn (InstagramMessage $message): array => [
                    'id' => $message->id,
                    'igsid' => $message->igsid,
                    'name' => $message->contact_name,
                    'direction' => $message->direction,
                    'body' => $message->body,
                    'status' => $message->status,
                    'error' => $message->error,
                    'created_at' => $message->created_at?->toDayDateTimeString(),
                    'created_human' => $message->created_at?->diffForHumans(),
                ])
                ->all(),
            'activity' => $activity
                ->map(fn (InstagramMessage $message): array => [
                    'id' => $message->id,
                    'name' => $message->contact_name,
                    'igsid' => $message->igsid,
                    'channel' => $message->channel,
                    'direction' => $message->direction,
                    'body' => $message->body,
                    'status' => $message->status,
                    'created_human' => $message->created_at?->diffForHumans(),
                ])
                ->all(),
            'stats' => [
                'conversations' => $conversations,
                'received' => $received,
                'sent' => $sent,
                'keyword_rules' => $keywordRules->count(),
                'automations' => $profile->instagramAutomations()->where('is_enabled', true)->count(),
            ],
        ]);
    }
}
