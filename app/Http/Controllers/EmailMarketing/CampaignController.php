<?php

namespace App\Http\Controllers\EmailMarketing;

use App\Http\Controllers\Controller;
use App\Models\EmailCampaign;
use App\Models\Subscriber;
use App\Services\AuditLogger;
use App\Services\EmailCampaignSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CampaignController extends Controller
{
    /**
     * Save a campaign as a draft or schedule it for later.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'subject' => ['required', 'string', 'max:150'],
            'subject_b' => ['nullable', 'string', 'max:150'],
            'ab_split' => ['nullable', 'integer', 'min:10', 'max:90'],
            'body' => ['required', 'string', 'max:10000'],
            'audience_source' => ['nullable', 'string', Rule::in(array_keys(EmailCampaign::AUDIENCES))],
            'segment_tags' => ['nullable', 'string', 'max:500'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        $segmentTags = Subscriber::normaliseTags($data['segment_tags'] ?? null);

        if (($data['audience_source'] ?? 'all') === 'tags' && $segmentTags === []) {
            throw ValidationException::withMessages([
                'segment_tags' => __('Add at least one tag to send to a tagged segment.'),
            ]);
        }

        $scheduledAt = filled($data['scheduled_at'] ?? null)
            ? Carbon::parse($data['scheduled_at'])
            : null;

        $profile->emailCampaigns()->create([
            'name' => $data['name'],
            'subject' => $data['subject'],
            'subject_b' => $data['subject_b'] ?? null,
            'ab_split' => (int) ($data['ab_split'] ?? 50),
            'body' => $data['body'],
            'audience_source' => ($data['audience_source'] ?? 'all') === 'all' ? null : $data['audience_source'],
            'segment_tags' => $segmentTags !== [] ? $segmentTags : null,
            'status' => $scheduledAt !== null ? EmailCampaign::STATUS_SCHEDULED : EmailCampaign::STATUS_DRAFT,
            'scheduled_at' => $scheduledAt,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $scheduledAt !== null
                ? __('Campaign scheduled for :date.', ['date' => $scheduledAt->toDayDateTimeString()])
                : __('Campaign saved. Send it when you are ready.'),
        ]);

        return back();
    }

    /**
     * Send a campaign now, whether it was a draft or scheduled.
     */
    public function send(Request $request, EmailCampaign $campaign): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);

        $campaign = app(EmailCampaignSender::class)->send($campaign);

        app(AuditLogger::class)->log($profile, 'email.campaign_sent', __('Email campaign :name sent to :count subscribers.', [
            'name' => $campaign->name,
            'count' => $campaign->sent_count,
        ]));

        Inertia::flash('toast', [
            'type' => $campaign->status === EmailCampaign::STATUS_FAILED ? 'error' : 'success',
            'message' => $campaign->status === EmailCampaign::STATUS_FAILED
                ? __('The campaign could not be sent. Check your mail settings.')
                : __('Campaign sent to :sent subscribers (:failed failed).', [
                    'sent' => $campaign->sent_count,
                    'failed' => $campaign->failed_count,
                ]),
        ]);

        return back();
    }

    /**
     * Cancel a scheduled campaign and return it to drafts.
     */
    public function cancel(Request $request, EmailCampaign $campaign): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);
        abort_unless($campaign->status === EmailCampaign::STATUS_SCHEDULED, 409);

        $campaign->update([
            'status' => EmailCampaign::STATUS_DRAFT,
            'scheduled_at' => null,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Schedule cancelled. The campaign is a draft again.'),
        ]);

        return back();
    }

    /**
     * Delete a campaign.
     */
    public function destroy(Request $request, EmailCampaign $campaign): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);

        $campaign->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign deleted.')]);

        return back();
    }
}
