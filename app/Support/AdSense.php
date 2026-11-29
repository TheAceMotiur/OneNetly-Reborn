<?php

namespace App\Support;

use App\Models\User;

class AdSense
{
    /**
     * Whether Auto ads are switched on and configured.
     */
    public static function enabled(): bool
    {
        return (bool) setting('adsense_enabled', false) && static::clientId() !== null;
    }

    /**
     * The publisher ID, normalised from whatever the admin pasted.
     */
    public static function clientId(): ?string
    {
        $value = (string) setting('adsense_client', '');

        return preg_match('/ca-pub-\d{16}/', $value, $matches) === 1 ? $matches[0] : null;
    }

    /**
     * Determine whether the AdSense loader belongs on this page.
     *
     * Subscribers never see ads, and pages owned by a subscriber stay ad free
     * for every visitor.
     *
     * @param  array<string, mixed>  $page  The Inertia page payload.
     */
    public static function shouldDisplay(array $page): bool
    {
        if (! static::enabled()) {
            return false;
        }

        $user = auth()->user();

        if ($user instanceof User && ($user->is_admin || $user->hasActiveSubscription())) {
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
