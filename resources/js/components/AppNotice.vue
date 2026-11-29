<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, Info, ShieldAlert, X } from '@lucide/vue';
import { computed, ref } from 'vue';

type Announcement = {
    message: string;
    tone: 'info' | 'success' | 'warning';
};

type Impersonation = {
    admin_name: string;
    stop_url: string;
};

const page = usePage();

const announcement = computed<Announcement | null>(
    () => (page.props.announcement as Announcement | null) ?? null,
);
const impersonation = computed<Impersonation | null>(
    () => (page.props.impersonation as Impersonation | null) ?? null,
);

const DISMISS_KEY = 'onenetly:notice-dismissed';

const dismissedFor = ref<string | null>(
    typeof window === 'undefined'
        ? null
        : window.localStorage.getItem(DISMISS_KEY),
);

const visible = computed(
    () =>
        announcement.value !== null &&
        dismissedFor.value !== announcement.value.message,
);

const toneClass = computed(() => {
    switch (announcement.value?.tone) {
        case 'success':
            return 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
        case 'warning':
            return 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300';
        default:
            return 'border-sky-500/40 bg-sky-500/10 text-sky-700 dark:text-sky-300';
    }
});

const toneIcon = computed(() => {
    switch (announcement.value?.tone) {
        case 'success':
            return CheckCircle2;
        case 'warning':
            return AlertTriangle;
        default:
            return Info;
    }
});

function dismiss(): void {
    if (!announcement.value) {
        return;
    }

    dismissedFor.value = announcement.value.message;
    window.localStorage.setItem(DISMISS_KEY, announcement.value.message);
}
</script>

<template>
    <div
        v-if="impersonation"
        class="mx-4 mt-4 flex flex-wrap items-center gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-sm text-amber-700 dark:text-amber-300"
    >
        <ShieldAlert class="size-4 shrink-0" />
        <span class="flex-1">
            Viewing this workspace as
            <strong>{{ page.props.auth.user?.name }}</strong
            >.
        </span>
        <Link
            :href="impersonation.stop_url"
            method="post"
            as="button"
            class="font-semibold underline underline-offset-4"
        >
            Return to admin
        </Link>
    </div>

    <div
        v-if="visible && announcement"
        :class="toneClass"
        class="mx-4 mt-4 flex items-start gap-2 rounded-lg border px-3 py-2 text-sm"
    >
        <component :is="toneIcon" class="mt-0.5 size-4 shrink-0" />
        <p class="flex-1">{{ announcement.message }}</p>
        <button
            type="button"
            class="rounded p-0.5 opacity-70 transition hover:opacity-100"
            aria-label="Dismiss notice"
            @click="dismiss"
        >
            <X class="size-4" />
        </button>
    </div>
</template>
