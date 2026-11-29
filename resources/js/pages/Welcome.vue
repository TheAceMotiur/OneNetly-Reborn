<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BarChart3,
    Bird,
    Blocks,
    CalendarCheck,
    Camera,
    Check,
    FileText,
    Globe,
    Inbox,
    Link2,
    Mail,
    MessageCircle,
    MessageSquare,
    MousePointerClick,
    QrCode,
    ScanLine,
    ShieldCheck,
    Sparkles,
    Star,
    Timer,
    TrendingUp,
    Utensils,
    UserRound,
    Zap,
} from '@lucide/vue';
import type { Component } from 'vue';
import PublicHeader from '@/components/PublicHeader.vue';
import { useI18n } from '@/lib/i18n';
import { dashboard, register } from '@/routes';

const { t } = useI18n();

type Module = {
    title: string;
    description: string;
    icon: Component;
    points: string[];
};

type Channel = {
    name: string;
    description: string;
    icon: Component;
};

const modules: Module[] = [
    {
        title: t('Link-in-bio page'),
        description: t(
            'One page for everything you do, styled to match your brand and live in minutes.',
        ),
        icon: UserRound,
        points: [
            t('Themes and templates'),
            t('Social icons and vCard'),
            t('Password and custom domain'),
        ],
    },
    {
        title: t('Short links and QR codes'),
        description: t(
            'Branded short links that keep working, with a scannable QR code for each one.',
        ),
        icon: Link2,
        points: [
            t('Clean s/ addresses'),
            t('Per-link click stats'),
            t('Optional password lock'),
        ],
    },
    {
        title: t('Analytics you can read'),
        description: t(
            'Views, clicks, click rate and referrers — the numbers that show what is working.',
        ),
        icon: BarChart3,
        points: [
            t('7-day trend charts'),
            t('Top links and referrers'),
            t('One-click CSV export'),
        ],
    },
    {
        title: t('Résumé studio'),
        description: t(
            'Turn your experience into a clean résumé you can publish as a link or print.',
        ),
        icon: FileText,
        points: [
            t('Ready-made templates'),
            t('Live editing'),
            t('Public link or PDF'),
        ],
    },
    {
        title: t('Menu, orders and kitchen'),
        description: t(
            'A complete restaurant workflow: menu, ordering, delivery and the kitchen display.',
        ),
        icon: Utensils,
        points: [
            t('Categories and options'),
            t('QR table menus'),
            t('Live kitchen tickets'),
        ],
    },
    {
        title: t('Automation hub'),
        description: t(
            'Reply, publish and follow up on every channel without living inside your inbox.',
        ),
        icon: Zap,
        points: [
            t('Auto-replies and rules'),
            t('Campaigns and scheduling'),
            t('Shared team inbox'),
        ],
    },
];

const channels: Channel[] = [
    {
        name: t('WhatsApp'),
        description: t(
            'Bulk campaigns to opted-in contacts, order updates and a shared reply inbox.',
        ),
        icon: MessageCircle,
    },
    {
        name: t('Instagram'),
        description: t(
            'DM auto-replies, comment rules and keyword automations for every post.',
        ),
        icon: Camera,
    },
    {
        name: t('Facebook'),
        description: t(
            'Messenger auto-replies, comment replies and a connected page webhook.',
        ),
        icon: MessageSquare,
    },
    {
        name: t('X / Twitter'),
        description: t(
            'Publish and schedule posts, poll mentions and answer with keyword rules.',
        ),
        icon: Bird,
    },
    {
        name: t('Email'),
        description: t(
            'Branded campaigns, welcome automations and clean subscriber lists.',
        ),
        icon: Mail,
    },
];

const restaurantPoints = [
    t('Menu builder with categories, prices and option groups'),
    t('QR code printed for tables, takeaway and window displays'),
    t('Online ordering with delivery zones and order tracking'),
    t('Kitchen display that moves tickets as you cook'),
    t('Reservations and guest service requests in one queue'),
    t('Reviews, customers, promotions and exportable reports'),
    t('POS API, webhooks and signed payloads for your own stack'),
];

const widgetNames = [
    t('Social share buttons'),
    t('Cookie consent'),
    t('AdBlock detector'),
    t('WhatsApp button'),
    t('Announcement bar'),
    t('Countdown timer'),
    t('Back to top'),
    t('Reading progress'),
];

const steps = [
    {
        title: t('Create your account'),
        description: t(
            'Pick a username and your page is live at its own address straight away.',
        ),
    },
    {
        title: t('Switch on what you need'),
        description: t(
            'Links, menu, résumé, widgets or automations — pay only for the tools you use.',
        ),
    },
    {
        title: t('Share once, measure everything'),
        description: t(
            'Put one link in every profile, then read the clicks, views and orders that follow.',
        ),
    },
];

const audiences = [
    t('Creators'),
    t('Restaurants'),
    t('Freelancers'),
    t('Small teams'),
];

const faqs = [
    {
        question: t('Do I need a card to start?'),
        answer: t(
            'No. Starter is free forever and includes a bio page, basic links, a QR menu and click tracking. Plus and Pro also begin with a 7-day free trial, so you can test the extras before paying anything.',
        ),
    },
    {
        question: t('Can I use my own domain?'),
        answer: t(
            'Yes. Plus and Pro include a custom domain you can point at your page and verify from settings in a couple of minutes.',
        ),
    },
    {
        question: t('Do you offer discounts?'),
        answer: t(
            'Yes. Paying yearly is two months cheaper than monthly, and you can apply a coupon code on the pricing page before checkout. The total updates the moment the code is accepted.',
        ),
    },
    {
        question: t('Can one account run my bio page and my restaurant?'),
        answer: t(
            'Yes. The same login manages your bio page, short links, résumés, widgets, restaurant menu, orders and automations, with team members invited per restaurant.',
        ),
    },
    {
        question: t('How does automation work?'),
        answer: t(
            'Pro includes every automation channel: WhatsApp, Instagram, Facebook, X and email. Auto-replies, keyword rules and campaigns all feed the same shared inbox, so one team can answer from one place.',
        ),
    },
    {
        question: t('What happens to my content if a plan expires?'),
        answer: t(
            'Your pages, links, menus and data stay in your account. Paid features pause until the plan is renewed, and nothing is deleted.',
        ),
    },
];

const year = new Date().getFullYear();
</script>

<template>
    <Head :title="$page.props.name + ' — link in bio, digital menus and social automation'" />

    <div class="min-h-screen overflow-x-hidden bg-background text-foreground">
        <PublicHeader />

        <main>
            <!-- Hero -->
            <section class="relative isolate">
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 -z-10 overflow-hidden"
                >
                    <div
                        class="absolute inset-x-0 top-0 h-[34rem] bg-gradient-to-b from-indigo-50 via-indigo-50/40 to-transparent dark:from-indigo-950/40 dark:via-indigo-950/20"
                    />
                    <div
                        class="absolute -top-44 left-1/2 h-[36rem] w-[76rem] -translate-x-1/2 rounded-full bg-indigo-500/15 blur-3xl"
                    />
                    <div
                        class="absolute inset-0 bg-[linear-gradient(to_right,rgba(99,102,241,0.09)_1px,transparent_1px),linear-gradient(to_bottom,rgba(99,102,241,0.09)_1px,transparent_1px)] bg-[size:56px_56px] [mask-image:radial-gradient(ellipse_65%_55%_at_50%_0%,#000_55%,transparent_100%)]"
                    />
                </div>

                <div
                    class="mx-auto grid w-full max-w-6xl items-center gap-16 px-6 pt-12 pb-16 lg:grid-cols-[1.04fr_0.96fr] lg:pt-20 lg:pb-24"
                >
                    <div class="rise">
                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-indigo-500/25 bg-background/70 px-3 py-1 text-xs font-medium text-indigo-700 backdrop-blur dark:text-indigo-300"
                        >
                            <Sparkles class="size-3.5" />
                            {{ t('Bio pages, menus and automation in one place') }}
                        </span>

                        <h1
                            class="mt-6 text-4xl leading-[1.05] font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl"
                        >
                            {{ t('One link.') }}
                            <span
                                class="bg-gradient-to-r from-indigo-600 via-violet-600 to-indigo-500 bg-clip-text text-transparent"
                            >
                                {{ t('Every tool') }}
                            </span>
                            {{ t('your business needs.') }}
                        </h1>

                        <p
                            class="mt-6 max-w-xl text-lg leading-relaxed text-muted-foreground"
                        >
                            {{
                                t(
                                    ':name brings your link-in-bio page, short links, résumé, digital menu and social automation together — with analytics that show what actually brings people back.',
                                    { name: $page.props.name },
                                )
                            }}
                        </p>

                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <Link
                                v-if="$page.props.auth.user"
                                :href="dashboard()"
                                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/25 transition hover:-translate-y-0.5 hover:bg-indigo-500"
                            >
                                {{ t('Open my dashboard') }}
                                <ArrowRight class="size-4" />
                            </Link>
                            <Link
                                v-else
                                :href="register()"
                                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-600/25 transition hover:-translate-y-0.5 hover:bg-indigo-500"
                            >
                                {{ t('Create your free page') }}
                                <ArrowRight class="size-4" />
                            </Link>
                            <Link
                                href="/pricing"
                                class="inline-flex items-center gap-2 rounded-lg border bg-background/70 px-6 py-3 text-sm font-semibold backdrop-blur transition hover:border-indigo-500/50 hover:text-indigo-700 dark:hover:text-indigo-300"
                            >
                                {{ t('See plans and pricing') }}
                            </Link>
                        </div>

                        <p class="mt-4 text-sm text-muted-foreground">
                            {{
                                t(
                                    'Free plan forever · No credit card required · Set up in minutes',
                                )
                            }}
                        </p>

                        <ul
                            class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            <li
                                v-for="audience in audiences"
                                :key="audience"
                                class="flex items-center gap-1.5"
                            >
                                <Check class="size-3.5 text-indigo-600" />
                                {{ audience }}
                            </li>
                        </ul>
                    </div>

                    <!-- Product preview -->
                    <div class="relative mx-auto w-full max-w-sm lg:mx-0">
                        <div
                            aria-hidden="true"
                            class="absolute inset-6 -z-10 rounded-full bg-indigo-500/25 blur-3xl"
                        />

                        <div
                            class="drift relative rounded-[2rem] border bg-card/80 p-3 shadow-2xl shadow-indigo-950/10 backdrop-blur"
                        >
                            <div class="rounded-[1.5rem] border bg-background p-6">
                                <div class="mb-6 flex items-center gap-1.5">
                                    <span class="size-2 rounded-full bg-rose-400" />
                                    <span class="size-2 rounded-full bg-amber-400" />
                                    <span class="size-2 rounded-full bg-emerald-400" />
                                    <span
                                        class="ml-2 truncate text-[10px] text-muted-foreground"
                                    >
                                        onenetly.com/jamie
                                    </span>
                                </div>

                                <div class="flex flex-col items-center gap-3 text-center">
                                    <div
                                        class="flex size-20 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-xl font-semibold text-white ring-4 ring-indigo-500/15"
                                    >
                                        JD
                                    </div>
                                    <div class="space-y-1">
                                        <p class="font-semibold">Jamie Doe</p>
                                        <p class="text-sm text-muted-foreground">
                                            {{
                                                t(
                                                    '@jamiedoe · designer and maker',
                                                )
                                            }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-6 space-y-2">
                                    <div
                                        class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 text-sm font-medium"
                                    >
                                        <span class="flex items-center gap-2">
                                            <Globe class="size-4 text-indigo-600" />
                                            {{ t('My portfolio') }}
                                        </span>
                                        <ArrowRight
                                            class="size-3.5 text-muted-foreground"
                                        />
                                    </div>
                                    <div
                                        class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 text-sm font-medium"
                                    >
                                        <span class="flex items-center gap-2">
                                            <Utensils class="size-4 text-indigo-600" />
                                            {{ t("Tonight's menu") }}
                                        </span>
                                        <ArrowRight
                                            class="size-3.5 text-muted-foreground"
                                        />
                                    </div>
                                    <div
                                        class="flex items-center justify-between rounded-lg border bg-card px-4 py-3 text-sm font-medium"
                                    >
                                        <span class="flex items-center gap-2">
                                            <Mail class="size-4 text-indigo-600" />
                                            {{ t('Join my newsletter') }}
                                        </span>
                                        <ArrowRight
                                            class="size-3.5 text-muted-foreground"
                                        />
                                    </div>
                                </div>

                                <div
                                    class="mt-6 flex items-center justify-center gap-3 text-muted-foreground"
                                >
                                    <MessageCircle class="size-4" />
                                    <Camera class="size-4" />
                                    <Bird class="size-4" />
                                    <QrCode class="size-4" />
                                </div>
                            </div>
                        </div>

                        <div
                            class="absolute -top-6 -right-4 hidden w-44 rounded-xl border bg-card p-3 shadow-xl shadow-indigo-950/10 sm:block"
                        >
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-medium text-muted-foreground">
                                    {{ t('Clicks this week') }}
                                </p>
                                <TrendingUp class="size-3.5 text-emerald-500" />
                            </div>
                            <p class="mt-1 text-2xl font-semibold">1,284</p>
                            <div class="mt-3 flex h-10 items-end gap-1">
                                <span
                                    v-for="(height, index) in [35, 55, 40, 70, 60, 85, 100]"
                                    :key="index"
                                    class="flex-1 rounded-sm bg-indigo-500/80"
                                    :style="{ height: height + '%' }"
                                />
                            </div>
                        </div>

                        <div
                            class="absolute -bottom-8 -left-6 hidden w-52 rounded-xl border bg-card p-3 shadow-xl shadow-indigo-950/10 sm:block"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="flex size-7 items-center justify-center rounded-full bg-emerald-500/10"
                                >
                                    <Timer class="size-3.5 text-emerald-600" />
                                </span>
                                <div>
                                    <p class="text-xs font-semibold">
                                        {{ t('Order #1042 · preparing') }}
                                    </p>
                                    <p class="text-[10px] text-muted-foreground">
                                        {{ t('Table 4 · 2 min ago') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Capability strip -->
            <section class="border-y bg-muted/40">
                <div
                    class="mx-auto grid w-full max-w-6xl gap-6 px-6 py-8 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div class="flex items-start gap-3">
                        <MessageCircle class="mt-0.5 size-5 shrink-0 text-indigo-600" />
                        <p class="text-sm">
                            <span class="font-semibold">
                                {{ t('5 channels') }}
                            </span>
                            <span class="block text-muted-foreground">
                                {{
                                    t(
                                        'WhatsApp, Instagram, Facebook, X and email',
                                    )
                                }}
                            </span>
                        </p>
                    </div>
                    <div class="flex items-start gap-3">
                        <ScanLine class="mt-0.5 size-5 shrink-0 text-indigo-600" />
                        <p class="text-sm">
                            <span class="font-semibold">
                                {{ t('QR menus that work') }}
                            </span>
                            <span class="block text-muted-foreground">
                                {{
                                    t(
                                        'Printed once, updated from your dashboard',
                                    )
                                }}
                            </span>
                        </p>
                    </div>
                    <div class="flex items-start gap-3">
                        <Blocks class="mt-0.5 size-5 shrink-0 text-indigo-600" />
                        <p class="text-sm">
                            <span class="font-semibold">
                                {{ t('Widgets, one line') }}
                            </span>
                            <span class="block text-muted-foreground">
                                {{
                                    t(
                                        'Paste a script, change settings anytime',
                                    )
                                }}
                            </span>
                        </p>
                    </div>
                    <div class="flex items-start gap-3">
                        <BarChart3 class="mt-0.5 size-5 shrink-0 text-indigo-600" />
                        <p class="text-sm">
                            <span class="font-semibold">
                                {{ t('Real numbers') }}
                            </span>
                            <span class="block text-muted-foreground">
                                {{
                                    t(
                                        'Views, clicks, click rate and referrers',
                                    )
                                }}
                            </span>
                        </p>
                    </div>
                </div>
            </section>

            <!-- Modules -->
            <section
                id="features"
                class="mx-auto w-full max-w-6xl scroll-mt-24 px-6 py-20"
            >
                <div class="max-w-2xl">
                    <p
                        class="text-xs font-semibold tracking-[0.18em] text-indigo-600 uppercase dark:text-indigo-400"
                    >
                        {{ t('Everything included') }}
                    </p>
                    <h2
                        class="mt-3 text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                    >
                        {{ t('Six tools that usually mean six subscriptions') }}
                    </h2>
                    <p class="mt-4 text-lg text-muted-foreground">
                        {{
                            t(
                                'Start with the free plan and switch on the tools you need as you grow. Every module shares one login and one place to see the numbers.',
                            )
                        }}
                    </p>
                </div>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="module in modules"
                        :key="module.title"
                        class="group flex h-full flex-col rounded-2xl border bg-card p-6 transition hover:-translate-y-0.5 hover:border-indigo-500/50 hover:shadow-xl hover:shadow-indigo-950/5"
                    >
                        <span
                            class="flex size-11 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white"
                        >
                            <component :is="module.icon" class="size-5" />
                        </span>
                        <h3 class="mt-5 text-lg font-semibold">
                            {{ module.title }}
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                            {{ module.description }}
                        </p>
                        <ul class="mt-5 space-y-2 text-sm">
                            <li
                                v-for="point in module.points"
                                :key="point"
                                class="flex items-start gap-2"
                            >
                                <Check
                                    class="mt-0.5 size-3.5 shrink-0 text-indigo-600"
                                />
                                <span class="text-muted-foreground">{{ point }}</span>
                            </li>
                        </ul>
                    </article>
                </div>
            </section>

            <!-- Restaurant spotlight -->
            <section class="relative overflow-hidden bg-[#0B1020] py-20 text-slate-100">
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0"
                >
                    <div
                        class="absolute -top-32 right-1/4 size-[32rem] rounded-full bg-indigo-500/20 blur-3xl"
                    />
                    <div
                        class="absolute -bottom-40 left-0 size-[28rem] rounded-full bg-violet-600/15 blur-3xl"
                    />
                </div>

                <div
                    class="relative mx-auto grid w-full max-w-6xl items-center gap-14 px-6 lg:grid-cols-[1fr_0.9fr]"
                >
                    <div>
                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-indigo-200"
                        >
                            <Utensils class="size-3.5" />
                            {{ t('For restaurants') }}
                        </span>
                        <h2
                            class="mt-5 text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                        >
                            {{
                                t(
                                    'From the menu on the table to the ticket in the kitchen',
                                )
                            }}
                        </h2>
                        <p class="mt-4 max-w-xl text-slate-300">
                            {{
                                t(
                                    'Replace the paper menu, the ordering app and the kitchen notebook with one flow. Guests scan, order and follow their food while your team sees every ticket in real time.',
                                )
                            }}
                        </p>

                        <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                            <li
                                v-for="point in restaurantPoints"
                                :key="point"
                                class="flex items-start gap-2 text-sm text-slate-300"
                            >
                                <Check
                                    class="mt-0.5 size-4 shrink-0 text-indigo-400"
                                />
                                {{ point }}
                            </li>
                        </ul>

                        <Link
                            href="/register"
                            class="mt-9 inline-flex items-center gap-2 rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 transition hover:bg-slate-100"
                        >
                            {{ t('Set up your restaurant') }}
                            <ArrowRight class="size-4" />
                        </Link>
                    </div>

                    <div class="relative">
                        <div
                            class="rounded-3xl border border-white/10 bg-white/5 p-3 backdrop-blur"
                        >
                            <div class="rounded-2xl bg-white p-5 text-slate-900 shadow-2xl">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-semibold">Joe's Pizza</p>
                                        <p class="text-xs text-slate-500">
                                            {{ t('Table 4 · QR menu') }}
                                        </p>
                                    </div>
                                    <span
                                        class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700"
                                    >
                                        {{ t('Open') }}
                                    </span>
                                </div>

                                <div class="mt-5 space-y-4">
                                    <div class="flex items-start gap-3">
                                        <div
                                            class="size-12 shrink-0 rounded-lg bg-gradient-to-br from-amber-200 to-orange-300"
                                        />
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-baseline justify-between gap-2">
                                                <p class="text-sm font-medium">
                                                    {{ t('Margherita') }}
                                                </p>
                                                <p class="text-sm font-semibold">$12</p>
                                            </div>
                                            <p class="text-xs text-slate-500">
                                                {{
                                                    t(
                                                        'Tomato, mozzarella, basil',
                                                    )
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <div
                                            class="size-12 shrink-0 rounded-lg bg-gradient-to-br from-emerald-200 to-teal-300"
                                        />
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-baseline justify-between gap-2">
                                                <p class="text-sm font-medium">
                                                    {{ t('Garden salad') }}
                                                </p>
                                                <p class="text-sm font-semibold">$8</p>
                                            </div>
                                            <p class="text-xs text-slate-500">
                                                {{
                                                    t(
                                                        'Leaves, tomato, house dressing',
                                                    )
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <div
                                            class="size-12 shrink-0 rounded-lg bg-gradient-to-br from-rose-200 to-pink-300"
                                        />
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-baseline justify-between gap-2">
                                                <p class="text-sm font-medium">
                                                    {{ t('Tiramisu') }}
                                                </p>
                                                <p class="text-sm font-semibold">$6</p>
                                            </div>
                                            <p class="text-xs text-slate-500">
                                                {{
                                                    t(
                                                        'Mascarpone, espresso, cocoa',
                                                    )
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="mt-5 flex items-center justify-between rounded-lg bg-slate-900 px-4 py-3 text-xs font-medium text-white"
                                >
                                    <span>{{ t('2 items · $20.00') }}</span>
                                    <span>{{ t('View order →') }}</span>
                                </div>
                            </div>
                        </div>

                        <div
                            class="mt-4 ml-auto w-52 rounded-xl border border-white/10 bg-[#131a2e] p-3 shadow-xl"
                        >
                            <p class="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">
                                {{ t('Kitchen display') }}
                            </p>
                            <div class="mt-2 space-y-1.5 text-[11px]">
                                <div
                                    class="flex items-center justify-between rounded-md bg-white/5 px-2 py-1.5"
                                >
                                    <span>#1042</span>
                                    <span class="text-amber-300">{{
                                        t('Preparing')
                                    }}</span>
                                </div>
                                <div
                                    class="flex items-center justify-between rounded-md bg-white/5 px-2 py-1.5"
                                >
                                    <span>#1043</span>
                                    <span class="text-indigo-300">{{
                                        t('New')
                                    }}</span>
                                </div>
                                <div
                                    class="flex items-center justify-between rounded-md bg-white/5 px-2 py-1.5 opacity-60"
                                >
                                    <span>#1041</span>
                                    <span class="text-emerald-300">{{
                                        t('Done')
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Automation spotlight -->
            <section class="mx-auto w-full max-w-6xl px-6 py-20">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div class="max-w-2xl">
                        <p
                            class="text-xs font-semibold tracking-[0.18em] text-indigo-600 uppercase dark:text-indigo-400"
                        >
                            {{ t('Automation') }}
                        </p>
                        <h2
                            class="mt-3 text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                        >
                            {{ t('Answer first. Grow while you sleep.') }}
                        </h2>
                        <p class="mt-4 text-lg text-muted-foreground">
                            {{
                                t(
                                    'Auto-replies, keyword rules and scheduled posts keep every channel moving — and every reply lands in the same shared inbox your team already uses.',
                                )
                            }}
                        </p>
                    </div>
                    <Link
                        href="/pricing"
                        class="inline-flex items-center gap-2 rounded-lg border px-5 py-2.5 text-sm font-semibold transition hover:border-indigo-500/50 hover:text-indigo-700 dark:hover:text-indigo-300"
                    >
                        {{ t('Compare automation plans') }}
                        <ArrowRight class="size-4" />
                    </Link>
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="channel in channels"
                        :key="channel.name"
                        class="rounded-2xl border bg-card p-5 transition hover:border-indigo-500/50 hover:shadow-lg hover:shadow-indigo-950/5"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex size-9 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600"
                            >
                                <component :is="channel.icon" class="size-4" />
                            </span>
                            <h3 class="font-semibold">{{ channel.name }}</h3>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                            {{ channel.description }}
                        </p>
                    </article>

                    <article
                        class="flex flex-col justify-between rounded-2xl border border-indigo-500/30 bg-gradient-to-br from-indigo-600 to-violet-700 p-5 text-white"
                    >
                        <div>
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex size-9 items-center justify-center rounded-lg bg-white/15"
                                >
                                    <Inbox class="size-4" />
                                </span>
                                <h3 class="font-semibold">
                                    {{ t('One shared inbox') }}
                                </h3>
                            </div>
                            <p class="mt-3 text-sm text-indigo-100">
                                {{
                                    t(
                                        'Every WhatsApp, Instagram, Facebook, X and email reply in a single queue — assign, answer and clear.',
                                    )
                                }}
                            </p>
                        </div>
                        <p class="mt-4 text-xs font-medium text-indigo-100">
                            {{
                                t('All five channels in the all-tools bundle')
                            }}
                        </p>
                    </article>
                </div>
            </section>

            <!-- Widgets + analytics split -->
            <section class="border-y bg-muted/40">
                <div
                    class="mx-auto grid w-full max-w-6xl gap-10 px-6 py-20 lg:grid-cols-2"
                >
                    <div class="rounded-2xl border bg-card p-8">
                        <span
                            class="flex size-11 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600"
                        >
                            <Blocks class="size-5" />
                        </span>
                        <h2 class="mt-5 text-2xl font-semibold tracking-tight">
                            {{ t('Widgets for the site you already have') }}
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                            {{
                                t(
                                    'Not ready to move your whole site? Add one script line to WordPress, Webflow, Shopify or plain HTML and manage the widget here — no redeploying when you change the text.',
                                )
                            }}
                        </p>

                        <div class="mt-6 flex flex-wrap gap-2">
                            <span
                                v-for="name in widgetNames"
                                :key="name"
                                class="rounded-full border bg-background px-3 py-1 text-xs font-medium text-muted-foreground"
                            >
                                {{ name }}
                            </span>
                        </div>

                        <p
                            class="mt-6 rounded-xl bg-[#0B1020] px-4 py-3 font-mono text-xs break-all text-slate-300"
                        >
                            &lt;script src="…/widgets/embed/your-key.js"&gt;&lt;/script&gt;
                        </p>
                    </div>

                    <div class="rounded-2xl border bg-card p-8">
                        <span
                            class="flex size-11 items-center justify-center rounded-xl bg-indigo-500/10 text-indigo-600"
                        >
                            <BarChart3 class="size-5" />
                        </span>
                        <h2 class="mt-5 text-2xl font-semibold tracking-tight">
                            {{ t('Stop guessing what to post next') }}
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                            {{
                                t(
                                    'Every link, page and short URL is measured. See which profile sends traffic, which link wins the click and how this week compares to last.',
                                )
                            }}
                        </p>

                        <div class="mt-6 space-y-4">
                            <div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium">{{
                                        t('My portfolio')
                                    }}</span>
                                    <span class="text-muted-foreground">{{
                                        t('482 clicks')
                                    }}</span>
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-muted">
                                    <div class="h-full w-[86%] rounded-full bg-indigo-500" />
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium">{{
                                        t("Tonight's menu")
                                    }}</span>
                                    <span class="text-muted-foreground">{{
                                        t('317 clicks')
                                    }}</span>
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-muted">
                                    <div class="h-full w-[57%] rounded-full bg-indigo-500/80" />
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-medium">{{
                                        t('Newsletter')
                                    }}</span>
                                    <span class="text-muted-foreground">{{
                                        t('129 clicks')
                                    }}</span>
                                </div>
                                <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-muted">
                                    <div class="h-full w-[23%] rounded-full bg-indigo-500/60" />
                                </div>
                            </div>
                        </div>

                        <p class="mt-6 flex items-center gap-2 text-xs text-muted-foreground">
                            <MousePointerClick class="size-3.5" />
                            {{
                                t(
                                    'Your own visits are never counted, so the numbers stay honest.',
                                )
                            }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Steps -->
            <section class="mx-auto w-full max-w-6xl px-6 py-20">
                <div class="max-w-2xl">
                    <p
                        class="text-xs font-semibold tracking-[0.18em] text-indigo-600 uppercase dark:text-indigo-400"
                    >
                        {{ t('Three steps') }}
                    </p>
                    <h2 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">
                        {{ t('Live before your coffee gets cold') }}
                    </h2>
                </div>

                <ol class="mt-10 grid gap-5 md:grid-cols-3">
                    <li
                        v-for="(step, index) in steps"
                        :key="step.title"
                        class="relative rounded-2xl border bg-card p-6"
                    >
                        <span
                            class="flex size-9 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white"
                        >
                            {{ index + 1 }}
                        </span>
                        <h3 class="mt-4 font-semibold">{{ step.title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                            {{ step.description }}
                        </p>
                    </li>
                </ol>
            </section>

            <!-- Pricing teaser -->
            <section id="plans" class="border-y bg-muted/40 scroll-mt-24">
                <div class="mx-auto w-full max-w-6xl px-6 py-20">
                    <div class="mx-auto max-w-2xl text-center">
                        <p
                            class="text-xs font-semibold tracking-[0.18em] text-indigo-600 uppercase dark:text-indigo-400"
                        >
                            {{ t('Simple pricing') }}
                        </p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">
                            {{ t('Start free. Upgrade when it pays for itself.') }}
                        </h2>
                        <p class="mt-4 text-lg text-muted-foreground">
                            {{
                                t(
                                    'Three plans only — Starter, Plus and Pro. Yearly billing saves two months, and both paid plans begin with a 7-day free trial.',
                                )
                            }}
                        </p>
                    </div>

                    <div class="mt-10 grid gap-5 md:grid-cols-3">
                        <div class="flex flex-col rounded-2xl border bg-card p-7">
                            <h3 class="text-lg font-semibold">
                                {{ t('Starter') }}
                            </h3>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ t('Everything you need to launch') }}
                            </p>
                            <p class="mt-4 flex items-baseline gap-1">
                                <span class="text-3xl font-semibold">$0</span>
                                <span class="text-sm text-muted-foreground">{{
                                    t('free forever')
                                }}</span>
                            </p>
                            <ul class="mt-5 flex-1 space-y-2 text-sm">
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{ t('Bio page with 5 links') }}
                                </li>
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{ t('One restaurant with QR ordering') }}
                                </li>
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{ t('Short links, QR codes and résumés') }}
                                </li>
                            </ul>
                            <Link
                                href="/register"
                                class="mt-6 inline-flex items-center justify-center rounded-lg border px-5 py-2.5 text-sm font-semibold transition hover:border-indigo-500/50"
                            >
                                {{ t('Start free') }}
                            </Link>
                        </div>

                        <div
                            class="relative flex flex-col rounded-2xl border border-indigo-500/50 bg-card p-7 shadow-xl shadow-indigo-950/5"
                        >
                            <span
                                class="absolute -top-3 left-7 rounded-full bg-indigo-600 px-2.5 py-0.5 text-[10px] font-semibold tracking-wide text-white uppercase"
                            >
                                {{ t('Most popular') }}
                            </span>
                            <h3 class="text-lg font-semibold">
                                {{ t('Plus') }}
                            </h3>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ t('For creators and growing restaurants') }}
                            </p>
                            <p class="mt-4 flex items-baseline gap-1">
                                <span class="text-3xl font-semibold">$7.99</span>
                                <span class="text-sm text-muted-foreground">{{
                                    t('/ month')
                                }}</span>
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    t('or $79.99 a year · 7-day free trial')
                                }}
                            </p>
                            <ul class="mt-5 flex-1 space-y-2 text-sm">
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{ t('Unlimited links and your own domain') }}
                                </li>
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{
                                        t('Three restaurants with kitchen display')
                                    }}
                                </li>
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{ t('Analytics, exports and no branding') }}
                                </li>
                            </ul>
                            <Link
                                href="/pricing"
                                class="mt-6 inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-500"
                            >
                                {{ t('Start 7-day free trial') }}
                            </Link>
                        </div>

                        <div class="flex flex-col rounded-2xl border bg-card p-7">
                            <h3 class="text-lg font-semibold">
                                {{ t('Pro') }}
                            </h3>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ t('For teams running every channel') }}
                            </p>
                            <p class="mt-4 flex items-baseline gap-1">
                                <span class="text-3xl font-semibold">$16.99</span>
                                <span class="text-sm text-muted-foreground">{{
                                    t('/ month')
                                }}</span>
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    t('or $169.99 a year · 7-day free trial')
                                }}
                            </p>
                            <ul class="mt-5 flex-1 space-y-2 text-sm">
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{ t('Everything in Plus') }}
                                </li>
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{ t('All five automation channels') }}
                                </li>
                                <li class="flex items-start gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                                    {{
                                        t(
                                            'Unlimited restaurants, POS API and webhooks',
                                        )
                                    }}
                                </li>
                            </ul>
                            <Link
                                href="/pricing"
                                class="mt-6 inline-flex items-center justify-center rounded-lg border px-5 py-2.5 text-sm font-semibold transition hover:border-indigo-500/50"
                            >
                                {{ t('See Pro pricing') }}
                            </Link>
                        </div>
                    </div>

                    <p class="mt-8 text-center text-sm text-muted-foreground">
                        {{ t('Have a coupon? Apply the code on the') }}
                        <Link
                            href="/pricing"
                            class="font-medium text-indigo-600 underline-offset-4 hover:underline dark:text-indigo-400"
                        >
                            {{ t('pricing page') }}
                        </Link>
                        {{ t('before checkout.') }}
                    </p>
                </div>
            </section>

            <!-- FAQs -->
            <section class="mx-auto w-full max-w-3xl px-6 py-20">
                <div class="text-center">
                    <h2 class="text-3xl font-semibold tracking-tight sm:text-4xl">
                        {{ t('Questions, answered') }}
                    </h2>
                    <p class="mt-4 text-muted-foreground">
                        {{ t('Still unsure? Read the') }}
                        <Link
                            href="/docs"
                            class="font-medium text-indigo-600 underline-offset-4 hover:underline dark:text-indigo-400"
                        >
                            {{ t('documentation') }}
                        </Link>
                        {{ t('or ask us directly.') }}
                    </p>
                </div>

                <div class="mt-10 divide-y rounded-2xl border bg-card">
                    <details
                        v-for="faq in faqs"
                        :key="faq.question"
                        class="group px-6 py-4"
                    >
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold marker:hidden"
                        >
                            {{ faq.question }}
                            <span
                                class="flex size-6 shrink-0 items-center justify-center rounded-full border text-muted-foreground transition group-open:rotate-45"
                            >
                                +
                            </span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                            {{ faq.answer }}
                        </p>
                    </details>
                </div>
            </section>

            <!-- Final CTA -->
            <section class="mx-auto w-full max-w-6xl px-6 pb-20">
                <div
                    class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-800 px-8 py-14 text-center text-white shadow-2xl shadow-indigo-900/20 sm:px-16"
                >
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0"
                    >
                        <div
                            class="absolute -top-24 left-1/2 size-[26rem] -translate-x-1/2 rounded-full bg-white/10 blur-3xl"
                        />
                    </div>

                    <div class="relative">
                        <div
                            class="mx-auto flex w-fit items-center gap-1 rounded-full bg-white/15 px-3 py-1 text-xs font-medium"
                        >
                            <Star class="size-3.5" />
                            {{ t('Free plan forever') }}
                            <span class="mx-1 opacity-40">·</span>
                            {{ t('No card required') }}
                        </div>
                        <h2
                            class="mx-auto mt-5 max-w-2xl text-3xl font-semibold tracking-tight text-balance sm:text-4xl"
                        >
                            {{
                                t(
                                    'One link in your bio. A whole business behind it.',
                                )
                            }}
                        </h2>
                        <p class="mx-auto mt-4 max-w-xl text-indigo-100">
                            {{
                                t(
                                    'Build the page, publish the menu, answer the messages and watch the numbers — all from one account.',
                                )
                            }}
                        </p>

                        <div class="mt-8 flex flex-wrap justify-center gap-3">
                            <Link
                                v-if="$page.props.auth.user"
                                :href="dashboard()"
                                class="inline-flex items-center gap-2 rounded-lg bg-white px-6 py-3 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50"
                            >
                                {{ t('Open my dashboard') }}
                                <ArrowRight class="size-4" />
                            </Link>
                            <Link
                                v-else
                                :href="register()"
                                class="inline-flex items-center gap-2 rounded-lg bg-white px-6 py-3 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50"
                            >
                                {{ t('Create your free page') }}
                                <ArrowRight class="size-4" />
                            </Link>
                            <Link
                                href="/pricing"
                                class="inline-flex items-center gap-2 rounded-lg border border-white/40 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/10"
                            >
                                {{ t('Compare plans') }}
                            </Link>
                        </div>

                        <p
                            class="mt-6 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-xs text-indigo-200"
                        >
                            <span class="flex items-center gap-1">
                                <ShieldCheck class="size-3.5" />
                                {{ t('Secure checkout') }}
                            </span>
                            <span class="flex items-center gap-1">
                                <CalendarCheck class="size-3.5" />
                                {{ t('Cancel or pause anytime') }}
                            </span>
                            <span class="flex items-center gap-1">
                                <Globe class="size-3.5" />
                                {{ t('Your own domain on Plus and Pro') }}
                            </span>
                        </p>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t">
            <div
                class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-6 text-sm text-muted-foreground"
            >
                <div>
                    <p>© {{ year }} {{ $page.props.name }}</p>
                    <p
                        v-if="$page.props.settings.footer_text"
                        class="text-xs"
                    >
                        {{ t($page.props.settings.footer_text) }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-4">
                    <a
                        v-if="$page.props.settings.support_email"
                        :href="
                            'mailto:' +
                            ($page.props.settings.support_email ?? '')
                        "
                        class="transition hover:text-foreground"
                    >
                        {{ t('Contact') }}
                    </a>
                    <Link
                        href="/leaderboard"
                        class="transition hover:text-foreground"
                    >
                        {{ t('Leaderboard') }}
                    </Link>
                    <Link href="/docs" class="transition hover:text-foreground">
                        {{ t('Docs') }}
                    </Link>
                    <Link
                        href="/developers"
                        class="transition hover:text-foreground"
                    >
                        {{ t('Developers') }}
                    </Link>
                    <Link href="/pricing" class="transition hover:text-foreground">
                        {{ t('Pricing') }}
                    </Link>
                    <Link href="/refunds" class="transition hover:text-foreground">
                        {{ t('Refunds') }}
                    </Link>
                    <Link href="/terms" class="transition hover:text-foreground">
                        {{ t('Terms') }}
                    </Link>
                    <Link href="/privacy" class="transition hover:text-foreground">
                        {{ t('Privacy') }}
                    </Link>
                </div>
            </div>
        </footer>
    </div>
</template>

<style scoped>
@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

@keyframes drift {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

.rise {
    animation: rise 0.7s cubic-bezier(0.2, 0.65, 0.3, 1) both;
}

.drift {
    animation: drift 8s ease-in-out infinite;
}

@media (prefers-reduced-motion: reduce) {
    .rise,
    .drift {
        animation: none;
    }
}
</style>
