<script setup lang="ts">
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Item = {
    id: number;
    label: string;
    status: string;
    trigger: string;
    contact: string | null;
    rule: string | null;
    detail: string | null;
    created_human: string | null;
};

const props = defineProps<{ items: Item[] }>();

const filters = [
    { key: 'all', label: 'All runs' },
    { key: 'sent', label: 'Sent' },
    { key: 'failed', label: 'Failed' },
    { key: 'skipped', label: 'Skipped' },
] as const;

type FilterKey = (typeof filters)[number]['key'];

const active = ref<FilterKey>('all');
const query = ref('');

const counts = computed<Record<FilterKey, number>>(() => ({
    all: props.items.length,
    sent: props.items.filter((item) => item.status === 'sent').length,
    failed: props.items.filter((item) => item.status === 'failed').length,
    skipped: props.items.filter((item) => item.status === 'skipped').length,
}));

const visible = computed<Item[]>(() => {
    const needle = query.value.trim().toLowerCase();

    return props.items.filter((item) => {
        if (active.value !== 'all' && item.status !== active.value) {
            return false;
        }

        if (needle === '') {
            return true;
        }

        return [
            item.label,
            item.rule,
            item.contact,
            item.trigger,
            item.detail,
        ]
            .filter((value): value is string => Boolean(value))
            .some((value) => value.toLowerCase().includes(needle));
    });
});

function statusClass(status: string): string {
    if (status === 'sent') {
        return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
    }

    if (status === 'failed') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600 dark:text-amber-400';
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="text-base">Automation activity</CardTitle>
            <p class="text-sm text-muted-foreground">
                Every automation run, newest first, with what matched and what
                was sent.
            </p>
        </CardHeader>
        <CardContent class="space-y-3">
            <div
                v-if="props.items.length"
                class="flex flex-wrap items-center gap-2"
            >
                <button
                    v-for="filter in filters"
                    :key="filter.key"
                    type="button"
                    class="flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition"
                    :class="
                        active === filter.key
                            ? 'border-foreground bg-foreground text-background'
                            : 'border-border text-muted-foreground hover:text-foreground'
                    "
                    :disabled="filter.key !== 'all' && counts[filter.key] === 0"
                    @click="active = filter.key"
                >
                    {{ filter.label }}
                    <span class="tabular-nums opacity-70">
                        {{ counts[filter.key] }}
                    </span>
                </button>

                <label class="relative ml-auto">
                    <span class="sr-only">Search automation activity</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="query"
                        type="search"
                        placeholder="Search contact or rule"
                        class="h-8 w-52 rounded-md border border-input bg-transparent pr-3 pl-8 text-xs shadow-xs outline-none focus-visible:border-ring"
                    />
                </label>
            </div>

            <p v-if="props.items.length === 0" class="text-sm text-muted-foreground">
                No automation has run yet.
            </p>

            <p
                v-else-if="visible.length === 0"
                class="rounded-lg border border-dashed px-3 py-6 text-center text-sm text-muted-foreground"
            >
                No runs match this filter.
                <button
                    type="button"
                    class="font-medium text-foreground underline underline-offset-4"
                    @click="
                        active = 'all';
                        query = '';
                    "
                >
                    Show every run
                </button>
            </p>

            <div
                v-for="item in visible"
                :key="item.id"
                class="flex flex-wrap items-center gap-2 rounded-lg border p-3"
            >
                <span
                    class="rounded-full px-2 py-0.5 text-[11px] font-medium capitalize"
                    :class="statusClass(item.status)"
                >
                    {{ item.status }}
                </span>
                <p class="text-sm font-medium">{{ item.label }}</p>
                <span v-if="item.rule" class="text-xs text-muted-foreground">{{ item.rule }}</span>
                <span class="text-xs text-muted-foreground">
                    {{ item.contact || 'Unknown contact' }} · {{ item.trigger }}
                </span>
                <span class="ml-auto text-xs text-muted-foreground">
                    {{ item.created_human }}
                </span>
                <p v-if="item.detail" class="w-full text-xs text-muted-foreground">
                    {{ item.detail }}
                </p>
            </div>

            <a
                href="/settings/automations"
                class="inline-flex text-xs font-medium text-muted-foreground underline underline-offset-4 hover:text-foreground"
            >
                Automation actions: capture leads, email me, send a webhook →
            </a>
        </CardContent>
    </Card>
</template>
