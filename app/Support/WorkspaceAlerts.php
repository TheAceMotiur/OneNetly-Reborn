<?php

namespace App\Support;

use App\Enums\PurchaseStatus;
use App\Models\AutomationActivity;
use App\Models\ContactMessage;
use App\Models\Purchase;
use App\Models\User;
use App\Models\Widget;
use Illuminate\Support\Facades\Cache;

/**
 * Small, cached counters that tell a signed-in user where attention is needed.
 *
 * They feed the sidebar badges, the workspace banner and the admin dashboard's
 * attention row, so every request shares one short-lived cache entry instead of
 * running the same aggregate queries on each page load.
 */
class WorkspaceAlerts
{
    /**
     * How long a computed count stays fresh, in seconds.
     */
    private const TTL = 300;

    /**
     * The counts for the given account.
     *
     * @return array<string, int>
     */
    public static function for(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $key = sprintf('workspace-alerts.%d.%d', $user->id, $user->updated_at?->getTimestamp() ?? 0);

        return Cache::remember($key, self::TTL, fn (): array => self::build($user));
    }

    /**
     * Run the counter queries for one account.
     *
     * @return array<string, int>
     */
    private static function build(User $user): array
    {
        $profileIds = $user->profiles()
            ->pluck('id')
            ->merge($user->sharedRestaurants()->pluck('profiles.id'))
            ->unique()
            ->values();

        $pausedWidgets = $user->widgets()
            ->get()
            ->filter(fn (Widget $widget): bool => (bool) ($widget->configuration()['behaviour_paused'] ?? false))
            ->count();

        $alerts = [
            'inbox' => ContactMessage::query()
                ->whereIn('profile_id', $profileIds)
                ->whereNull('read_at')
                ->count(),
            'widgets_paused' => $pausedWidgets,
            'automations_failed' => AutomationActivity::query()
                ->whereIn('profile_id', $profileIds)
                ->where('status', AutomationActivity::STATUS_FAILED)
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
        ];

        if ($user->is_admin) {
            $alerts['pending_purchases'] = Purchase::query()
                ->where('status', PurchaseStatus::Pending)
                ->count();
            $alerts['unverified_users'] = User::query()
                ->whereNull('email_verified_at')
                ->count();
            $alerts['expiring_plans'] = Purchase::query()
                ->where('status', PurchaseStatus::Completed)
                ->whereBetween('expires_at', [now(), now()->addDays(7)])
                ->count();
        }

        return $alerts;
    }
}
