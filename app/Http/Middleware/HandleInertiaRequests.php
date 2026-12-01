<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\ImpersonationController;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiQuota;
use App\Support\AdSense;
use App\Support\Locales;
use App\Support\WorkspaceAlerts;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $adsEnabled = AdSense::enabled();

        return [
            ...parent::share($request),
            'name' => setting('site_name', config('app.name')),
            'settings' => [
                'support_email' => setting('support_email'),
                'footer_text' => setting('footer_text'),
                'payment_note' => setting('payment_note'),
                'legal_name' => setting('legal_name'),
                'legal_address' => setting('legal_address'),
                'legal_phone' => setting('legal_phone'),
                'commercial_registration' => setting('commercial_registration'),
                'ecommerce_license' => setting('ecommerce_license'),
            ],
            'auth' => [
                'user' => $request->user(),
            ],
            'subscribedTools' => fn (): array => $request->user()?->availableTools() ?? [],
            'alerts' => fn (): array => WorkspaceAlerts::for($request->user()),
            'adminSettingsGroups' => fn (): array => $request->user()?->is_admin
                ? collect(config('settings.groups', []))
                    ->map(fn (array $group, string $key): array => [
                        'key' => $key,
                        'label' => $group['label'],
                    ])
                    ->values()
                    ->all()
                : [],
            // Writing assistants only appear once an administrator has enabled
            // one and saved its key.
            'ai' => fn (): bool => app(AiAssistant::class)->enabled(),
            'aiUsage' => function () use ($request): ?array {
                $user = $request->user();

                if (! $user instanceof User || ! app(AiAssistant::class)->enabled()) {
                    return null;
                }

                return app(AiQuota::class)->snapshot($user);
            },
            'locales' => fn (): array => Locales::supported(),
            'announcement' => function () use ($request): ?array {
                if ($request->user() === null || ! setting('announcement_enabled')) {
                    return null;
                }

                $message = trim((string) setting('announcement_message', ''));

                if ($message === '') {
                    return null;
                }

                $tone = (string) setting('announcement_tone', 'info');

                return [
                    'message' => $message,
                    'tone' => in_array($tone, ['info', 'success', 'warning'], true) ? $tone : 'info',
                ];
            },
            'impersonation' => function () use ($request): ?array {
                $adminId = $request->session()->get(ImpersonationController::SESSION_KEY);

                if ($adminId === null) {
                    return null;
                }

                return [
                    'admin_name' => User::query()->whereKey($adminId)->value('name') ?? __('An administrator'),
                    'stop_url' => route('impersonation.stop'),
                ];
            },
            // The AdSense loader only renders with the document, so the client
            // compares this with what it loaded to decide on a fresh load.
            'ads' => [
                'enabled' => $adsEnabled,
                'viewer' => $adsEnabled && AdSense::viewerAllowed(),
                'pages' => AdSense::publicPages(),
            ],
            'locale' => app()->getLocale(),
            'locales' => Locales::supported(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
