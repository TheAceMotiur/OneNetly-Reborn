<?php

namespace App\Http\Controllers\WhatsApp;

use App\Enums\InboxChannel;
use App\Http\Controllers\Controller;
use App\Models\AutomationActivity;
use App\Models\AutomationPause;
use App\Models\User;
use App\Models\WhatsAppAiAgent;
use App\Models\WhatsAppApiKey;
use App\Models\WhatsAppAutomation;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppCampaignVariant;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppConversationNote;
use App\Models\WhatsAppDeal;
use App\Models\WhatsAppDealTask;
use App\Models\WhatsAppFlow;
use App\Models\WhatsAppFlowEvent;
use App\Models\WhatsAppFlowSession;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSavedReply;
use App\Models\WhatsAppTag;
use App\Models\WhatsAppTemplate;
use App\Services\Ai\AiAssistant;
use App\Services\WhatsAppEmbeddedSignup;
use App\Services\WhatsAppFlowRunner;
use App\Services\WhatsAppSendingBudget;
use App\Support\WhatsAppMessageReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show connection status, campaigns, automations, inbox and contacts.
     */
    public function __invoke(Request $request): Response
    {
        $account = $this->automationAccount($request);
        $profile = $account->workspaceProfile();

        WhatsAppAutomation::ensureDefaults($profile);

        $aiAgent = WhatsAppAiAgent::for($profile);

        $automationRows = $profile->whatsappAutomations()->get()->keyBy('key')->all();
        $keywordRules = $profile->whatsappAutomations()->where('key', 'keyword')->get();
        $contacts = $profile->whatsappContacts()->limit(200)->get();
        $messages = $profile->whatsappMessages()->limit(200)->get();
        $campaigns = $profile->whatsappCampaigns()->with('variants')->limit(20)->get();
        $conversationRows = $profile->whatsappConversations()
            ->with(['assignee', 'tags', 'notes.author'])
            ->get();
        $lastInboundByThread = $profile->whatsappMessages()
            ->where('direction', 'inbound')
            ->selectRaw('channel, contact_phone, MAX(created_at) as last_at')
            ->groupBy('channel', 'contact_phone')
            ->get()
            ->keyBy(fn (WhatsAppMessage $row): string => ($row->channel ?: InboxChannel::Whatsapp->value).':'.$row->contact_phone);
        $deliveryReport = app(WhatsAppMessageReport::class);
        $team = $profile->members()->get(['users.id', 'users.name'])
            ->push($account)
            ->push($profile->user)
            ->filter()
            ->unique('id')
            ->values();
        $tags = $profile->whatsappTags()->get();
        $savedReplies = $profile->whatsappSavedReplies()->get();
        $templates = $profile->whatsappTemplates()->get();
        $flows = $profile->whatsappFlows()->get();
        $flowSessions = $profile->whatsappFlows()
            ->join('whatsapp_flow_sessions', 'whatsapp_flow_sessions.whatsapp_flow_id', '=', 'whatsapp_flows.id')
            ->selectRaw('whatsapp_flows.id as flow_id, whatsapp_flow_sessions.status as status, COUNT(*) as total')
            ->groupBy('whatsapp_flows.id', 'whatsapp_flow_sessions.status')
            ->get()
            ->groupBy('flow_id');
        $flowRuns = WhatsAppFlowSession::query()
            ->where('profile_id', $profile->id)
            ->with(['flow', 'events' => fn ($query) => $query->latest('id')->limit(12)])
            ->latest('updated_at')
            ->limit(15)
            ->get();
        $staleSessions = WhatsAppFlowSession::query()
            ->where('profile_id', $profile->id)
            ->whereIn('status', [WhatsAppFlowSession::STATUS_ACTIVE, WhatsAppFlowSession::STATUS_WAITING])
            ->where('updated_at', '<', now()->subDays(WhatsAppFlowRunner::STALE_DAYS))
            ->count();
        $deals = $profile->whatsappDeals()->with(['owner', 'tasks'])->limit(100)->get();
        $apiKeys = $profile->whatsappApiKeys()->limit(20)->get();

        /** @var Collection<string, int> $ruleReplies */
        $ruleReplies = $profile->automationActivities()
            ->where('tool', 'whatsapp')
            ->where('automation_key', 'keyword')
            ->where('status', AutomationActivity::STATUS_SENT)
            ->where('created_at', '>=', now()->subDays(30))
            ->whereNotNull('rule_name')
            ->selectRaw('rule_name, COUNT(*) as total')
            ->groupBy('rule_name')
            ->pluck('total', 'rule_name');

        $sent = $profile->whatsappMessages()
            ->where('direction', 'outbound')
            ->whereIn('status', ['sent', 'delivered', 'read'])
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        $received = $profile->whatsappMessages()
            ->where('direction', 'inbound')
            ->where('created_at', '>=', now()->subDays(30))
            ->count();

        $conversations = $profile->whatsappMessages()
            ->distinct()
            ->count('contact_phone');

        return Inertia::render('whatsapp/Index', [
            'profile' => [
                'username' => $profile->username,
                'name' => $profile->display_name ?: $profile->username,
            ],
            'connection' => [
                'platform_enabled' => (bool) setting('whatsapp_enabled', true),
                'enabled' => $account->whatsapp_enabled,
                'display_number' => $account->whatsapp_display_number,
                'phone_number_id' => $account->whatsapp_phone_number_id,
                'business_account_id' => $account->whatsapp_business_account_id,
                'has_token' => filled($account->whatsapp_access_token),
                'order_updates' => $account->whatsapp_order_updates,
                'reservation_updates' => $account->whatsapp_reservation_updates,
                'webhook_url' => route('webhooks.whatsapp'),
                'verify_token' => filled(setting('whatsapp_verify_token'))
                    ? (string) setting('whatsapp_verify_token')
                    : null,
                'api_version' => (string) (setting('whatsapp_api_version') ?: 'v21.0'),
                'embedded_signup' => [
                    'available' => app(WhatsAppEmbeddedSignup::class)->isConfigured(),
                    'app_id' => filled(setting('facebook_app_id')) ? (string) setting('facebook_app_id') : null,
                    'config_id' => filled(setting('whatsapp_config_id')) ? (string) setting('whatsapp_config_id') : null,
                    'version' => (string) (setting('whatsapp_api_version') ?: 'v21.0'),
                ],
            ],
            'automations' => collect(WhatsAppAutomation::DEFAULTS)
                ->map(function (array $definition, string $key) use ($automationRows): array {
                    $row = $automationRows[$key] ?? null;

                    return [
                        'key' => $key,
                        'label' => $definition['label'],
                        'description' => $definition['description'],
                        'is_enabled' => (bool) data_get($row, 'is_enabled', true),
                        'message' => (string) data_get($row, 'message', $definition['message']),
                        'template_name' => data_get($row, 'template_name'),
                        'language' => (string) data_get($row, 'language', 'en_US'),
                    ];
                })
                ->values()
                ->all(),
            'keywordRules' => $keywordRules
                ->sortBy([['priority', 'desc'], ['id', 'asc']])
                ->map(fn (WhatsAppAutomation $rule): array => [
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
            'aiFallback' => [
                'enabled' => (bool) $profile->ai_fallback_enabled,
                'daily_cap' => (int) $profile->ai_fallback_daily_cap,
                'available' => app(AiAssistant::class)->enabled(),
            ],
            'aiAgent' => [
                'name' => $aiAgent->name,
                'tone' => $aiAgent->tone,
                'persona' => $aiAgent->persona,
                'instructions' => $aiAgent->instructions,
                'knowledge_enabled' => $aiAgent->knowledge_enabled,
                'auto_reply' => $aiAgent->auto_reply,
                'handoff_keywords' => $aiAgent->handoff_keywords,
                'max_replies_per_conversation' => $aiAgent->conversationCap(),
                'tones' => WhatsAppAiAgent::TONES,
            ],
            'quietHours' => [
                'enabled' => (bool) $profile->automation_quiet_hours_enabled,
                'start' => (string) ($profile->automation_quiet_start ?: '22:00'),
                'end' => (string) ($profile->automation_quiet_end ?: '08:00'),
                'timezone' => $profile->timezone ?: (string) config('app.timezone'),
            ],
            'paused' => $profile->automationsPaused('whatsapp'),
            'pauses' => AutomationPause::activeFor($profile, 'whatsapp'),
            'automationActivity' => AutomationActivity::panelFor($profile, 'whatsapp'),
            'campaigns' => $campaigns
                ->map(fn (WhatsAppCampaign $campaign): array => [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'message' => $campaign->message,
                    'template_name' => $campaign->template_name,
                    'status' => $campaign->status,
                    'sent_count' => $campaign->sent_count,
                    'failed_count' => $campaign->failed_count,
                    'sent_at' => $campaign->sent_at?->toDayDateTimeString(),
                    'scheduled_at' => $campaign->scheduled_at?->toDayDateTimeString(),
                    'created_at' => $campaign->created_at?->toDayDateTimeString(),
                    'variants' => $campaign->variants
                        ->map(fn (WhatsAppCampaignVariant $variant): array => [
                            'id' => $variant->id,
                            'label' => $variant->label,
                            'body' => $variant->body,
                            'weight' => $variant->weight,
                        ])
                        ->values()
                        ->all(),
                ])
                ->all(),
            'budget' => [
                'limit' => (int) $account->whatsapp_daily_limit,
                'remaining' => app(WhatsAppSendingBudget::class)->remaining($profile),
            ],
            'contacts' => $contacts
                ->map(fn (WhatsAppContact $contact): array => [
                    'id' => $contact->id,
                    'phone' => $contact->phone,
                    'name' => $contact->name,
                    'email' => $contact->email,
                    'source' => $contact->source,
                    'opted_in' => $contact->opted_in,
                    'last_messaged_at' => $contact->last_messaged_at?->diffForHumans(),
                    'created_at' => $contact->created_at?->toDateString(),
                ])
                ->all(),
            'accountUserId' => $account->id,
            'conversations' => $conversationRows
                ->map(function (WhatsAppConversation $conversation) use ($lastInboundByThread): array {
                    $thread = $conversation->channel ?: InboxChannel::Whatsapp->value;
                    $lastInboundAt = $lastInboundByThread->get($thread.':'.$conversation->contact_phone)?->last_at;
                    $windowOpen = $lastInboundAt !== null
                        && Carbon::parse($lastInboundAt)->greaterThan(now()->subDay());

                    return [
                        'id' => $conversation->id,
                        'channel' => $thread,
                        'handle' => $conversation->contact_handle ?: $conversation->contact_phone,
                        'phone' => $conversation->contact_phone,
                        'name' => $conversation->contact_name,
                        'status' => $conversation->status,
                        'priority' => $conversation->priority,
                        'assigned_to' => $conversation->assigned_to,
                        'assignee_name' => $conversation->assignee?->name,
                        'is_archived' => $conversation->is_archived,
                        'is_pinned' => $conversation->is_pinned,
                        'is_snoozed' => (bool) $conversation->snoozed_until?->isFuture(),
                        'unread_count' => $conversation->unread_count,
                        'snoozed_until' => $conversation->snoozed_until?->toDayDateTimeString(),
                        'last_message_at' => $conversation->last_message_at?->toDayDateTimeString(),
                        'last_inbound_human' => $lastInboundAt !== null ? Carbon::parse($lastInboundAt)->diffForHumans() : null,
                        'window_open' => $windowOpen,
                        'window_expires_at' => $windowOpen ? Carbon::parse($lastInboundAt)->addDay()->diffForHumans() : null,
                        'tag_ids' => $conversation->tags->pluck('id')->values()->all(),
                        'tags' => $conversation->tags
                            ->map(fn (WhatsAppTag $tag): array => [
                                'id' => $tag->id,
                                'name' => $tag->name,
                                'color' => $tag->color,
                            ])
                            ->values()
                            ->all(),
                        'notes' => $conversation->notes
                            ->map(fn (WhatsAppConversationNote $note): array => [
                                'id' => $note->id,
                                'body' => $note->body,
                                'author' => $note->author?->name,
                                'created_human' => $note->created_at?->diffForHumans(),
                            ])
                            ->values()
                            ->all(),
                    ];
                })
                ->values()
                ->all(),
            'channels' => collect(InboxChannel::cases())
                ->map(function (InboxChannel $channel) use ($profile, $conversationRows): array {
                    $rows = $conversationRows->where('channel', $channel->value);

                    return [
                        'value' => $channel->value,
                        'label' => $channel->label(),
                        'handle_label' => $channel->handleLabel(),
                        'available' => $channel->availableFor($profile->user),
                        'conversations' => $rows->count(),
                        'unread' => (int) $rows->sum('unread_count'),
                    ];
                })
                ->values()
                ->all(),
            'templates' => $templates
                ->map(fn (WhatsAppTemplate $template): array => [
                    'id' => $template->id,
                    'name' => $template->name,
                    'category' => $template->category,
                    'language' => $template->language,
                    'header' => $template->header,
                    'body' => $template->body,
                    'footer' => $template->footer,
                    'buttons' => $template->buttons ?? [],
                    'status' => $template->status,
                ])
                ->values()
                ->all(),
            'flows' => $flows
                ->map(fn (WhatsAppFlow $flow): array => [
                    'id' => $flow->id,
                    'name' => $flow->name,
                    'trigger_type' => $flow->trigger_type,
                    'trigger_keyword' => $flow->trigger_keyword,
                    'description' => $flow->description,
                    'steps' => $flow->steps,
                    'is_active' => $flow->is_active,
                    'sessions' => collect($flowSessions->get($flow->id, collect()))
                        ->pluck('total', 'status')
                        ->all(),
                ])
                ->values()
                ->all(),
            'flowRuns' => $flowRuns
                ->map(fn (WhatsAppFlowSession $session): array => [
                    'id' => $session->id,
                    'flow' => $session->flow?->name ?? __('Deleted flow'),
                    'contact' => $session->contact_phone,
                    'name' => data_get($session->context, 'name'),
                    'status' => $session->status,
                    'current_node' => $session->current_node,
                    'current_step' => $session->current_step,
                    'last_error' => $session->last_error,
                    'updated_human' => $session->updated_at?->diffForHumans(),
                    'events' => $session->events
                        ->map(fn (WhatsAppFlowEvent $event): array => [
                            'id' => $event->id,
                            'node_id' => $event->node_id,
                            'node_type' => $event->node_type,
                            'status' => $event->status,
                            'detail' => $event->detail,
                            'duration_ms' => $event->duration_ms,
                            'created_human' => $event->created_at?->diffForHumans(),
                        ])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
            'staleSessions' => $staleSessions,
            'deals' => $deals
                ->map(fn (WhatsAppDeal $deal): array => [
                    'id' => $deal->id,
                    'title' => $deal->title,
                    'contact_name' => $deal->contact_name,
                    'contact_phone' => $deal->contact_phone,
                    'value' => (float) $deal->value,
                    'currency' => $deal->currency,
                    'stage' => $deal->stage,
                    'owner_id' => $deal->owner_id,
                    'owner_name' => $deal->owner?->name,
                    'notes' => $deal->notes,
                    'created_at' => $deal->created_at?->toDateString(),
                    'closed_at' => $deal->closed_at?->toDateString(),
                    'tasks' => $deal->tasks
                        ->map(fn (WhatsAppDealTask $task): array => [
                            'id' => $task->id,
                            'title' => $task->title,
                            'due_at' => $task->due_at?->toDateString(),
                            'completed_at' => $task->completed_at?->toDateString(),
                        ])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
            'apiKeys' => $apiKeys
                ->map(fn (WhatsAppApiKey $key): array => [
                    'id' => $key->id,
                    'name' => $key->name,
                    'scopes' => $key->scopes ?? WhatsAppApiKey::SCOPES,
                    'last_used_at' => $key->last_used_at?->diffForHumans(),
                    'created_at' => $key->created_at?->toDateString(),
                ])
                ->values()
                ->all(),
            'apiEndpoint' => url('/api/whatsapp'),
            'dealStages' => WhatsAppDeal::STAGES,
            'team' => $team
                ->map(fn (User $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                ])
                ->values()
                ->all(),
            'tags' => $tags
                ->map(fn (WhatsAppTag $tag): array => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'color' => $tag->color,
                ])
                ->values()
                ->all(),
            'savedReplies' => $savedReplies
                ->map(fn (WhatsAppSavedReply $reply): array => [
                    'id' => $reply->id,
                    'title' => $reply->title,
                    'body' => $reply->body,
                ])
                ->values()
                ->all(),
            'messages' => $messages
                ->map(fn (WhatsAppMessage $message): array => [
                    'id' => $message->id,
                    'channel' => $message->channel ?: InboxChannel::Whatsapp->value,
                    'handle' => $message->contact_handle ?: $message->contact_phone,
                    'phone' => $message->contact_phone,
                    'name' => $message->contact_name,
                    'direction' => $message->direction,
                    'type' => $message->message_type,
                    'body' => $message->body,
                    'template_name' => $message->template_name,
                    'status' => $message->status,
                    'is_starred' => (bool) $message->is_starred,
                    'error' => $message->error,
                    'media_kind' => $message->mediaKind(),
                    'media_url' => $message->direction === 'inbound' && $message->mediaId() !== null
                        ? route('whatsapp.messages.media', $message)
                        : null,
                    'delivery' => $deliveryReport->for($message),
                    'ai' => (bool) data_get($message->meta, 'ai_generated', false),
                    'created_at' => $message->created_at?->toDayDateTimeString(),
                    'created_human' => $message->created_at?->diffForHumans(),
                ])
                ->all(),
            'stats' => [
                'contacts' => $profile->whatsappContacts()->count(),
                'opted_in' => $profile->whatsappContacts()->where('opted_in', true)->count(),
                'sent' => $sent,
                'received' => $received,
                'campaigns' => $profile->whatsappCampaigns()->count(),
                'conversations' => $conversations,
                'keyword_rules' => $keywordRules->count(),
            ],
        ]);
    }
}
