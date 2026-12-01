<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    BadgeCheck,
    Check,
    CreditCard,
    Sparkles,
    TicketPercent,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import PublicHeader from '@/components/PublicHeader.vue';
import { useI18n } from '@/lib/i18n';

type Rate = {
    list: number;
    discount: number;
    total: number;
};

type PricingPlan = {
    id: number;
    name: string;
    type: string;
    plan_type: string;
    tool: string | null;
    tool_label: string | null;
    is_tool: boolean;
    is_bundle: boolean;
    is_subscribed: boolean;
    price: string;
    numeric_price: number;
    yearly_price: string | null;
    currency: string;
    features: string[];
    is_free: boolean;
    has_custom_domain: boolean;
    has_analytics: boolean;
    has_all_tools: boolean;
    max_links: number | null;
    max_restaurants: number | null;
    duration_days: number | null;
    duration_label: string;
    trial_days: number;
    can_trial: boolean;
    yearly_savings: number;
    rates: { monthly: Rate; yearly: Rate };
};

type Cycle = 'monthly' | 'yearly';

type CouponNotice = {
    code: string;
    valid: boolean;
    label: string | null;
    message: string;
};

const props = defineProps<{
    plans: PricingPlan[];
    cycle: Cycle;
    coupon: CouponNotice | null;
    trialUsed: boolean;
    paypalConfigured: boolean;
    paymentProviders: Record<string, string>;
    paymentsEnabled: boolean;
    currentPlanId: number | null;
    subscribedTools: string[];
    hasBundle: boolean;
}>();

const { t } = useI18n();

const year = new Date().getFullYear();
const billingCycle = ref<Cycle>(props.cycle);
const codeInput = ref(props.coupon?.code ?? '');
const buying = ref<number | null>(null);
const trialing = ref<number | null>(null);
const provider = ref<string>(Object.keys(props.paymentProviders)[0] ?? '');

const sitePlans = computed(() =>
    props.plans.filter((plan) => !plan.is_tool && !plan.is_bundle),
);

const checkoutReady = computed(
    () =>
        props.paymentsEnabled &&
        Object.keys(props.paymentProviders).length > 0,
);

const trialAvailable = computed(() => !props.trialUsed);

const maxYearlySaving = computed(() =>
    Math.max(0, ...sitePlans.value.map((plan) => plan.yearly_savings)),
);

function money(value: number): string {
    return `$${value.toFixed(2)}`;
}

function rate(plan: PricingPlan): Rate {
    return plan.rates[billingCycle.value];
}

function periodLabel(): string {
    return billingCycle.value === 'yearly' ? t('/year') : t('/month');
}

function cardHighlight(plan: PricingPlan): boolean {
    return plan.plan_type === 'pro';
}

function cardBadge(plan: PricingPlan): string | null {
    if (plan.id === props.currentPlanId) {
        return t('Current plan');
    }

    if (plan.plan_type === 'pro') {
        return t('Most popular');
    }

    if (plan.has_all_tools) {
        return t('Everything included');
    }

    return null;
}

function applyCoupon(): void {
    const code = codeInput.value.trim();

    if (!code) {
        return;
    }

    router.get(
        '/pricing',
        { code, cycle: billingCycle.value },
        { preserveScroll: true, preserveState: true },
    );
}

function clearCoupon(): void {
    codeInput.value = '';

    router.get(
        '/pricing',
        { cycle: billingCycle.value },
        { preserveScroll: true, preserveState: true },
    );
}

function buy(plan: PricingPlan): void {
    buying.value = plan.id;

    router.post(
        '/purchase',
        {
            plan_id: plan.id,
            cycle: billingCycle.value,
            code: props.coupon?.valid ? props.coupon.code : null,
            provider: provider.value || null,
        },
        { onFinish: () => (buying.value = null) },
    );
}

function startTrial(plan: PricingPlan): void {
    trialing.value = plan.id;

    router.post(
        `/purchase/trial/${plan.id}`,
        {},
        { onFinish: () => (trialing.value = null) },
    );
}

function buyLabel(plan: PricingPlan): string {
    if (buying.value === plan.id) {
        return t('Redirecting…');
    }

    if (!checkoutReady.value) {
        return t('Checkout paused');
    }

    return rate(plan).total <= 0
        ? t('Claim with coupon')
        : t('Subscribe now');
}

function buyDisabled(plan: PricingPlan): boolean {
    return (
        buying.value === plan.id ||
        plan.id === props.currentPlanId ||
        (rate(plan).total > 0 && !checkoutReady.value)
    );
}

function trialLabel(plan: PricingPlan): string {
    if (trialing.value === plan.id) {
        return t('Starting…');
    }

    return t('Start :days-day free trial', { days: plan.trial_days });
}
</script>

<template>
    <Head :title="'Pricing — ' + $page.props.name" />

    <div class="min-h-screen bg-background text-foreground">
        <PublicHeader />

        <main class="mx-auto w-full max-w-6xl px-6 py-12">
            <div class="mx-auto max-w-3xl text-center">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-indigo-500/25 bg-indigo-500/5 px-3 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300"
                >
                    <Sparkles class="size-3.5" />
                    {{ t('Three plans. No hidden add-ons.') }}
                </span>
                <h1 class="mt-5 text-4xl font-semibold tracking-tight text-balance">
                    {{ t('Start free. Upgrade when it pays for itself.') }}
                </h1>
                <p class="mt-4 text-lg text-muted-foreground">
                    {{
                        t(
                            'Every plan includes the bio page, short links, QR menus and the restaurant tools. Pick the limits you need — and try the paid plans free for a week.',
                        )
                    }}
                </p>

                <div class="mt-8 flex flex-col items-center gap-4">
                    <div
                        class="inline-flex items-center rounded-full border bg-muted/60 p-1 text-sm font-medium"
                    >
                        <button
                            type="button"
                            class="rounded-full px-4 py-1.5 transition"
                            :class="
                                billingCycle === 'monthly'
                                    ? 'bg-background text-foreground shadow-sm'
                                    : 'text-muted-foreground'
                            "
                            @click="billingCycle = 'monthly'"
                        >
                            {{ t('Monthly') }}
                        </button>
                        <button
                            type="button"
                            class="flex items-center gap-1.5 rounded-full px-4 py-1.5 transition"
                            :class="
                                billingCycle === 'yearly'
                                    ? 'bg-background text-foreground shadow-sm'
                                    : 'text-muted-foreground'
                            "
                            @click="billingCycle = 'yearly'"
                        >
                            {{ t('Yearly') }}
                            <span
                                v-if="maxYearlySaving > 0"
                                class="rounded-full bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-400"
                            >
                                {{
                                    t('Save :percent%', {
                                        percent: maxYearlySaving,
                                    })
                                }}
                            </span>
                        </button>
                    </div>

                    <p
                        v-if="!props.paymentsEnabled"
                        class="w-full max-w-xl rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm"
                    >
                        {{
                            t(
                                'Checkout is temporarily paused. Your existing subscriptions stay active.',
                            )
                        }}
                    </p>
                    <p
                        v-else-if="!checkoutReady"
                        class="w-full max-w-xl rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm"
                    >
                        {{
                            t(
                                'Checkout is not configured yet. Ask the site administrator to add PayPal, Stripe or Square credentials in the admin settings.',
                            )
                        }}
                    </p>
                </div>
            </div>

            <!-- Coupon -->
            <div class="mx-auto mt-8 max-w-xl">
                <div
                    class="flex flex-col gap-2 rounded-xl border bg-card p-3 sm:flex-row sm:items-center"
                >
                    <div class="relative flex-1">
                        <TicketPercent
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            v-model="codeInput"
                            type="text"
                            :placeholder="t('Coupon code')"
                            class="w-full rounded-lg border bg-background py-2 pr-3 pl-9 text-sm uppercase placeholder:normal-case focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                            @keyup.enter="applyCoupon"
                        />
                    </div>
                    <div class="flex gap-2">
                        <Button
                            variant="outline"
                            class="sm:w-auto"
                            :disabled="!codeInput.trim()"
                            @click="applyCoupon"
                        >
                            {{ t('Apply') }}
                        </Button>
                        <Button
                            v-if="props.coupon?.valid"
                            variant="ghost"
                            @click="clearCoupon"
                        >
                            {{ t('Remove') }}
                        </Button>
                    </div>
                </div>

                <p
                    v-if="props.coupon"
                    class="mt-2 flex items-center gap-1.5 text-sm"
                    :class="
                        props.coupon.valid
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-destructive'
                    "
                >
                    <BadgeCheck v-if="props.coupon.valid" class="size-4" />
                    {{ props.coupon.message }}
                </p>
            </div>

            <!-- Payment method -->
            <div
                v-if="Object.keys(props.paymentProviders).length > 1 && checkoutReady"
                class="mx-auto mt-6 flex max-w-xl flex-wrap items-center justify-center gap-2"
            >
                <span class="text-xs text-muted-foreground">{{ t('Pay with') }}</span>
                <button
                    v-for="(label, key) in props.paymentProviders"
                    :key="key"
                    type="button"
                    class="rounded-full border px-4 py-1.5 text-sm transition"
                    :class="
                        provider === key
                            ? 'border-indigo-500 bg-indigo-500/10 text-foreground'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="provider = key"
                >
                    {{ label }}
                </button>
            </div>

            <!-- Plans -->
            <section class="mt-10 grid gap-5 lg:grid-cols-3">
                <article
                    v-for="plan in sitePlans"
                    :key="plan.id"
                    class="relative flex flex-col rounded-2xl border bg-card p-7"
                    :class="
                        cardHighlight(plan)
                            ? 'border-indigo-500/60 shadow-xl shadow-indigo-950/5 ring-1 ring-indigo-500/40'
                            : 'hover:border-indigo-500/40'
                    "
                >
                    <span
                        v-if="cardBadge(plan)"
                        class="absolute -top-3 left-7 rounded-full px-2.5 py-0.5 text-[10px] font-semibold tracking-wide uppercase"
                        :class="
                            plan.id === props.currentPlanId
                                ? 'bg-emerald-600 text-white'
                                : 'bg-indigo-600 text-white'
                        "
                    >
                        {{ cardBadge(plan) }}
                    </span>

                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-xl font-semibold">{{ plan.name }}</h2>
                        <Badge v-if="plan.has_all_tools" variant="secondary">
                            {{ t('All tools') }}
                        </Badge>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{
                            plan.plan_type === 'free'
                                ? t('Everything you need to launch')
                                : plan.plan_type === 'pro'
                                  ? t('For creators and growing restaurants')
                                  : t('For teams running every channel')
                        }}
                    </p>

                    <div class="mt-6">
                        <div class="flex items-end gap-2">
                            <p class="text-4xl font-semibold tracking-tight">
                                {{ money(rate(plan).total) }}
                            </p>
                            <p
                                v-if="!plan.is_free"
                                class="pb-1 text-sm text-muted-foreground"
                            >
                                {{ periodLabel() }}
                            </p>
                        </div>

                        <p
                            v-if="plan.is_free"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ t('Free forever, no card needed') }}
                        </p>
                        <p
                            v-else-if="rate(plan).discount > 0"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            <s>{{ money(rate(plan).list) }}</s>
                            ·
                            {{
                                t('you save :amount', {
                                    amount: money(rate(plan).discount),
                                })
                            }}
                        </p>
                        <p
                            v-else-if="
                                billingCycle === 'yearly' && plan.yearly_savings > 0
                            "
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{
                                t('Save :percent% versus monthly', {
                                    percent: plan.yearly_savings,
                                })
                            }}
                        </p>
                        <p v-else class="mt-1 text-sm text-muted-foreground">
                            {{ t('Billed every month') }}
                        </p>

                        <p
                            v-if="!plan.is_free"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            {{
                                plan.trial_days
                                    ? t(
                                          ':days-day free trial · cancel anytime',
                                          { days: plan.trial_days },
                                      )
                                    : t('No trial on this plan')
                            }}
                        </p>
                    </div>

                    <ul class="mt-6 flex-1 space-y-2.5 text-sm">
                        <li
                            v-for="feature in plan.features"
                            :key="feature"
                            class="flex items-start gap-2"
                        >
                            <Check
                                class="mt-0.5 size-4 shrink-0 text-indigo-600"
                            />
                            <span class="text-muted-foreground">{{
                                t(feature)
                            }}</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                            <span class="text-muted-foreground">
                                {{
                                    plan.max_links === null
                                        ? t('Unlimited links')
                                        : t(':count links', {
                                              count: plan.max_links,
                                          })
                                }}
                                ·
                                {{
                                    plan.max_restaurants === null
                                        ? t('unlimited restaurants')
                                        : plan.max_restaurants === 1
                                          ? t('1 restaurant')
                                          : t(':count restaurants', {
                                                count: plan.max_restaurants,
                                            })
                                }}
                            </span>
                        </li>
                        <li class="flex items-start gap-2">
                            <Check class="mt-0.5 size-4 shrink-0 text-indigo-600" />
                            <span class="text-muted-foreground">
                                {{
                                    plan.is_free
                                        ? t('Shared OneNetly address')
                                        : t('Your own domain with SSL')
                                }}
                            </span>
                        </li>
                    </ul>

                    <div class="mt-7 space-y-2">
                        <template v-if="plan.is_free">
                            <Button class="w-full" variant="outline" as-child>
                                <Link href="/register">
                                    {{ t('Start free') }}
                                    <ArrowRight class="size-4" />
                                </Link>
                            </Button>
                        </template>
                        <template v-else-if="plan.id === props.currentPlanId">
                            <Button class="w-full" variant="outline" disabled>
                                <BadgeCheck class="size-4" />
                                {{ t('Your current plan') }}
                            </Button>
                        </template>
                        <template v-else>
                            <Button
                                v-if="plan.can_trial && trialAvailable"
                                class="w-full"
                                :disabled="trialing === plan.id"
                                @click="startTrial(plan)"
                            >
                                <Sparkles class="size-4" />
                                {{ trialLabel(plan) }}
                            </Button>
                            <Button
                                class="w-full"
                                :variant="plan.can_trial ? 'outline' : 'default'"
                                :disabled="buyDisabled(plan)"
                                @click="buy(plan)"
                            >
                                <CreditCard class="size-4" />
                                {{ buyLabel(plan) }}
                            </Button>
                        </template>
                    </div>
                </article>
            </section>

            <div
                class="mx-auto mt-10 grid max-w-4xl gap-4 rounded-2xl border bg-muted/40 p-6 text-sm text-muted-foreground sm:grid-cols-3"
            >
                <p>
                    <span class="block font-semibold text-foreground">
                        {{ t('Prices in USD') }}
                    </span>
                    {{
                        t(
                            'Yearly billing is two months cheaper than paying monthly.',
                        )
                    }}
                </p>
                <p>
                    <span class="block font-semibold text-foreground">
                        {{ t('Keep your work') }}
                    </span>
                    {{
                        t(
                            'If a plan expires, your pages, links and menus stay in your account.',
                        )
                    }}
                </p>
                <p>
                    <span class="block font-semibold text-foreground">
                        {{ t('Upgrade any time') }}
                    </span>
                    {{
                        t(
                            'Move to a higher plan whenever you need more rooms, tools or analytics.',
                        )
                    }}
                </p>
            </div>
        </main>

        <footer class="mt-8 border-t pt-6">
            <div
                class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-6 py-4 text-sm text-muted-foreground"
            >
                <div>
                    <p>© {{ year }} {{ $page.props.name }}</p>
                    <p v-if="$page.props.settings.footer_text" class="text-xs">
                        {{ t($page.props.settings.footer_text) }}
                    </p>
                </div>
                <div class="flex gap-4">
                    <Link href="/docs" class="transition hover:text-foreground"
                        >{{ t('Docs') }}</Link
                    >
                    <Link
                        href="/developers"
                        class="transition hover:text-foreground"
                        >{{ t('Developers') }}</Link
                    >
                    <Link href="/refunds" class="transition hover:text-foreground"
                        >{{ t('Refunds') }}</Link
                    >
                    <Link href="/terms" class="transition hover:text-foreground"
                        >{{ t('Terms') }}</Link
                    >
                    <Link href="/privacy" class="transition hover:text-foreground"
                        >{{ t('Privacy') }}</Link
                    >
                </div>
            </div>
        </footer>
    </div>
</template>
