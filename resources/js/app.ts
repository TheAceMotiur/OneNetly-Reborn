import { createInertiaApp, router } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AdminLayout from '@/layouts/AdminLayout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

void createInertiaApp({
    title: (title, page) => {
        const siteName = String(page.props.name || 'OneNetly');

        return title ? `${title} - ${siteName}` : siteName;
    },
    layout: (name, page) => {
        const isSignedIn = Boolean(
            (page.props as { auth?: { user?: unknown } }).auth?.user,
        );

        switch (true) {
            case name === 'Welcome':
            case name === 'bio/Show':
            case name === 'restaurant/Show':
            case name === 'restaurant/Track':
            case name === 'docs/Index':
            case name === 'developers/Index':
            case name === 'resumes/Print':
            case name === 'short-links/Password':
            case name === 'error/Index':
            case name === 'Status':
            case name === 'pay/Index':
                return null;
            // Public marketing pages keep their own header and footer; the
            // workspace sidebar only appears once signed in.
            case name === 'pricing/Index':
            case name === 'leaderboard/Index':
            case name === 'terms/Index':
            case name === 'privacy/Index':
            case name === 'refunds/Index':
                return isSignedIn ? AppLayout : null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            case name.startsWith('admin/'):
                return AdminLayout;
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});

type AdAwareProps = {
    ads?: {
        enabled?: boolean;
        viewer?: boolean;
        pages?: string[];
    };
    profile?: { show_ads?: boolean };
    restaurant?: { show_ads?: boolean };
};

const ADS_RELOAD_KEY = 'onenetly:ads-reload';

/** Mirror of App\Support\AdSense::shouldDisplay() for the loaded page. */
function showsAds(page: { component: string; props: AdAwareProps }): boolean {
    const ads = page.props.ads;

    if (!ads?.enabled || !ads.viewer) {
        return false;
    }

    if (!(ads.pages ?? []).includes(page.component)) {
        return false;
    }

    return (
        (page.props.profile?.show_ads ??
            page.props.restaurant?.show_ads ??
            true) !== false
    );
}

/**
 * Auto ads load with the document only, so a subscriber who signs in or a
 * page that may not show ads needs a fresh document to drop the script and
 * anything Google already placed.
 */
function reloadIfAdsChanged(page: {
    component: string;
    props: AdAwareProps;
}): void {
    const loaded = document.querySelector('script[data-onenetly-ads]') !== null;

    if (loaded === showsAds(page)) {
        return;
    }

    const current = `${window.location.pathname}${window.location.search}`;
    const [lastUrl, lastAt] = (sessionStorage.getItem(ADS_RELOAD_KEY) ?? '').split(
        '|',
    );

    // Never reload the same location twice in a row, which would loop.
    if (lastUrl === current && Date.now() - Number(lastAt) < 5000) {
        return;
    }

    sessionStorage.setItem(ADS_RELOAD_KEY, `${current}|${Date.now()}`);
    window.location.reload();
}

router.on('navigate', (event) => {
    reloadIfAdsChanged(
        event.detail.page as unknown as {
            component: string;
            props: AdAwareProps;
        },
    );
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
