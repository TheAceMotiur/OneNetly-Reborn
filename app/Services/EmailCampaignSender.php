<?php

namespace App\Services;

use App\Mail\SubscriberBroadcast;
use App\Models\EmailCampaign;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailCampaignSender
{
    public function __construct(
        private readonly EmailTracking $tracking,
        private readonly EmailDelivery $delivery,
    ) {}

    /**
     * Send the campaign to its audience, honouring the segment, the A/B split
     * and per-subscriber tracking.
     */
    public function send(EmailCampaign $campaign): EmailCampaign
    {
        $campaign->loadMissing('profile');
        $profile = $campaign->profile;

        $sent = 0;
        $failed = 0;
        $blocked = 0;
        $account = $profile->user;
        $meter = app(UsageMeter::class);

        $profile->subscribers()
            ->deliverable()
            ->when(
                filled($campaign->audience_source) && $campaign->audience_source !== 'all' && $campaign->audience_source !== 'tags',
                fn (Builder $query) => $query->where('source', $campaign->audience_source),
            )
            ->when(
                filled($campaign->segment_tags),
                fn (Builder $query) => $query->where(function (Builder $query) use ($campaign): void {
                    foreach ($campaign->segment_tags as $tag) {
                        $query->orWhereJsonContains('tags', $tag);
                    }
                }),
            )
            ->orderBy('id')
            ->each(function (Subscriber $subscriber) use ($campaign, $profile, $account, $meter, &$sent, &$failed, &$blocked): void {
                if ($account instanceof User && ! $meter->allows($account, 'email_sent')) {
                    $blocked++;

                    return;
                }

                $variant = $campaign->variantFor($subscriber->email);

                try {
                    Mail::to($subscriber->email)->send(new SubscriberBroadcast(
                        $profile,
                        $campaign->subjectFor($subscriber->email),
                        $campaign->body,
                        route('subscribers.unsubscribe', $subscriber->token),
                        (string) ($profile->user->email_footer ?? ''),
                        $this->tracking->bodyHtml($campaign, $subscriber, $campaign->body, $variant),
                        $this->tracking->openUrl($campaign, $subscriber, $variant),
                    ));

                    $this->delivery->succeeded($subscriber);

                    if ($account instanceof User) {
                        $meter->record($account, 'email_sent');
                    }

                    $sent++;
                } catch (Throwable $exception) {
                    report($exception);

                    $this->delivery->failed($subscriber, $exception);

                    $failed++;
                }
            });

        $campaign->update([
            'status' => $sent === 0 && ($failed > 0 || $blocked > 0) ? EmailCampaign::STATUS_FAILED : EmailCampaign::STATUS_SENT,
            'sent_count' => $sent,
            'failed_count' => $failed,
            'scheduled_at' => null,
            'sent_at' => now(),
        ]);

        return $campaign->refresh();
    }
}
