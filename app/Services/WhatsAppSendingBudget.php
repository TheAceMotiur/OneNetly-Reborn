<?php

namespace App\Services;

use App\Models\Profile;

class WhatsAppSendingBudget
{
    /**
     * How many outbound messages the workspace can still send today.
     *
     * The daily limit on the account and the monthly plan allowance both
     * apply, so a plan cap can stop a campaign before the day is over.
     */
    public function remaining(Profile $profile): int
    {
        $account = $profile->user;
        $limit = (int) $account->whatsapp_daily_limit;

        $sentToday = $profile->whatsappMessages()
            ->where('direction', 'outbound')
            ->whereIn('status', ['sent', 'delivered', 'read'])
            ->whereDate('created_at', now()->toDateString())
            ->count();

        $dailyRemaining = $limit <= 0 ? PHP_INT_MAX : max(0, $limit - $sentToday);
        $monthlyRemaining = app(UsageMeter::class)->remaining($account, 'whatsapp_message') ?? PHP_INT_MAX;

        return min($dailyRemaining, $monthlyRemaining);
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
        return (int) $profile->user->whatsapp_daily_limit;
    }
}
