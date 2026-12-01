<?php

namespace App\Enums;

use App\Models\User;

/**
 * The messaging networks that share one customer inbox.
 *
 * WhatsApp talks to phone numbers, Instagram to Instagram-scoped IDs and the
 * Facebook Page to page-scoped IDs, so each channel stores the same shape of
 * conversation under its own handle.
 */
enum InboxChannel: string
{
    case Whatsapp = 'whatsapp';
    case Instagram = 'instagram';
    case Facebook = 'facebook';

    /**
     * The human label shown in the inbox.
     */
    public function label(): string
    {
        return match ($this) {
            self::Whatsapp => 'WhatsApp',
            self::Instagram => 'Instagram',
            self::Facebook => 'Messenger',
        };
    }

    /**
     * What the handle field means for this channel.
     */
    public function handleLabel(): string
    {
        return match ($this) {
            self::Whatsapp => 'Phone number',
            self::Instagram => 'Instagram ID',
            self::Facebook => 'Page-scoped ID',
        };
    }

    /**
     * Whether the workspace can currently send on this channel.
     */
    public function availableFor(?User $account): bool
    {
        if (! $account instanceof User || ! $account->hasToolAccess($this->value)) {
            return false;
        }

        return match ($this) {
            self::Whatsapp => (bool) setting('whatsapp_enabled', true)
                && $account->whatsapp_enabled
                && filled($account->whatsapp_phone_number_id)
                && filled($account->whatsapp_access_token),
            self::Instagram => (bool) setting('instagram_enabled', true)
                && $account->instagram_enabled
                && filled($account->instagram_account_id)
                && filled($account->instagram_access_token),
            self::Facebook => (bool) setting('facebook_enabled', true)
                && $account->facebook_enabled
                && filled($account->facebook_page_id)
                && filled($account->facebook_page_access_token),
        };
    }

    /**
     * Every channel value, for validation rules.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $channel): string => $channel->value, self::cases());
    }
}
