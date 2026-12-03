<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Summary = {
    runs: number;
    ok: number;
    failed: number;
    cached: number;
    accepted: number;
    tokens: number;
    cost: number;
    avg_latency: number;
    p95_latency: number;
    success_rate: number;
};

type FeatureRow = {
    feature: string;
    label: string;
    runs: number;
    failed: number;
    tokens: number;
    cost: number;
    avg_latency: number;
};

type ModelRow = {
    model: string;
    runs: number;
    failed: number;
    tokens: number;
    cost: number;
    avg_latency: number;
};

type DayRow = {
    date: string;
    label: string;
    runs: number;
    failed: number;
    cost: number;
};

type Run = {
    id: number;
    feature: string;
    model: string;
    status: string;
    tokens: number;
    cost: number;
    latency: number;
    cached: boolean;
    accepted: boolean;
    error: string | null;
    at: string | null;
};

const props = defineProps<{
    windowDays: number;
    summary: Summary;
    features: FeatureRow[];
    models: ModelRow[];
    daily: DayRow[];
    runs: Run[];
    quota: {
        used: number;
        limit: number;
        remaining: number | null;
        budget: number;
        month_spend: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Workspace', href: '/dashboard' },
            { title: 'AI usage', href: '/ai/usage' },
        ],
    },
});

const cards = computed(() => [
    {
        label: 'Requests',
        value: String(props.summary.runs),
        hint: `${props.summary.success_rate}% answered · ${props.summary.failed} failed`,
    },
    {
        label: 'Cost',
        value: `$${props.summary.cost.toFixed(4)}`,
        hint: `${props.summary.tokens.toLocaleString()} tokens`,
    },
    {
        label: 'Average latency',
        value: `${props.summary.avg_latency} ms`,
        hint: `p95 ${props.summary.p95_latency} ms`,
    },
    {
        label: 'Drafts kept',
        value: String(props.summary.accepted),
        hint: `${props.summary.cached} reused from cache`,
    },
    {
        label: 'Today',
        value: String(props.quota.used),
        hint:
            props.quota.limit === 0
                ? 'Unlimited on this plan'
                : `${props.quota.remaining ?? 0} of ${props.quota.limit} left`,
    },
    {
        label: 'This month',
        value: `$${props.quota.month_spend.toFixed(4)}`,
        hint:
            props.quota.budget > 0
                ? `Budget $${props.quota.budget.toFixed(2)}`
                : 'No budget cap set',
    },
]);

const dailyMax = computed(() =>
    Math.max(1, ...props.daily.map((day) => day.runs)),
);

function money(value: number): string {
    return `$${value.toFixed(4)}`;
}
</script>

<template>
    <Head title="AI usage" />

    <div class="space-y-6 p-4 md:p-6">
        <Heading
            title="AI usage"
            description="Every assistant run in the last 30 days, with what it cost, how long it took and what failed."
        />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Card v-for="card in cards" :key="card.label">
                <CardHeader>
                    <CardTitle class="text-sm font-medium">
                        {{ card.label }}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ card.value }}</p>
                    <p class="text-xs text-muted-foreground">{{ card.hint }}</p>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Requests per day</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="flex h-40 items-end gap-1">
                    <div
                        v-for="day in props.daily"
                        :key="day.date"
                        class="group flex h-full flex-1 flex-col items-center justify-end"
                        :title="`${day.runs} runs, ${day.failed} failed, ${money(day.cost)} on ${day.date}`"
                    >
                        <div
                            class="w-full rounded-t bg-indigo-500 transition-all group-hover:bg-indigo-600"
                            :style="{
                                height: `${(day.runs / dailyMax) * 100}%`,
                                minHeight: day.runs ? '4px' : '2px',
                                opacity: day.runs ? 1 : 0.15,
                            }"
                        />
                    </div>
                </div>
                <div
                    class="mt-2 flex justify-between text-xs text-muted-foreground"
                >
                    <span>{{ props.daily[0]?.label }}</span>
                    <span>{{ props.daily[props.daily.length - 1]?.label }}</span>
                </div>
            </CardContent>
        </Card>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">By feature</CardTitle>
                </CardHeader>
                <CardContent>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-muted-foreground">
                                <th class="pb-2 font-medium">Feature</th>
                                <th class="pb-2 text-right font-medium">Runs</th>
                                <th class="pb-2 text-right font-medium">
                                    Tokens
                                </th>
                                <th class="pb-2 text-right font-medium">
                                    Latency
                                </th>
                                <th class="pb-2 text-right font-medium">Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in props.features"
                                :key="row.feature"
                                class="border-t"
                            >
                                <td class="py-2">
                                    {{ row.label }}
                                    <span
                                        v-if="row.failed"
                                        class="text-xs text-destructive"
                                    >
                                        · {{ row.failed }} failed
                                    </span>
                                </td>
                                <td class="py-2 text-right">{{ row.runs }}</td>
                                <td class="py-2 text-right">
                                    {{ row.tokens.toLocaleString() }}
                                </td>
                                <td class="py-2 text-right">
                                    {{ row.avg_latency }} ms
                                </td>
                                <td class="py-2 text-right">
                                    {{ money(row.cost) }}
                                </td>
                            </tr>
                            <tr v-if="props.features.length === 0">
                                <td
                                    colspan="5"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    No assistant runs in this period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">By model</CardTitle>
                </CardHeader>
                <CardContent>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-muted-foreground">
                                <th class="pb-2 font-medium">Model</th>
                                <th class="pb-2 text-right font-medium">Runs</th>
                                <th class="pb-2 text-right font-medium">
                                    Latency
                                </th>
                                <th class="pb-2 text-right font-medium">Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in props.models"
                                :key="row.model"
                                class="border-t"
                            >
                                <td class="py-2">{{ row.model }}</td>
                                <td class="py-2 text-right">{{ row.runs }}</td>
                                <td class="py-2 text-right">
                                    {{ row.avg_latency }} ms
                                </td>
                                <td class="py-2 text-right">
                                    {{ money(row.cost) }}
                                </td>
                            </tr>
                            <tr v-if="props.models.length === 0">
                                <td
                                    colspan="4"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    No model calls in this period.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle class="text-base">Recent runs</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-muted-foreground">
                                <th class="pb-2 font-medium">When</th>
                                <th class="pb-2 font-medium">Feature</th>
                                <th class="pb-2 font-medium">Model</th>
                                <th class="pb-2 text-right font-medium">
                                    Tokens
                                </th>
                                <th class="pb-2 text-right font-medium">
                                    Latency
                                </th>
                                <th class="pb-2 text-right font-medium">Cost</th>
                                <th class="pb-2 text-right font-medium">
                                    Result
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="run in props.runs"
                                :key="run.id"
                                class="border-t align-top"
                            >
                                <td class="py-2 whitespace-nowrap">
                                    {{ run.at }}
                                </td>
                                <td class="py-2">{{ run.feature }}</td>
                                <td class="py-2">{{ run.model }}</td>
                                <td class="py-2 text-right">
                                    {{ run.tokens.toLocaleString() }}
                                </td>
                                <td class="py-2 text-right">
                                    {{ run.latency }} ms
                                </td>
                                <td class="py-2 text-right">
                                    {{ money(run.cost) }}
                                </td>
                                <td class="py-2 text-right">
                                    <Badge
                                        v-if="run.status !== 'ok'"
                                        variant="destructive"
                                        :title="run.error ?? 'Provider error'"
                                    >
                                        Failed
                                    </Badge>
                                    <Badge
                                        v-else-if="run.accepted"
                                        variant="secondary"
                                    >
                                        Kept
                                    </Badge>
                                    <Badge v-else-if="run.cached" variant="outline">
                                        Cached
                                    </Badge>
                                    <Badge v-else variant="outline">Answered</Badge>
                                </td>
                            </tr>
                            <tr v-if="props.runs.length === 0">
                                <td
                                    colspan="7"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    No runs recorded yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
