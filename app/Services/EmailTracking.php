<?php

namespace App\Services;

use App\Models\EmailCampaign;
use App\Models\EmailCampaignEvent;
use App\Models\Subscriber;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class EmailTracking
{
    /**
     * How long a tracking link stays valid.
     */
    private const LINK_LIFETIME_DAYS = 90;

    /**
     * A signed URL that records an open for one subscriber.
     */
    public function openUrl(EmailCampaign $campaign, Subscriber $subscriber, string $variant): string
    {
        return URL::temporarySignedRoute('email.track.open', now()->addDays(self::LINK_LIFETIME_DAYS), [
            'campaign' => $campaign->id,
            'subscriber' => $subscriber->id,
            'v' => $variant,
        ]);
    }

    /**
     * A signed URL that records a click and then forwards the visitor.
     */
    public function clickUrl(EmailCampaign $campaign, Subscriber $subscriber, string $url, string $variant): string
    {
        return URL::temporarySignedRoute('email.track.click', now()->addDays(self::LINK_LIFETIME_DAYS), [
            'campaign' => $campaign->id,
            'subscriber' => $subscriber->id,
            'v' => $variant,
            'u' => $this->encodeUrl($url),
        ]);
    }

    /**
     * Render the plain-text body as safe HTML, replacing every link with a
     * tracked one.
     */
    public function bodyHtml(EmailCampaign $campaign, Subscriber $subscriber, string $body, string $variant): string
    {
        $html = preg_replace_callback(
            '~https?://[^\s<]+~i',
            function (array $matches) use ($campaign, $subscriber, $variant): string {
                $url = html_entity_decode($matches[0], ENT_QUOTES | ENT_HTML5);
                $suffix = '';

                while ($url !== '' && in_array(mb_substr($url, -1), ['.', ',', ';', ':', '!', '?', ')', ']'], true)) {
                    $suffix = mb_substr($url, -1).$suffix;
                    $url = mb_substr($url, 0, -1);
                }

                if (! filter_var($url, FILTER_VALIDATE_URL)) {
                    return $matches[0];
                }

                return '<a href="'.e($this->clickUrl($campaign, $subscriber, $url, $variant)).'" style="color: #4f46e5; text-decoration: underline;">'
                    .e($url)
                    .'</a>'.e($suffix);
            },
            e($body),
        );

        return nl2br((string) $html);
    }

    /**
     * Record an open, counting the subscriber only once.
     */
    public function recordOpen(EmailCampaign $campaign, Subscriber $subscriber, ?string $variant = null): void
    {
        $event = $campaign->events()->firstOrCreate(
            [
                'subscriber_id' => $subscriber->id,
                'type' => EmailCampaignEvent::TYPE_OPEN,
            ],
            [
                'variant' => $this->normaliseVariant($variant),
                'created_at' => now(),
            ],
        );

        if (! $event->wasRecentlyCreated) {
            return;
        }

        $campaign->increment('opens');
        $campaign->increment('unique_opens');
    }

    /**
     * Record a click on one URL. Repeat clicks on the same URL only count once.
     */
    public function recordClick(EmailCampaign $campaign, Subscriber $subscriber, string $url, ?string $variant = null): void
    {
        $url = Str::limit($url, 2000, '');

        $alreadyClicked = $campaign->events()
            ->where('type', EmailCampaignEvent::TYPE_CLICK)
            ->where('subscriber_id', $subscriber->id)
            ->exists();

        $event = $campaign->events()->firstOrCreate(
            [
                'subscriber_id' => $subscriber->id,
                'type' => EmailCampaignEvent::TYPE_CLICK,
                'url' => $url,
            ],
            [
                'variant' => $this->normaliseVariant($variant),
                'created_at' => now(),
            ],
        );

        if (! $event->wasRecentlyCreated) {
            return;
        }

        $campaign->increment('clicks');

        if (! $alreadyClicked) {
            $campaign->increment('unique_clicks');
        }
    }

    /**
     * Decode the url-safe link destination from a tracking URL.
     */
    public function decodeUrl(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $padded = strtr((string) $value, '-_', '+/');
        $padded .= str_repeat('=', (4 - strlen($padded) % 4) % 4);

        $decoded = base64_decode($padded, true);

        if ($decoded === false || ! filter_var($decoded, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($decoded, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $decoded : null;
    }

    /**
     * Encode a destination for the query string.
     */
    private function encodeUrl(string $url): string
    {
        return rtrim(strtr(base64_encode($url), '+/', '-_'), '=');
    }

    /**
     * Keep the variant to the two values we support.
     */
    private function normaliseVariant(?string $variant): string
    {
        return $variant === 'b' ? 'b' : 'a';
    }
}
