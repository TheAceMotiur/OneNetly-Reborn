<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    ArrowUpRight,
    BarChart3,
    Blocks,
    Check,
    CheckCircle2,
    Circle,
    Copy,
    ExternalLink,
    Eye,
    FileText,
    Info,
    LineChart,
    Link2,
    Mail,
    MessageCircle,
    MessageSquare,
    MousePointerClick,
    Pencil,
    Percent,
    Plus,
    QrCode,
    Camera,
    Bird,
    Sparkles,
    Store,
    Zap,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { dashboard } from '@/routes';
import { edit as bioEdit } from '@/routes/bio';
import { index as linksIndex } from '@/routes/links';
import { index as pricingIndex } from '@/routes/pricing';
import { index as purchasesIndex } from '@/routes/purchases';
import { index as restaurantIndex } from '@/routes/restaurant';
import { index as resumesIndex } from '@/routes/resumes';
import { index as shortLinksIndex } from '@/routes/short-links';
import { index as widgetsIndex } from '@/routes/widgets';

type ChecklistStep = {
    key: string;
    label: string;
    description: string;
    done: boolean;
    href: string;
};

type DashboardProps = {
    profile: {
        username: string;
        display_name: string;
        bio: string | null;
        avatar_url: string | null;
        theme: string;
        template: string;
        is_published: boolean;
        public_url: string;
    };
    stats: {
        total: number;
        active: number;
        clicks: number;
        clicksWeek: number;
        views: number;
        viewsWeek: number;
        clickRate: number;
    };
    daily: {
        date: string;
        label: string;
        clicks: number;
        views: number;
    }[];
    topReferrers: {
        host: string;
        clicks: number;
    }[];
    topLinks: {
        id: number;
        title: string;
        clicks: number;
        clicks_week: number;
        is_active: boolean;
    }[];
    qrUrl: string;
    plan: {
        name: string;
        type_label: string;
        is_paid: boolean;
        expires_at: string | null;
        expires_in_days: number | null;
        reminder_days: number;
        links_used: number;
        link_limit: number | null;
        at_link_limit: boolean;
        tools: {
            key: string;
            label: string;
        }[];
    };
    workspace: {
        links: number;
        links_live: number;
        short_links: number;
        short_links_live: number;
        short_link_clicks: number;
        widgets: number;
        widgets_paused: number;
        resumes: number;
        resumes_public: number;
        restaurants: number;
    };
    checklist: {
        score: number;
        steps: ChecklistStep[];
    };
    activity: {
        id: number;
        tool: string;
        tool_label: string;
        label: string;
        status: string;
        contact: string | null;
        trigger: string;
        created_human: string | null;
    }[];
};

const props = defineProps<DashboardProps>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const themeSwatches: Record<string, string> = {
    indigo: 'bg-indigo-500',
    emerald: 'bg-emerald-500',
    rose: 'bg-rose-500',
    amber: 'bg-amber-500',
    sky: 'bg-sky-500',
    slate: 'bg-slate-500',
};

const accent = computed(
    () => themeSwatches[props.profile.theme] ?? themeSwatches.indigo,
);

const initials = computed(() =>
    props.profile.display_name
        .split(' ')
        .map((part) => part.charAt(0))
        .join('')
        .slice(0, 2)
        .toUpperCase(),
);

const firstName = computed(
    () => props.profile.display_name.split(' ')[0] || 'there',
);

const greeting = computed(() => {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'Good morning';
    }

    if (hour < 18) {
        return 'Good afternoon';
    }

    return 'Good evening';
});

const today = computed(() =>
    new Date().toLocaleDateString(undefined, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    }),
);

const highlights = computed(() => [
    {
        label: 'Page views',
        value: props.stats.views.toLocaleString(),
        note: `${props.stats.viewsWeek} in the last 7 days`,
        icon: Eye,
    },
    {
        label: 'Link clicks',
        value: props.stats.clicks.toLocaleString(),
        note: `${props.stats.clicksWeek} in the last 7 days`,
        icon: MousePointerClick,
    },
    {
        label: 'Click rate',
        value: `${props.stats.clickRate}%`,
        note: 'Clicks per page view (7 days)',
        icon: Percent,
    },
    {
        label: 'Links',
        value: props.stats.total.toLocaleString(),
        note: `${props.stats.active} live right now`,
        icon: Link2,
    },
]);

const topClicks = computed(() =>
    Math.max(1, ...props.topLinks.map((link) => link.clicks)),
);

const dailyMax = computed(() =>
    Math.max(1, ...props.daily.map((day) => Math.max(day.clicks, day.views))),
);

const toolkit = computed(() => [
    {
        title: 'Resumes',
        description: 'ATS-ready CVs you can print or share.',
        href: resumesIndex(),
        icon: FileText,
        value: `${props.workspace.resumes}`,
        note: props.workspace.resumes
            ? `${props.workspace.resumes_public} shared publicly`
            : 'No resume yet',
    },
    {
        title: 'Widgets',
        description: 'Share bars, chat buttons and promo banners.',
        href: widgetsIndex(),
        icon: Blocks,
        value: `${props.workspace.widgets}`,
        note: props.workspace.widgets_paused
            ? `${props.workspace.widgets_paused} paused`
            : 'All widgets live',
    },
    {
        title: 'Short links',
        description: 'Tracked redirects with your own short URL.',
        href: shortLinksIndex(),
        icon: ExternalLink,
        value: `${props.workspace.short_links}`,
        note: `${props.workspace.short_link_clicks.toLocaleString()} clicks recorded`,
    },
    {
        title: 'Restaurant',
        description: 'Menu, orders, bookings and kitchen flow.',
        href: restaurantIndex(),
        icon: Store,
        value: `${props.workspace.restaurants}`,
        note: props.workspace.restaurants
            ? 'Manage your venues'
            : 'Set up your first venue',
    },
]);

const toolIcons: Record<string, LucideIcon> = {
    whatsapp: MessageCircle,
    facebook: MessageSquare,
    instagram: Camera,
    twitter: Bird,
    email: Mail,
};

const toolHrefs: Record<string, string> = {
    whatsapp: '/whatsapp',
    facebook: '/facebook',
    instagram: '/instagram',
    twitter: '/twitter',
    email: '/email-marketing',
};

const linkLimitLabel = computed(() =>
    props.plan.link_limit === null
        ? 'Unlimited links'
        : `${props.plan.links_used} of ${props.plan.link_limit} links used`,
);

const linkUsagePercent = computed(() => {
    if (props.plan.link_limit === null || props.plan.link_limit === 0) {
        return 100;
    }

    return Math.min(
        100,
        Math.round((props.plan.links_used / props.plan.link_limit) * 100),
    );
});

const automationHref = computed(() => {
    const first = props.plan.tools[0];

    return first ? (toolHrefs[first.key] ?? pricingIndex()) : pricingIndex();
});

const planExpiry = computed(() =>
    props.plan.expires_at
        ? new Date(props.plan.expires_at).toLocaleDateString(undefined, {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          })
        : null,
);

const planExpiring = computed(
    () =>
        props.plan.is_paid &&
        props.plan.expires_in_days !== null &&
        props.plan.expires_in_days >= 0 &&
        props.plan.expires_in_days <= props.plan.reminder_days,
);

function statusClass(status: string): string {
    if (status === 'sent') {
        return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
    }

    if (status === 'failed') {
        return 'bg-destructive/10 text-destructive';
    }

    return 'bg-amber-500/10 text-amber-600 dark:text-amber-400';
}

const copyState = ref<'idle' | 'copied' | 'failed'>('idle');

let copyResetTimer: ReturnType<typeof setTimeout> | undefined;

async function copyLink(): Promise<void> {
    const copied = await writeToClipboard(props.profile.public_url);

    copyState.value = copied ? 'copied' : 'failed';

    clearTimeout(copyResetTimer);
    copyResetTimer = setTimeout(() => {
        copyState.value = 'idle';
    }, 2500);
}

/**
 * Copy text to the clipboard, falling back to the legacy approach when the
 * async Clipboard API is unavailable (plain HTTP or older browsers).
 */
async function writeToClipboard(text: string): Promise<boolean> {
    if (window.isSecureContext && navigator.clipboard) {
        try {
            await navigator.clipboard.writeText(text);

            return true;
        } catch {
            // Fall through to the legacy approach below.
        }
    }

    const field = document.createElement('textarea');
    field.value = text;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.top = '0';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();
    field.setSelectionRange(0, text.length);

    let copied = false;

    try {
        copied = document.execCommand('copy');
    } catch {
        copied = false;
    }

    field.remove();

    return copied;
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p
                    class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                >
                    {{ today }}
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">
                    {{ greeting }}, {{ firstName }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Here is how your OneNetly workspace is performing this week.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Dialog>
                    <DialogTrigger as-child>
                        <Button variant="outline">
                            <QrCode class="size-4" />
                            QR code
                        </Button>
                    </DialogTrigger>
                    <DialogContent class="sm:max-w-sm">
                        <DialogHeader>
                            <DialogTitle>Scan to open your page</DialogTitle>
                            <DialogDescription>
                                Point a phone camera at the code to open @{{
                                    props.profile.username
                                }}.
                            </DialogDescription>
                        </DialogHeader>
                        <img
                            :src="props.qrUrl"
                            alt="QR code for your bio page"
                            class="mx-auto size-64 rounded-lg border bg-white p-2"
                        />
                        <DialogFooter>
                            <Button variant="outline" as-child>
                                <a :href="`${props.qrUrl}?download=1`">
                                    Download SVG
                                </a>
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
                <Button variant="outline" as-child>
                    <a :href="props.profile.public_url" target="_blank">
                        <ExternalLink class="size-4" />
                        View my page
                    </a>
                </Button>
                <Button as-child>
                    <Link :href="linksIndex()">
                        <Plus class="size-4" />
                        Add link
                    </Link>
                </Button>
            </div>
        </div>

        <p
            v-if="!props.profile.is_published"
            class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm"
        >
            Your bio page is hidden, so visitors cannot see it or your links.
            Publish it in
            <Link
                :href="bioEdit()"
                class="font-medium underline underline-offset-4"
            >
                My page
            </Link>
            to start sharing.
        </p>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <Card v-for="item in highlights" :key="item.label">
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle
                        class="text-sm font-medium text-muted-foreground"
                    >
                        {{ item.label }}
                    </CardTitle>
                    <component
                        :is="item.icon"
                        class="size-4 text-muted-foreground"
                    />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold tabular-nums">
                        {{ item.value }}
                    </p>
                    <p class="text-xs text-muted-foreground">{{ item.note }}</p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader
                    class="flex flex-wrap items-start justify-between gap-2"
                >
                    <div>
                        <CardTitle class="text-base">Last 7 days</CardTitle>
                        <p class="text-sm text-muted-foreground">
                            Page views compared with link clicks.
                        </p>
                    </div>
                    <div
                        class="flex items-center gap-4 text-xs text-muted-foreground"
                    >
                        <span class="flex items-center gap-1.5">
                            <span class="size-2.5 rounded-full bg-sky-400" />
                            Views
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span
                                :class="accent"
                                class="size-2.5 rounded-full"
                            />
                            Clicks
                        </span>
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="flex h-44 items-end gap-2">
                        <div
                            v-for="day in props.daily"
                            :key="day.date"
                            class="flex h-full flex-1 flex-col items-center justify-end gap-2"
                            :title="`${day.views} views and ${day.clicks} clicks on ${day.date}`"
                        >
                            <div
                                class="flex h-full w-full items-end justify-center gap-1"
                            >
                                <div
                                    class="w-1/3 rounded-t-sm bg-sky-400 transition-all"
                                    :style="{
                                        height: `${(day.views / dailyMax) * 100}%`,
                                        minHeight: day.views ? '3px' : '2px',
                                        opacity: day.views ? 0.85 : 0.15,
                                    }"
                                />
                                <div
                                    :class="accent"
                                    class="w-1/3 rounded-t-sm transition-all"
                                    :style="{
                                        height: `${(day.clicks / dailyMax) * 100}%`,
                                        minHeight: day.clicks ? '3px' : '2px',
                                        opacity: day.clicks ? 1 : 0.2,
                                    }"
                                />
                            </div>
                            <span class="text-xs text-muted-foreground">
                                {{ day.label }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="props.topReferrers.length"
                        class="mt-6 space-y-2"
                    >
                        <p
                            class="text-xs font-medium text-muted-foreground uppercase"
                        >
                            Top referrers (30 days)
                        </p>
                        <ul class="space-y-1 text-sm">
                            <li
                                v-for="referrer in props.topReferrers"
                                :key="referrer.host"
                                class="flex items-center justify-between gap-3"
                            >
                                <span class="truncate">{{
                                    referrer.host
                                }}</span>
                                <span class="shrink-0 text-muted-foreground">
                                    {{ referrer.clicks }}
                                </span>
                            </li>
                        </ul>
                    </div>
                    <p v-else class="mt-6 text-xs text-muted-foreground">
                        No referrers recorded yet. Clicks from search engines,
                        social apps and other sites are counted here.
                    </p>
                </CardContent>
            </Card>

            <Card class="flex flex-col">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Sparkles class="size-4" />
                        Finish setting up
                    </CardTitle>
                    <p class="text-sm text-muted-foreground">
                        {{
                            props.checklist.steps.filter((step) => step.done)
                                .length
                        }}
                        of {{ props.checklist.steps.length }} steps complete
                    </p>
                </CardHeader>
                <CardContent class="flex-1 space-y-4">
                    <div class="space-y-1.5">
                        <div
                            class="flex items-center justify-between text-xs font-medium"
                        >
                            <span>Workspace progress</span>
                            <span class="tabular-nums">
                                {{ props.checklist.score }}%
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                :class="accent"
                                class="h-full rounded-full transition-all"
                                :style="{
                                    width: `${props.checklist.score}%`,
                                }"
                            />
                        </div>
                    </div>

                    <ul class="space-y-1">
                        <li
                            v-for="step in props.checklist.steps"
                            :key="step.key"
                        >
                            <Link
                                :href="step.href"
                                class="flex items-start gap-2.5 rounded-lg px-2 py-1.5 transition hover:bg-muted/60"
                            >
                                <CheckCircle2
                                    v-if="step.done"
                                    class="mt-0.5 size-4 shrink-0 text-emerald-500"
                                />
                                <Circle
                                    v-else
                                    class="mt-0.5 size-4 shrink-0 text-muted-foreground/60"
                                />
                                <span class="min-w-0">
                                    <span
                                        class="block text-sm font-medium"
                                        :class="
                                            step.done
                                                ? 'text-muted-foreground line-through'
                                                : ''
                                        "
                                    >
                                        {{ step.label }}
                                    </span>
                                    <span
                                        v-if="!step.done"
                                        class="block text-xs text-muted-foreground"
                                    >
                                        {{ step.description }}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                <Link
                    v-for="tool in toolkit"
                    :key="tool.title"
                    :href="tool.href"
                    class="group"
                >
                    <Card class="h-full transition hover:border-foreground/25">
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="flex size-8 items-center justify-center rounded-lg bg-muted"
                                >
                                    <component :is="tool.icon" class="size-4" />
                                </span>
                                <CardTitle class="text-sm font-medium">
                                    {{ tool.title }}
                                </CardTitle>
                            </div>
                            <span class="text-lg font-semibold tabular-nums">
                                {{ tool.value }}
                            </span>
                        </CardHeader>
                        <CardContent class="space-y-1">
                            <p class="text-xs text-muted-foreground">
                                {{ tool.description }}
                            </p>
                            <p
                                class="flex items-center gap-1 text-xs font-medium text-muted-foreground group-hover:text-foreground"
                            >
                                {{ tool.note }}
                                <ArrowRight class="size-3.5" />
                            </p>
                        </CardContent>
                    </Card>
                </Link>
            </div>

            <Card class="flex flex-col">
                <CardHeader class="flex flex-row items-start justify-between">
                    <div>
                        <CardTitle class="text-base">Your plan</CardTitle>
                        <p class="text-sm text-muted-foreground">
                            {{ props.plan.name }} · {{ props.plan.type_label }}
                        </p>
                    </div>
                    <Badge
                        :variant="props.plan.is_paid ? 'default' : 'secondary'"
                    >
                        {{ props.plan.is_paid ? 'Paid' : 'Free' }}
                    </Badge>
                </CardHeader>
                <CardContent class="flex flex-1 flex-col gap-4">
                    <div class="space-y-1.5">
                        <div
                            class="flex items-center justify-between text-xs font-medium"
                        >
                            <span>Links</span>
                            <span class="text-muted-foreground tabular-nums">
                                {{ linkLimitLabel }}
                            </span>
                        </div>
                        <div
                            class="h-1.5 overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                :class="accent"
                                class="h-full rounded-full"
                                :style="{ width: `${linkUsagePercent}%` }"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p
                            class="text-xs font-medium text-muted-foreground uppercase"
                        >
                            Automation tools
                        </p>
                        <div
                            v-if="props.plan.tools.length"
                            class="flex flex-wrap gap-1.5"
                        >
                            <Link
                                v-for="tool in props.plan.tools"
                                :key="tool.key"
                                :href="toolHrefs[tool.key] ?? pricingIndex()"
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition hover:bg-muted"
                            >
                                <component
                                    :is="toolIcons[tool.key]"
                                    v-if="toolIcons[tool.key]"
                                    class="size-3.5"
                                />
                                {{ tool.label }}
                            </Link>
                        </div>
                        <p v-else class="text-xs text-muted-foreground">
                            No automation tools yet. Answer customers
                            automatically on WhatsApp, chat and email.
                        </p>
                    </div>

                    <div
                        v-if="props.plan.at_link_limit"
                        class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-700 dark:text-amber-300"
                    >
                        You have used all {{ props.plan.link_limit }} links
                        included in your plan.
                        <Link
                            :href="pricingIndex()"
                            class="font-semibold underline underline-offset-4"
                        >
                            Upgrade for more
                        </Link>
                    </div>
                    <div
                        v-else-if="planExpiring"
                        class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-700 dark:text-amber-300"
                    >
                        Your plan ends in
                        {{ props.plan.expires_in_days }}
                        {{ props.plan.expires_in_days === 1 ? 'day' : 'days' }}.
                        <Link
                            :href="pricingIndex()"
                            class="font-semibold underline underline-offset-4"
                        >
                            Renew now
                        </Link>
                    </div>

                    <p v-if="planExpiry" class="text-xs text-muted-foreground">
                        Renews on {{ planExpiry }}
                    </p>

                    <div class="mt-auto flex flex-wrap gap-2">
                        <Button v-if="!props.plan.is_paid" size="sm" as-child>
                            <Link :href="pricingIndex()">
                                <Zap class="size-4" />
                                Upgrade
                            </Link>
                        </Button>
                        <Button size="sm" variant="outline" as-child>
                            <Link :href="purchasesIndex()">
                                <BarChart3 class="size-4" />
                                Billing history
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Your page</CardTitle>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div class="flex items-center gap-4">
                        <div
                            :class="[accent]"
                            class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-full text-lg font-semibold text-white"
                        >
                            <img
                                v-if="props.profile.avatar_url"
                                :src="props.profile.avatar_url"
                                alt=""
                                class="size-full object-cover"
                            />
                            <span v-else>{{ initials }}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="truncate font-semibold">
                                {{ props.profile.display_name }}
                            </p>
                            <a
                                :href="props.profile.public_url"
                                target="_blank"
                                class="truncate text-sm text-muted-foreground underline-offset-4 hover:underline"
                            >
                                {{ props.profile.public_url }}
                            </a>
                        </div>
                    </div>

                    <p
                        v-if="props.profile.bio"
                        class="text-sm text-muted-foreground"
                    >
                        {{ props.profile.bio }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground">
                        You have not written a bio yet. A short introduction
                        helps visitors know what to expect.
                    </p>

                    <div class="space-y-2">
                        <div class="flex flex-wrap gap-2">
                            <Button variant="outline" as-child>
                                <Link :href="bioEdit()">
                                    <Pencil class="size-4" />
                                    Edit my page
                                </Link>
                            </Button>
                            <Button variant="outline" @click="copyLink">
                                <Check
                                    v-if="copyState === 'copied'"
                                    class="size-4"
                                />
                                <Copy v-else class="size-4" />
                                {{
                                    copyState === 'copied'
                                        ? 'Copied'
                                        : copyState === 'failed'
                                          ? 'Copy failed'
                                          : 'Copy link'
                                }}
                            </Button>
                        </div>
                        <p
                            v-if="copyState === 'failed'"
                            class="text-xs text-muted-foreground"
                        >
                            Your browser blocked the clipboard. Select the
                            address above to copy it manually.
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card class="flex flex-col">
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-base">Top links</CardTitle>
                    <Link
                        :href="linksIndex()"
                        class="inline-flex items-center gap-1 text-sm text-muted-foreground underline-offset-4 hover:underline"
                    >
                        Manage
                        <ArrowUpRight class="size-3.5" />
                    </Link>
                </CardHeader>
                <CardContent class="flex-1">
                    <ul v-if="props.topLinks.length" class="space-y-4">
                        <li
                            v-for="link in props.topLinks"
                            :key="link.id"
                            class="space-y-1.5"
                        >
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <span class="truncate text-sm font-medium">
                                    {{ link.title }}
                                </span>
                                <span
                                    class="shrink-0 text-sm text-muted-foreground tabular-nums"
                                >
                                    {{ link.clicks }}
                                    <span
                                        v-if="link.clicks_week"
                                        class="text-xs text-muted-foreground"
                                    >
                                        (+{{ link.clicks_week }})
                                    </span>
                                </span>
                            </div>
                            <div
                                class="h-1.5 overflow-hidden rounded-full bg-muted"
                            >
                                <div
                                    :class="[
                                        accent,
                                        link.is_active ? '' : 'opacity-40',
                                    ]"
                                    class="h-full rounded-full"
                                    :style="{
                                        width: `${(link.clicks / topClicks) * 100}%`,
                                    }"
                                />
                            </div>
                        </li>
                    </ul>
                    <div
                        v-else
                        class="flex h-full flex-col items-center justify-center gap-2 py-6 text-center"
                    >
                        <p class="text-sm text-muted-foreground">
                            No links yet. Add your first one to see it here.
                        </p>
                        <Button size="sm" variant="outline" as-child>
                            <Link :href="linksIndex()">
                                <Plus class="size-4" />
                                Add a link
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader class="flex flex-row items-center justify-between">
                <div>
                    <CardTitle class="text-base"
                        >Recent automation runs</CardTitle
                    >
                    <p class="text-sm text-muted-foreground">
                        The latest replies and campaigns sent for your page.
                    </p>
                </div>
                <Link
                    v-if="props.plan.tools.length"
                    :href="automationHref"
                    class="inline-flex items-center gap-1 text-sm text-muted-foreground underline-offset-4 hover:underline"
                >
                    Open tool
                    <ArrowUpRight class="size-3.5" />
                </Link>
            </CardHeader>
            <CardContent>
                <ul v-if="props.activity.length" class="divide-y">
                    <li
                        v-for="run in props.activity"
                        :key="run.id"
                        class="flex flex-wrap items-center gap-2 py-2.5 first:pt-0 last:pb-0"
                    >
                        <span
                            class="rounded-full px-2 py-0.5 text-[11px] font-medium capitalize"
                            :class="statusClass(run.status)"
                        >
                            {{ run.status }}
                        </span>
                        <span class="text-sm font-medium">{{ run.label }}</span>
                        <span class="text-xs text-muted-foreground">
                            {{ run.tool_label }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {{ run.contact || 'Unknown contact' }} ·
                            {{ run.trigger }}
                        </span>
                        <span class="ml-auto text-xs text-muted-foreground">
                            {{ run.created_human }}
                        </span>
                    </li>
                </ul>
                <div
                    v-else
                    class="flex flex-col items-center gap-2 py-6 text-center"
                >
                    <LineChart class="size-6 text-muted-foreground" />
                    <p class="text-sm text-muted-foreground">
                        No automation has run yet. Connect a tool and every
                        reply will appear here.
                    </p>
                    <Button size="sm" variant="outline" as-child>
                        <Link :href="pricingIndex()">
                            <Zap class="size-4" />
                            Explore automations
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>

        <p
            class="flex items-start gap-2 rounded-lg border bg-muted/40 px-4 py-3 text-sm text-muted-foreground"
        >
            <Info class="mt-0.5 size-4 shrink-0" />
            <span>
                Your own visits and clicks are never counted, so nothing changes
                while you test your page. Open your bio page in a private window
                or on another device to see page views and clicks here.
            </span>
        </p>
    </div>
</template>
