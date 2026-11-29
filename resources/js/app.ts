import { createInertiaApp } from '@inertiajs/vue3';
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

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
