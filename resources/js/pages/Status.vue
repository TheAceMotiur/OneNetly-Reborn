<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, Clock } from '@lucide/vue';
import { computed } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Check = {
    key: string;
    label: string;
    status: string;
    detail: string;
};

const props = defineProps<{
    status: string;
    checked_at: string;
    checks: Check[];
    channels: Record<string, boolean>;
}>();

const page = usePage();
const siteName = computed(
    () => String((page.props as { name?: string }).name ?? 'OneNetly'),
);
const checkedAt = computed(() =>
    new Date(props.checked_at).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }),
);
const operational = computed(() => props.status === 'operational');

function statusLabel(status: string): string {
    if (status === 'down') {
        return 'Down';
    }

    return status === 'limited' ? 'Limited' : 'Operational';
}
</script>

<template>
    <Head title="Status" />

    <div class="min-h-screen bg-background text-foreground">
        <header class="border-b">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-5">
                <span class="text-sm font-semibold">{{ siteName }}</span>
                <span class="text-xs text-muted-foreground">Service status</span>
            </div>
        </header>

        <main class="mx-auto max-w-3xl space-y-6 px-4 py-10">
            <div class="space-y-2">
                <h1 class="text-2xl font-semibold">Status</h1>
                <p class="text-sm text-muted-foreground">
                    Live checks of the systems behind {{ siteName }}.
                </p>
            </div>

            <div
                class="flex items-center gap-3 rounded-lg border p-4"
                :class="
                    operational
                        ? 'border-emerald-500/30 bg-emerald-500/10'
                        : 'border-amber-500/30 bg-amber-500/10'
                "
            >
                <CheckCircle2
                    v-if="operational"
                    class="size-5 text-emerald-600 dark:text-emerald-400"
                />
                <AlertTriangle v-else class="size-5 text-amber-600" />
                <div>
                    <p class="text-sm font-medium">
                        {{ operational ? 'All systems operational' : 'Degraded performance' }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Checked {{ checkedAt }}
                    </p>
                </div>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Systems</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-for="check in props.checks"
                        :key="check.key"
                        class="flex items-start gap-3 rounded-lg border p-3"
                    >
                        <span
                            class="mt-1.5 size-2 shrink-0 rounded-full"
                            :class="
                                check.status === 'down'
                                    ? 'bg-destructive'
                                    : check.status === 'limited'
                                      ? 'bg-amber-500'
                                      : 'bg-emerald-500'
                            "
                        />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium">{{ check.label }}</p>
                            <p class="text-xs text-muted-foreground">{{ check.detail }}</p>
                        </div>
                        <span
                            class="shrink-0 text-xs font-medium"
                            :class="
                                check.status === 'down'
                                    ? 'text-destructive'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ statusLabel(check.status) }}
                        </span>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Channels</CardTitle>
                </CardHeader>
                <CardContent class="grid gap-2 sm:grid-cols-2">
                    <div
                        v-for="(enabled, channel) in props.channels"
                        :key="channel"
                        class="flex items-center justify-between rounded-lg border px-3 py-2 text-sm"
                    >
                        <span>{{ channel }}</span>
                        <span
                            class="text-xs font-medium"
                            :class="
                                enabled
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ enabled ? 'Available' : 'Disabled' }}
                        </span>
                    </div>
                </CardContent>
            </Card>

            <p class="flex items-center gap-2 text-xs text-muted-foreground">
                <Clock class="size-3.5" />
                This page refreshes on every visit.
            </p>
        </main>
    </div>
</template>
