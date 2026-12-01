<?php

namespace App\Services;

use App\Models\ContactOptOut;
use App\Models\Profile;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppCampaignRecipient;
use App\Models\WhatsAppCampaignVariant;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppTrackedLink;
use Illuminate\Support\Collection;

class WhatsAppCampaignSender
{
    /**
     * Send the campaign to all opted-in contacts and record the result.
     */
    public function send(WhatsAppCampaign $campaign): WhatsAppCampaign
    {
        $campaign->loadMissing(['profile', 'variants']);
        $profile = $campaign->profile;
        $client = app(WhatsAppClient::class);

        if (! $client->isConfigured($profile->user)) {
            $campaign->update([
                'status' => WhatsAppCampaign::STATUS_FAILED,
                'sent_at' => now(),
            ]);

            return $campaign->refresh();
        }

        $budget = app(WhatsAppSendingBudget::class);
        $remaining = $budget->remaining($profile);

        if ($remaining <= 0) {
            $campaign->update(['status' => WhatsAppCampaign::STATUS_FAILED]);

            return $campaign->refresh();
        }

        $campaign->update(['status' => WhatsAppCampaign::STATUS_SENDING]);

        $alreadySent = $campaign->recipients()
            ->whereIn('status', [
                WhatsAppCampaignRecipient::STATUS_SENT,
                WhatsAppCampaignRecipient::STATUS_DELIVERED,
                WhatsAppCampaignRecipient::STATUS_READ,
            ])
            ->pluck('contact_phone')
            ->all();

        $sent = 0;
        $failed = 0;
        $variants = $campaign->variants;

        $profile->whatsappContacts()
            ->where('opted_in', true)
            ->whereNotIn('phone', $alreadySent)
            ->orderBy('id')
            ->each(function (WhatsAppContact $contact) use ($campaign, $client, $profile, $variants, &$sent, &$failed, &$remaining): void {
                if ($remaining <= 0) {
                    return;
                }

                $recipient = $campaign->recipients()->firstOrNew([
                    'contact_phone' => $contact->phone,
                ]);

                $recipient->contact_name = $contact->name;

                if (ContactOptOut::blocks($profile, 'whatsapp', $contact->phone)) {
                    $recipient->fill([
                        'status' => WhatsAppCampaignRecipient::STATUS_SKIPPED,
                        'error' => __('Contact opted out.'),
                    ])->save();

                    return;
                }

                $name = $contact->name ?: __('there');

                if (filled($campaign->template_name)) {
                    $message = $client->sendTemplate(
                        $profile,
                        $contact->phone,
                        (string) $campaign->template_name,
                        $campaign->language ?: 'en_US',
                        [$name],
                        $contact->name,
                    );
                } else {
                    $variant = $this->pickVariant($variants);

                    $body = strtr((string) ($variant?->body ?? $campaign->message ?? ''), [
                        '{name}' => $name,
                        '{restaurant}' => $profile->restaurantName(),
                    ]);

                    if (trim($body) === '') {
                        return;
                    }

                    $recipient->variant_label = $variant?->label;

                    $message = $client->sendText(
                        $profile,
                        $contact->phone,
                        $this->trackLinks($profile, $body, $campaign),
                        $contact->name,
                    );
                }

                $delivered = (bool) $message?->wasSent();

                $recipient->fill([
                    'status' => $delivered
                        ? WhatsAppCampaignRecipient::STATUS_SENT
                        : WhatsAppCampaignRecipient::STATUS_FAILED,
                    'whatsapp_message_id' => $message?->id,
                    'error' => $message?->error,
                    'sent_at' => now(),
                ])->save();

                $delivered ? $sent++ : $failed++;
                $remaining--;

                $contact->update(['last_messaged_at' => now()]);
            });

        $campaign->update([
            'status' => $sent === 0 && $failed > 0
                ? WhatsAppCampaign::STATUS_FAILED
                : WhatsAppCampaign::STATUS_SENT,
            'sent_count' => $campaign->recipients()->whereIn('status', [
                WhatsAppCampaignRecipient::STATUS_SENT,
                WhatsAppCampaignRecipient::STATUS_DELIVERED,
                WhatsAppCampaignRecipient::STATUS_READ,
            ])->count(),
            'failed_count' => $campaign->recipients()
                ->where('status', WhatsAppCampaignRecipient::STATUS_FAILED)
                ->count(),
            'sent_at' => now(),
        ]);

        return $campaign->refresh();
    }

    /**
     * Pick a variant using its weight as the relative chance.
     *
     * @param  Collection<int, WhatsAppCampaignVariant>  $variants
     */
    private function pickVariant(Collection $variants): ?WhatsAppCampaignVariant
    {
        if ($variants->isEmpty()) {
            return null;
        }

        $total = (int) $variants->sum(fn (WhatsAppCampaignVariant $variant): int => max(1, $variant->weight));

        $roll = random_int(1, max(1, $total));
        $running = 0;

        foreach ($variants as $variant) {
            $running += max(1, $variant->weight);

            if ($roll <= $running) {
                return $variant;
            }
        }

        return $variants->first();
    }

    /**
     * Replace links with tracked redirects so clicks can be counted.
     */
    private function trackLinks(Profile $profile, string $body, WhatsAppCampaign $campaign): string
    {
        return (string) preg_replace_callback(
            '~https?://[^\s]+~',
            function (array $matches) use ($profile, $campaign): string {
                $url = rtrim($matches[0], '.,;:!?)');

                if (str_contains($url, '/w/')) {
                    return $matches[0];
                }

                $link = WhatsAppTrackedLink::forUrl($profile, $url, $campaign->id);

                return route('whatsapp.track', $link->token);
            },
            $body,
        );
    }
}
