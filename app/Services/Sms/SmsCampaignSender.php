<?php

namespace App\Services\Sms;

use App\Models\ContactOptOut;
use App\Models\SmsCampaign;
use App\Models\SmsCampaignRecipient;
use App\Models\SmsContact;
use App\Models\SmsMessage;
use Illuminate\Support\Facades\DB;

/**
 * Sends one SMS campaign to its audience, skipping contacts who opted out.
 */
class SmsCampaignSender
{
    /**
     * The most numbers one run will text, keeping a web request bounded.
     */
    public const BATCH_LIMIT = 500;

    public function __construct(
        private readonly SmsAudience $audience,
        private readonly SmsGateway $gateway,
    ) {}

    /**
     * Deliver the campaign and store per-number results.
     */
    public function send(SmsCampaign $campaign): SmsCampaign
    {
        $campaign->loadMissing('profile');
        $profile = $campaign->profile;

        if (! $profile || ! setting('sms_enabled') || ! $this->gateway->enabled()) {
            $campaign->update(['status' => SmsCampaign::STATUS_FAILED]);

            return $campaign->refresh();
        }

        $campaign->update([
            'status' => SmsCampaign::STATUS_SENDING,
            'sent_count' => 0,
            'failed_count' => 0,
            'skipped_count' => 0,
        ]);

        $sent = 0;
        $failed = 0;
        $skipped = 0;

        $contacts = $this->audience
            ->query($profile, $campaign->audience, $campaign->segment)
            ->where('opted_in', true)
            ->orderBy('id')
            ->limit(self::BATCH_LIMIT)
            ->get();

        foreach ($contacts as $contact) {
            if (ContactOptOut::blocks($profile, 'sms', $contact->phone)) {
                $this->record($campaign, $contact, SmsCampaignRecipient::STATUS_SKIPPED, null, __('This number asked not to be texted.'));
                $skipped++;

                continue;
            }

            $message = $this->gateway->send($profile, $contact->phone, $this->render($campaign->message, $contact, $profile->restaurantName()));

            if ($message instanceof SmsMessage && $message->status !== 'failed') {
                $this->record($campaign, $contact, SmsCampaignRecipient::STATUS_SENT, $message, null);
                $contact->update(['last_messaged_at' => now()]);
                $sent++;

                continue;
            }

            $this->record(
                $campaign,
                $contact,
                SmsCampaignRecipient::STATUS_FAILED,
                $message,
                $message?->error ?? __('The SMS provider did not accept the message.'),
            );
            $failed++;
        }

        DB::transaction(function () use ($campaign, $sent, $failed, $skipped): void {
            $campaign->update([
                'status' => $sent === 0 && $failed > 0 ? SmsCampaign::STATUS_FAILED : SmsCampaign::STATUS_SENT,
                'sent_count' => $sent,
                'failed_count' => $failed,
                'skipped_count' => $skipped,
                'sent_at' => now(),
            ]);
        });

        return $campaign->refresh();
    }

    /**
     * Fill the short merge tags owners can use in a campaign.
     */
    private function render(string $message, SmsContact $contact, string $restaurant): string
    {
        return str_replace(
            ['{name}', '{first_name}', '{restaurant}'],
            [$contact->name ?: __('there'), $contact->name ?: __('there'), $restaurant],
            $message,
        );
    }

    /**
     * Save the outcome for one number.
     */
    private function record(
        SmsCampaign $campaign,
        SmsContact $contact,
        string $status,
        ?SmsMessage $message,
        ?string $error,
    ): void {
        SmsCampaignRecipient::query()->updateOrCreate(
            [
                'sms_campaign_id' => $campaign->id,
                'recipient' => $contact->phone,
            ],
            [
                'sms_message_id' => $message?->id,
                'name' => $contact->name,
                'status' => $status,
                'error' => $error === null ? null : mb_substr($error, 0, 490),
                'sent_at' => $status === SmsCampaignRecipient::STATUS_SENT ? now() : null,
            ],
        );
    }
}
