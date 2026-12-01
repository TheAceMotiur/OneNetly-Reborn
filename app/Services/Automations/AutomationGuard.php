<?php

namespace App\Services\Automations;

use App\Models\AutomationPause;
use App\Models\ContactOptOut;
use App\Models\Profile;

/**
 * The one place that decides whether an automation is allowed to reply.
 *
 * Opt-outs win over everything, then a conversation a human took over, then
 * the channel-wide pause switch.
 */
class AutomationGuard
{
    public const OPTED_OUT = 'opted_out';

    public const HUMAN_TAKEOVER = 'human_takeover';

    public const CHANNEL_PAUSED = 'channel_paused';

    /**
     * The reason no reply may be sent, or null when the automation can run.
     */
    public function reason(Profile $profile, string $platform, string $contact): ?string
    {
        if (ContactOptOut::blocks($profile, $platform, $contact)) {
            return self::OPTED_OUT;
        }

        if (AutomationPause::blocks($profile, $platform, $contact)) {
            return self::HUMAN_TAKEOVER;
        }

        if ($profile->automationsPaused($platform)) {
            return self::CHANNEL_PAUSED;
        }

        return null;
    }

    /**
     * Determine whether an automation may reply to this contact right now.
     */
    public function blocked(Profile $profile, string $platform, string $contact): bool
    {
        return $this->reason($profile, $platform, $contact) !== null;
    }

    /**
     * A short sentence explaining why the automation stayed quiet.
     */
    public function explanation(?string $reason): string
    {
        return match ($reason) {
            self::OPTED_OUT => __('The contact opted out of automated messages.'),
            self::HUMAN_TAKEOVER => __('A person replied to this conversation, so automations are paused.'),
            self::CHANNEL_PAUSED => __('Automations are paused for this channel.'),
            default => __('Automations are paused.'),
        };
    }
}
