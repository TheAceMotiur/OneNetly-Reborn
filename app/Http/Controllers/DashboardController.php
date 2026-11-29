<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseStatus;
use App\Models\AutomationActivity;
use App\Models\Link;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Widget;
use App\Services\AnalyticsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the signed-in user's workspace overview.
     */
    public function __invoke(Request $request, AnalyticsService $analytics): Response
    {
        $user = $request->user();
        $profile = Profile::forUser($user)->load('links');

        /** @var Collection<int, int> $linkIds */
        $linkIds = $profile->links->pluck('id');

        $daily = $analytics->dailyClicks($linkIds, 7, 'D');
        $dailyViews = $analytics->dailyViews($profile->id, 7, 'D');
        $weekClicks = $analytics->clicksPerLink($linkIds, 7);
        $topReferrers = $analytics->topReferrers($linkIds, 30, 3);
        $viewsWeek = $analytics->totalFromDaily($dailyViews, 'views');
        $clicksWeek = $analytics->totalFromDaily($daily);

        /** @var Collection<string, int> $viewsByDate */
        $viewsByDate = collect($dailyViews)->pluck('views', 'date');

        $series = array_map(fn (array $day): array => [
            ...$day,
            'views' => (int) ($viewsByDate[$day['date']] ?? 0),
        ], $daily);

        $widgets = $user->widgets()->get();
        $resumes = $user->resumes()->get();
        $shortLinks = $user->shortLinks()->get();
        $restaurants = $user->accessibleRestaurants();
        $tools = $user->availableTools();

        $plan = $user->currentPlan();
        $planPurchase = $plan === null ? null : $user->purchases()
            ->where('status', PurchaseStatus::Completed)
            ->where('plan_id', $plan->id)
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->latest('id')
            ->first();

        $linkLimit = $user->linkLimit();

        $steps = [
            [
                'key' => 'publish',
                'label' => 'Publish your page',
                'description' => 'Go live so visitors can open your bio page.',
                'done' => $profile->is_published,
                'href' => route('bio.edit'),
            ],
            [
                'key' => 'bio',
                'label' => 'Write a short bio',
                'description' => 'A sentence or two tells visitors what to expect.',
                'done' => filled($profile->bio),
                'href' => route('bio.edit'),
            ],
            [
                'key' => 'avatar',
                'label' => 'Add a profile photo',
                'description' => 'Pages with a face convert noticeably better.',
                'done' => filled($profile->avatar_path),
                'href' => route('bio.edit'),
            ],
            [
                'key' => 'link',
                'label' => 'Add your first link',
                'description' => 'Send visitors straight to what you sell or share.',
                'done' => $profile->links->isNotEmpty(),
                'href' => route('links.index'),
            ],
            [
                'key' => 'short_link',
                'label' => 'Create a short link',
                'description' => 'Track clicks on any destination with your own short URL.',
                'done' => $shortLinks->isNotEmpty(),
                'href' => route('short-links.index'),
            ],
            [
                'key' => 'resume',
                'label' => 'Build a resume',
                'description' => 'Turn your details into an ATS-ready CV you can share.',
                'done' => $resumes->isNotEmpty(),
                'href' => route('resumes.index'),
            ],
            [
                'key' => 'widget',
                'label' => 'Add a widget',
                'description' => 'Drop a share bar, chat button or promo onto any site.',
                'done' => $widgets->isNotEmpty(),
                'href' => route('widgets.index'),
            ],
            [
                'key' => 'automation',
                'label' => 'Connect an automation',
                'description' => 'Answer customers automatically on chat and email.',
                'done' => $tools !== [],
                'href' => route('pricing.index'),
            ],
        ];

        return Inertia::render('Dashboard', [
            'profile' => [
                'username' => $profile->username,
                'display_name' => $profile->display_name ?: $user->name,
                'bio' => $profile->bio,
                'avatar_url' => $profile->avatar_url,
                'theme' => $profile->theme,
                'template' => $profile->template,
                'is_published' => $profile->is_published,
                'public_url' => route('bio.show', $profile->username),
            ],
            'stats' => [
                'total' => $profile->links->count(),
                'active' => $profile->links->filter->isLive()->count(),
                'clicks' => (int) $profile->links->sum('clicks'),
                'clicksWeek' => $clicksWeek,
                'views' => $profile->views()->count(),
                'viewsWeek' => $viewsWeek,
                'clickRate' => $viewsWeek > 0 ? (int) round($clicksWeek / $viewsWeek * 100) : 0,
            ],
            'daily' => $series,
            'topReferrers' => $topReferrers,
            'topLinks' => $profile->links
                ->sortByDesc('clicks')
                ->take(5)
                ->map(fn (Link $link): array => [
                    'id' => $link->id,
                    'title' => $link->title,
                    'clicks' => $link->clicks,
                    'clicks_week' => (int) ($weekClicks[$link->id] ?? 0),
                    'is_active' => $link->is_active,
                ])
                ->values()
                ->all(),
            'qrUrl' => route('bio.qr'),
            'plan' => [
                'name' => $plan?->name ?? 'Free',
                'type_label' => $plan?->typeDisplayName() ?? 'Starter',
                'is_paid' => $plan !== null && ! $plan->isFree(),
                'expires_at' => $planPurchase?->expires_at?->toIso8601String(),
                'expires_in_days' => $planPurchase?->expires_at === null
                    ? null
                    : (int) now()->startOfDay()->diffInDays($planPurchase->expires_at->copy()->startOfDay(), false),
                'reminder_days' => (int) setting('plan_reminder_days', 3),
                'links_used' => $profile->links->count(),
                'link_limit' => $linkLimit,
                'at_link_limit' => $linkLimit !== null && $linkLimit > 0 && $profile->links->count() >= $linkLimit,
                'tools' => array_map(
                    fn (string $key): array => [
                        'key' => $key,
                        'label' => Plan::TOOLS[$key] ?? ucfirst($key),
                    ],
                    $tools,
                ),
            ],
            'workspace' => [
                'links' => $profile->links->count(),
                'links_live' => $profile->links->filter->isLive()->count(),
                'short_links' => $shortLinks->count(),
                'short_links_live' => $shortLinks->filter->isLive()->count(),
                'short_link_clicks' => (int) $shortLinks->sum('clicks'),
                'widgets' => $widgets->count(),
                'widgets_paused' => $widgets
                    ->filter(fn (Widget $widget): bool => (bool) ($widget->configuration()['behaviour_paused'] ?? false))
                    ->count(),
                'resumes' => $resumes->count(),
                'resumes_public' => $resumes->where('is_public', true)->count(),
                'restaurants' => $restaurants->count(),
            ],
            'checklist' => [
                'score' => (int) round(count(array_filter(array_column($steps, 'done'))) / count($steps) * 100),
                'steps' => $steps,
            ],
            'activity' => $profile->automationActivities()
                ->limit(6)
                ->get()
                ->map(fn (AutomationActivity $run): array => [
                    'id' => $run->id,
                    'tool' => $run->tool,
                    'tool_label' => Plan::TOOLS[$run->tool] ?? ucfirst($run->tool),
                    'label' => $run->label(),
                    'status' => $run->status,
                    'contact' => $run->contact_name ?: $run->contact,
                    'trigger' => $run->trigger,
                    'created_human' => $run->created_at?->diffForHumans(),
                ])
                ->all(),
        ]);
    }
}
