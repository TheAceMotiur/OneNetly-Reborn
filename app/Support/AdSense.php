<?php

namespace App\Support;

use App\Models\User;

class AdSense
{
    /**
     * The page components that may carry Auto ads.
     *
     * The workspace, admin and auth screens are left out: Google places its own
     * formats, so ads inside the dashboard would cover live orders and menus,
     * and signed-in tooling counts as low value inventory.
     *
     * @var list<string>
     */
    public const PUBLIC_PAGES = [
        'Welcome',
        'pricing/Index',
        'leaderboard/Index',
        'bio/Show',
        'restaurant/Show',
        'docs/Index',
        'developers/Index',
        'terms/Index',
        'privacy/Index',
        'refunds/Index',
    ];

    /**
     * The publisher authorised in ads.txt until an admin saves one.
     */
    public const FALLBACK_PUBLISHER = 'ca-pub-9354746037074515';

    /**
     * Whether Auto ads are switched on and configured.
     */
    public static function enabled(): bool
    {
        return (bool) setting('adsense_enabled', false) && static::clientId() !== null;
    }

    /**
     * Extract the publisher ID from whatever the admin pasted.
     */
    public static function clientIdFrom(string $value): ?string
    {
        return preg_match('/ca-pub-\d{16}/', $value, $matches) === 1 ? $matches[0] : null;
    }

    /**
     * The publisher ID saved in the settings.
     */
    public static function clientId(): ?string
    {
        return static::clientIdFrom((string) setting('adsense_client', ''));
    }

    /**
     * The publisher ID written to ads.txt.
     */
    public static function publisherId(): string
    {
        return static::clientId() ?? self::FALLBACK_PUBLISHER;
    }

    /**
     * The contents of the ads.txt file that authorises Google to sell this inventory.
     */
    public static function adsTxt(): string
    {
        $publisher = str_replace('ca-', '', static::publisherId());

        return "google.com, {$publisher}, DIRECT, f08c47fec0942fa0\n";
    }

    /**
     * The pages that are allowed to show ads at all.
     *
     * @return list<string>
     */
    public static function publicPages(): array
    {
        return self::PUBLIC_PAGES;
    }

    /**
     * Determine whether this visitor may see ads.
     *
     * Subscribers never see ads, and admins keep their own screens clean.
     */
    public static function viewerAllowed(): bool
    {
        $user = auth()->user();

        return ! ($user instanceof User && ($user->is_admin || $user->hasActiveSubscription()));
    }

    /**
     * Determine whether the AdSense loader belongs on this page.
     *
     * Subscribers never see ads, pages outside the public allowlist stay ad
     * free, and pages owned by a subscriber stay ad free for every visitor.
     *
     * @param  array<string, mixed>  $page  The Inertia page payload.
     */
    public static function shouldDisplay(array $page): bool
    {
        if (! static::enabled() || ! static::viewerAllowed()) {
            return false;
        }

        if (! in_array($page['component'] ?? null, self::PUBLIC_PAGES, true)) {
            return false;
        }

        $ownerShowsAds = data_get(
            $page,
            'props.profile.show_ads',
            data_get($page, 'props.restaurant.show_ads', true),
        );

        return $ownerShowsAds !== false;
    }
}
