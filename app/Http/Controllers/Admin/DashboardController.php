<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Ai\AiQuota;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard.
     */
    public function __invoke(): Response
    {
        $revenue = Purchase::query()
            ->where('status', PurchaseStatus::Completed)
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('currency, SUM(amount) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency')
            ->map(fn ($total, string $currency): array => [
                'currency' => $currency,
                'total' => round((float) $total, 2),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/Dashboard', [
            'ai' => $this->aiOverview(),
            'stats' => [
                'totalUsers' => User::count(),
                'verifiedUsers' => User::whereNotNull('email_verified_at')->count(),
                'adminUsers' => User::where('is_admin', true)->count(),
                'newUsersThisWeek' => User::where('created_at', '>=', now()->subWeek())->count(),
                'totalProfiles' => Profile::count(),
                'publishedProfiles' => Profile::where('is_published', true)->count(),
                'totalLinks' => Link::count(),
                'clicksThisWeek' => LinkClick::where('clicked_at', '>=', now()->subDays(6)->startOfDay())->count(),
                'activeSubscribers' => Purchase::query()
                    ->where('status', PurchaseStatus::Completed)
                    ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->whereHas('plan', fn ($plan) => $plan->whereNotIn('plan_type', ['free', 'tool', 'bundle']))
                    ->distinct()
                    ->count('user_id'),
                'newSubscriptionsThisWeek' => Purchase::query()
                    ->where('status', PurchaseStatus::Completed)
                    ->where('created_at', '>=', now()->subWeek())
                    ->count(),
                'expiringSubscriptions' => Purchase::query()
                    ->where('status', PurchaseStatus::Completed)
                    ->whereBetween('expires_at', [now(), now()->addDays(7)])
                    ->count(),
            ],
            'revenue' => $revenue,
            'attention' => [
                'pendingPurchases' => Purchase::where('status', PurchaseStatus::Pending)->count(),
                'unverifiedUsers' => User::whereNull('email_verified_at')->count(),
                'unpublishedPages' => Profile::where('is_published', false)->count(),
            ],
            'recentPurchases' => Purchase::query()
                ->with(['user:id,name,email', 'plan:id,name'])
                ->latest('id')
                ->take(5)
                ->get()
                ->map(fn (Purchase $purchase): array => [
                    'id' => $purchase->id,
                    'customer' => $purchase->user?->name ?? __('Deleted account'),
                    'email' => $purchase->user?->email,
                    'plan' => $purchase->plan?->name ?? __('Removed plan'),
                    'amount' => $purchase->displayAmount(),
                    'status' => $purchase->statusDisplay(),
                    'status_class' => $purchase->statusClass(),
                    'created_at' => $purchase->created_at?->toDayDateTimeString(),
                ])
                ->all(),
            'recentUsers' => User::query()
                ->select(['id', 'name', 'email', 'is_admin', 'email_verified_at', 'created_at'])
                ->latest()
                ->take(5)
                ->get(),
            'topProfiles' => Profile::query()
                ->select(['id', 'user_id', 'username', 'display_name', 'is_published'])
                ->with('user:id,name')
                ->withCount('links')
                ->withSum('links', 'clicks')
                ->orderByDesc('links_sum_clicks')
                ->take(5)
                ->get(),
        ]);
    }

    /**
     * How the writing assistants are used and what they cost this month.
     *
     * @return array<string, mixed>
     */
    private function aiOverview(): array
    {
        $since = now()->subDays(30);

        $totals = AiUsage::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('COUNT(*) as requests')
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failures")
            ->selectRaw('COALESCE(SUM(cost_usd), 0) as cost')
            ->selectRaw('COALESCE(SUM(input_tokens + output_tokens), 0) as tokens')
            ->first();

        $quota = app(AiQuota::class);

        return [
            'requests' => (int) ($totals->requests ?? 0),
            'failures' => (int) ($totals->failures ?? 0),
            'cost' => round((float) ($totals->cost ?? 0), 4),
            'tokens' => (int) ($totals->tokens ?? 0),
            'month_spend' => round($quota->monthSpend(), 4),
            'budget' => $quota->budget(),
            'budget_exceeded' => $quota->budgetExceeded(),
            'by_feature' => AiUsage::query()
                ->where('created_at', '>=', $since)
                ->selectRaw('feature, COUNT(*) as requests')
                ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failures")
                ->groupBy('feature')
                ->orderByDesc('requests')
                ->get()
                ->map(fn (AiUsage $row): array => [
                    'feature' => (string) $row->feature,
                    'requests' => (int) $row->requests,
                    'failures' => (int) $row->failures,
                ])
                ->all(),
            'by_provider' => AiUsage::query()
                ->where('created_at', '>=', $since)
                ->selectRaw('provider, COUNT(*) as requests')
                ->selectRaw('COALESCE(SUM(cost_usd), 0) as cost')
                ->groupBy('provider')
                ->orderByDesc('requests')
                ->get()
                ->map(fn (AiUsage $row): array => [
                    'provider' => (string) $row->provider,
                    'requests' => (int) $row->requests,
                    'cost' => round((float) $row->cost, 4),
                ])
                ->all(),
            'top_users' => AiUsage::query()
                ->where('created_at', '>=', $since)
                ->selectRaw('user_id, COUNT(*) as requests')
                ->groupBy('user_id')
                ->orderByDesc('requests')
                ->limit(5)
                ->with('user:id,name,email')
                ->get()
                ->map(fn (AiUsage $row): array => [
                    'name' => $row->user?->name ?? __('Deleted account'),
                    'email' => $row->user?->email,
                    'requests' => (int) $row->requests,
                ])
                ->all(),
        ];
    }
}
