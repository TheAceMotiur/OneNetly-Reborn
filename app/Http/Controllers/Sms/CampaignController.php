<?php

namespace App\Http\Controllers\Sms;

use App\Http\Controllers\Controller;
use App\Models\SmsCampaign;
use App\Services\AuditLogger;
use App\Services\Sms\SmsCampaignSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CampaignController extends Controller
{
    /**
     * Create a draft campaign for the chosen audience.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'message' => ['required', 'string', 'max:1000'],
            'audience' => ['required', 'string', Rule::in(array_keys(SmsCampaign::AUDIENCES))],
            'segment' => ['nullable', 'string', 'max:120', 'required_unless:audience,all'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        $profile->smsCampaigns()->create([
            'name' => $data['name'],
            'message' => $data['message'],
            'audience' => $data['audience'],
            'segment' => $data['audience'] === SmsCampaign::AUDIENCE_ALL ? null : trim((string) ($data['segment'] ?? '')),
            'status' => filled($data['scheduled_at'] ?? null) ? SmsCampaign::STATUS_SCHEDULED : SmsCampaign::STATUS_DRAFT,
            'scheduled_at' => $data['scheduled_at'] ?? null,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => filled($data['scheduled_at'] ?? null)
                ? __('Campaign scheduled. It sends automatically at the chosen time.')
                : __('Campaign saved. Review the audience, then send it.'),
        ]);

        return back();
    }

    /**
     * Send a campaign now.
     */
    public function send(Request $request, SmsCampaign $campaign, SmsCampaignSender $sender): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);
        abort_unless($campaign->isSendable(), 422);

        $campaign = $sender->send($campaign);

        app(AuditLogger::class)->log($profile, 'sms.campaign_sent', __('SMS campaign :name sent to :sent contacts.', [
            'name' => $campaign->name,
            'sent' => $campaign->sent_count,
        ]));

        Inertia::flash('toast', [
            'type' => $campaign->status === SmsCampaign::STATUS_FAILED ? 'error' : 'success',
            'message' => $campaign->status === SmsCampaign::STATUS_FAILED
                ? __('The campaign could not be sent. Check the SMS provider and that contacts opted in.')
                : __('Campaign sent to :sent contacts (:failed failed, :skipped skipped).', [
                    'sent' => $campaign->sent_count,
                    'failed' => $campaign->failed_count,
                    'skipped' => $campaign->skipped_count,
                ]),
        ]);

        return back();
    }

    /**
     * Schedule a draft campaign for later.
     */
    public function schedule(Request $request, SmsCampaign $campaign): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);
        abort_unless(in_array($campaign->status, [
            SmsCampaign::STATUS_DRAFT,
            SmsCampaign::STATUS_SCHEDULED,
        ], true), 422);

        $data = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
        ]);

        $campaign->update([
            'status' => SmsCampaign::STATUS_SCHEDULED,
            'scheduled_at' => $data['scheduled_at'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Campaign scheduled for :date.', [
                'date' => $campaign->refresh()->scheduled_at?->toDayDateTimeString(),
            ]),
        ]);

        return back();
    }

    /**
     * Return a scheduled campaign to draft.
     */
    public function cancel(Request $request, SmsCampaign $campaign): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);
        abort_unless($campaign->status === SmsCampaign::STATUS_SCHEDULED, 422);

        $campaign->update([
            'status' => SmsCampaign::STATUS_DRAFT,
            'scheduled_at' => null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Scheduled send cancelled.')]);

        return back();
    }

    /**
     * Delete a campaign and its recipient results.
     */
    public function destroy(Request $request, SmsCampaign $campaign): RedirectResponse
    {
        $profile = $this->automationAccount($request)->workspaceProfile();

        abort_unless($campaign->profile_id === $profile->id, 404);

        $campaign->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Campaign deleted.')]);

        return back();
    }
}
