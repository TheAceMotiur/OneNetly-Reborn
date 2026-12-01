<?php

namespace App\Http\Controllers\EmailMarketing;

use App\Http\Controllers\Controller;
use App\Models\AutomationActivity;
use App\Models\EmailAutomation;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignEvent;
use App\Models\EmailSequence;
use App\Models\EmailSequenceEnrollment;
use App\Models\EmailSequenceStep;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the email marketing workspace for one page.
     */
    public function __invoke(Request $request): Response
    {
        $account = $this->automationAccount($request);
        $profile = $account->workspaceProfile();

        EmailAutomation::ensureDefaults($profile);

        $automation = $profile->emailAutomations()->where('key', 'welcome')->first();
        $campaigns = $profile->emailCampaigns()->latest('id')->limit(20)->get();
        $subscribers = $profile->subscribers()->latest()->limit(200)->get();
        $variants = $this->variantStats($campaigns);
        $sequences = $profile->emailSequences()
            ->with('steps')
            ->withCount([
                'enrollments as active_enrollments_count' => fn ($query) => $query->where('status', EmailSequenceEnrollment::STATUS_ACTIVE),
                'enrollments as completed_enrollments_count' => fn ($query) => $query->where('status', EmailSequenceEnrollment::STATUS_COMPLETED),
            ])
            ->limit(20)
            ->get();

        return Inertia::render('email-marketing/Index', [
            'profile' => [
                'username' => $profile->username,
                'name' => $profile->display_name ?: $profile->username,
            ],
            'campaigns' => $campaigns
                ->map(fn (EmailCampaign $campaign): array => [
                    'id' => $campaign->id,
                    'name' => $campaign->name,
                    'subject' => $campaign->subject,
                    'subject_b' => $campaign->subject_b,
                    'ab_split' => $campaign->ab_split,
                    'body' => $campaign->body,
                    'status' => $campaign->status,
                    'audience_source' => $campaign->audience_source,
                    'audience_label' => EmailCampaign::AUDIENCES[$campaign->audience_source ?? 'all'] ?? 'Everyone',
                    'segment_tags' => $campaign->segment_tags ?? [],
                    'scheduled_at' => $campaign->scheduled_at?->toDayDateTimeString(),
                    'scheduled_at_input' => $campaign->scheduled_at?->format('Y-m-d\TH:i'),
                    'sent_count' => $campaign->sent_count,
                    'failed_count' => $campaign->failed_count,
                    'opens' => $campaign->unique_opens,
                    'clicks' => $campaign->unique_clicks,
                    'open_rate' => $campaign->openRate(),
                    'click_rate' => $campaign->clickRate(),
                    'variants' => $variants[$campaign->id] ?? null,
                    'sent_at' => $campaign->sent_at?->toDayDateTimeString(),
                    'created_at' => $campaign->created_at?->toDayDateTimeString(),
                ])
                ->all(),
            'subscribers' => $subscribers
                ->map(fn (Subscriber $subscriber): array => [
                    'id' => $subscriber->id,
                    'email' => $subscriber->email,
                    'source' => $subscriber->source,
                    'status' => $subscriber->status,
                    'tags' => $subscriber->tags ?? [],
                    'delivery_failures' => $subscriber->delivery_failures,
                    'created_at' => $subscriber->created_at?->toDayDateTimeString(),
                ])
                ->all(),
            'sequences' => $sequences->map(fn (EmailSequence $sequence): array => [
                'id' => $sequence->id,
                'name' => $sequence->name,
                'is_active' => $sequence->is_active,
                'steps' => $sequence->steps->map(fn (EmailSequenceStep $step): array => [
                    'id' => $step->id,
                    'delay_hours' => $step->delay_hours,
                    'subject' => $step->subject,
                    'body' => $step->body,
                ])->all(),
                'active_enrollments' => (int) $sequence->active_enrollments_count,
                'completed_enrollments' => (int) $sequence->completed_enrollments_count,
            ])->all(),
            'automation' => [
                'key' => 'welcome',
                'label' => EmailAutomation::DEFAULTS['welcome']['label'],
                'description' => EmailAutomation::DEFAULTS['welcome']['description'],
                'is_enabled' => (bool) data_get($automation, 'is_enabled', true),
                'subject' => (string) data_get($automation, 'subject', EmailAutomation::DEFAULTS['welcome']['subject']),
                'body' => (string) data_get($automation, 'body', EmailAutomation::DEFAULTS['welcome']['body']),
            ],
            'automationActivity' => AutomationActivity::panelFor($profile, 'email'),
            'settings' => [
                'enabled' => $account->email_marketing_enabled,
                'reply_to' => $account->email_reply_to,
                'footer' => $account->email_footer,
                'double_opt_in' => (bool) $account->email_double_opt_in,
            ],
            'audiences' => EmailCampaign::AUDIENCES,
            'stats' => [
                'subscribers' => $profile->subscribers()->count(),
                'campaigns' => $profile->emailCampaigns()->count(),
                'emails_sent' => (int) $profile->emailCampaigns()->sum('sent_count'),
                'sent_30_days' => (int) $profile->emailCampaigns()
                    ->where('sent_at', '>=', now()->subDays(30))
                    ->sum('sent_count'),
                'opens' => (int) $profile->emailCampaigns()->sum('unique_opens'),
                'clicks' => (int) $profile->emailCampaigns()->sum('unique_clicks'),
                'scheduled' => $profile->emailCampaigns()
                    ->where('status', EmailCampaign::STATUS_SCHEDULED)
                    ->count(),
                'pending' => $profile->subscribers()->where('status', Subscriber::STATUS_PENDING)->count(),
                'bounced' => $profile->subscribers()->where('status', Subscriber::STATUS_BOUNCED)->count(),
                'welcome_enabled' => (bool) data_get($automation, 'is_enabled', true),
            ],
        ]);
    }

    /**
     * Unique opens and clicks for the A and B subject of each campaign.
     *
     * @param  Collection<int, EmailCampaign>  $campaigns
     * @return array<int, array{a: array{opens: int, clicks: int}, b: array{opens: int, clicks: int}}>
     */
    private function variantStats(Collection $campaigns): array
    {
        if ($campaigns->isEmpty()) {
            return [];
        }

        $rows = EmailCampaignEvent::query()
            ->whereIn('email_campaign_id', $campaigns->pluck('id'))
            ->whereNotNull('variant')
            ->selectRaw('email_campaign_id, variant, type, COUNT(DISTINCT subscriber_id) as people')
            ->groupBy('email_campaign_id', 'variant', 'type')
            ->get();

        $stats = [];

        foreach ($campaigns as $campaign) {
            $stats[$campaign->id] = [
                'a' => ['opens' => 0, 'clicks' => 0],
                'b' => ['opens' => 0, 'clicks' => 0],
            ];
        }

        foreach ($rows as $row) {
            $variant = $row->variant === 'b' ? 'b' : 'a';
            $type = $row->type === 'click' ? 'clicks' : 'opens';

            $stats[(int) $row->email_campaign_id][$variant][$type] = (int) $row->people;
        }

        return $stats;
    }
}
