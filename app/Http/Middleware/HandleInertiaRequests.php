<?php

namespace App\Http\Middleware;

use App\Support\AdSense;
use App\Support\Locales;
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
