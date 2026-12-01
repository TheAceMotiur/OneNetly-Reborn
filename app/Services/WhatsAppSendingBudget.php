<?php

namespace App\Services;

use App\Models\Profile;

class WhatsAppSendingBudget
{
    /**
     * How many outbound messages the workspace can still send today.
     */
    public function remaining(Profile $profile): int
    {
        $limit = (int) ($profile->user?->whatsapp_daily_limit ?? 0);

        if ($limit <= 0) {
            return PHP_INT_MAX;
        }

        $sentToday = $profile->whatsappMessages()
            ->where('direction', 'outbound')
            ->whereIn('status', ['sent', 'delivered', 'read'])
            ->whereDate('created_at', now()->toDateString())
            ->count();

        return max(0, $limit - $sentToday);
    }

    /**
     * Whether one more message may be sent right now.
     */
    public function allows(Profile $profile): bool
    {
        return $this->remaining($profile) > 0;
    }

    /**
     * The configured daily limit, where zero means unlimited.
     */
    public function limit(Profile $profile): int
    {
        return (int) ($profile->user?->whatsapp_daily_limit ?? 0);
    }
}
