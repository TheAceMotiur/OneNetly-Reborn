<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Row = {
    key: string;
    label: string;
    description: string;
    used: number;
    limit: number | null;
    remaining: number | null;
    percent: number;
    spend: string;
};

const props = defineProps<{
    period: string;
    plan: string | null;
    rows: Row[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Usage', href: '/settings/usage' }],
    },
});

function barClass(row: Row): string {
    if (row.limit === null) {
        return 'bg-emerald-500';
    }

    if (row.used >= row.limit) {
        return 'bg-destructive';
    }

    return row.percent >= 80 ? 'bg-amber-500' : 'bg-primary';
}
</script>

<template>
    <Head title="Usage" />

    <Heading
        variant="small"
        title="Usage"
        description="Provider usage for this billing month"
    />

    <div class="space-y-6">
        <Card>
            <CardHeader>
                <CardTitle class="text-base">{{ props.period }}</CardTitle>
                <p class="text-sm text-muted-foreground">
                    <template v-if="props.plan">
                        Your {{ props.plan }} plan allowance, counted from the first of
                        the month. Sending stops at the cap until the month resets or
                        you upgrade.
                    </template>
                    <template v-else>
                        Free plan: channels without a limit are unmetered.
                    </template>
                </p>
            </CardHeader>
            <CardContent class="space-y-5">
                <div v-for="row in props.rows" :key="row.key" class="space-y-2">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="text-sm font-medium">{{ row.label }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ row.used.toLocaleString() }}
                            <template v-if="row.limit !== null">
                                / {{ row.limit.toLocaleString() }}
                            </template>
                            <template v-else> used · unlimited </template>
                        </p>
                    </div>

                    <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full transition-all"
                            :class="barClass(row)"
                            :style="{
                                width:
                                    row.limit === null
                                        ? '0%'
                                        : `${Math.max(row.percent, row.used > 0 ? 3 : 0)}%`,
                            }"
                        />
                    </div>

                    <p class="text-xs text-muted-foreground">
                        {{ row.description }}
                        <template v-if="row.limit !== null">
                            · {{ row.remaining?.toLocaleString() }} left this month
                        </template>
                        <template v-if="Number(row.spend) > 0">
                            · estimated provider cost ${{ row.spend }}
                        </template>
                    </p>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Why there are caps</CardTitle>
            </CardHeader>
            <CardContent class="space-y-2 text-sm text-muted-foreground">
                <p>
                    WhatsApp, X and email delivery are billed to OneNetly by the
                    provider. Monthly caps keep that cost predictable instead of
                    passing surprise invoices on to customers.
                </p>
                <p>
                    When a cap is reached the channel stops sending and the reason is
                    shown in its dashboard. Your content is kept; sending resumes when
                    the month rolls over or you move to a larger plan.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
