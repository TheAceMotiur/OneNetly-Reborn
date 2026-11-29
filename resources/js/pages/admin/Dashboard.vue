<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    CircleDollarSign,
    Globe,
    Link2,
    MousePointerClick,
    Receipt,
    ShieldCheck,
    Sparkles,
    UserCheck,
    UserPlus,
    Users,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes/admin';
import { index as profilesIndex } from '@/routes/admin/profiles';
import { index as purchasesIndex } from '@/routes/admin/purchases';
import { index as usersIndex } from '@/routes/admin/users';

type AdminUser = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    email_verified_at: string | null;
    created_at: string;
};

type AdminProfile = {
    id: number;
    username: string;
    display_name: string | null;
    is_published: boolean;
    links_count: number;
    links_sum_clicks: number | null;
    user: {
        id: number;
        name: string;
    };
};

defineProps<{
    ai: {
        requests: number;
        failures: number;
        cost: number;
        tokens: number;
        month_spend: number;
        budget: number;
        budget_exceeded: boolean;
        by_feature: { feature: string; requests: number; failures: number }[];
        by_provider: { provider: string; requests: number; cost: number }[];
        top_users: { name: string; email: string | null; requests: number }[];
    };
    stats: {
        totalUsers: number;
        verifiedUsers: number;
        adminUsers: number;
        newUsersThisWeek: number;
        totalProfiles: number;
        publishedProfiles: number;
        totalLinks: number;
        clicksThisWeek: number;
        activeSubscribers: number;
        newSubscriptionsThisWeek: number;
        expiringSubscriptions: number;
    };
    revenue: { currency: string; total: number }[];
    attention: {
        pendingPurchases: number;
        unverifiedUsers: number;
        unpublishedPages: number;
    };
    recentPurchases: {
        id: number;
        customer: string;
        email: string | null;
        plan: string;
        amount: string;
        status: string;
        status_class: string;
        created_at: string | null;
    }[];
    recentUsers: AdminUser[];
    topProfiles: AdminProfile[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Admin',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Admin" />

    <div
        class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4"
    >
        <Heading
            title="Admin panel"
            description="Overview of the accounts registered in this application"
        />

        <div class="grid auto-rows-min gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >Total users</CardTitle
                    >
                    <Users class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ stats.totalUsers }}</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium">Verified</CardTitle>
                    <UserCheck class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">
                        {{ stats.verifiedUsers }}
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >Administrators</CardTitle
                    >
                    <ShieldCheck class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ stats.adminUsers }}</p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >New this week</CardTitle
                    >
                    <UserPlus class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">
                        {{ stats.newUsersThisWeek }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium">Bio pages</CardTitle>
                    <Globe class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">
                        {{ stats.totalProfiles }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ stats.publishedProfiles }} published
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium">Links</CardTitle>
                    <Link2 class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ stats.totalLinks }}</p>
                    <p class="text-xs text-muted-foreground">
                        Across all pages
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium">Clicks</CardTitle>
                    <MousePointerClick class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">
                        {{ stats.clicksThisWeek }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        In the last 7 days
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >Subscribers</CardTitle
                    >
                    <UserCheck class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">
                        {{ stats.activeSubscribers }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Paid plans active right now
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >AI requests · 30 days</CardTitle
                    >
                    <Sparkles class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent class="space-y-1">
                    <p class="text-2xl font-semibold">
                        {{ ai.requests }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ ai.failures }} failed ·
                        {{ ai.tokens.toLocaleString() }} tokens
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >AI spend · this month</CardTitle
                    >
                    <CircleDollarSign class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent class="space-y-1">
                    <p class="text-2xl font-semibold tabular-nums">
                        ${{ ai.month_spend.toFixed(2) }}
                    </p>
                    <p
                        class="text-xs"
                        :class="
                            ai.budget_exceeded
                                ? 'text-destructive'
                                : 'text-muted-foreground'
                        "
                    >
                        {{
                            ai.budget > 0
                                ? `of $${ai.budget.toFixed(2)} budget`
                                : 'No budget ceiling'
                        }}
                    </p>
                </CardContent>
            </Card>
            <Card class="md:col-span-2">
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >AI by feature</CardTitle
                    >
                    <Sparkles class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent class="space-y-1">
                    <p
                        v-if="ai.by_feature.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        No AI requests yet.
                    </p>
                    <div
                        v-for="row in ai.by_feature"
                        :key="row.feature"
                        class="flex items-center justify-between gap-2 text-sm"
                    >
                        <span class="capitalize">
                            {{ row.feature.replaceAll('_', ' ') }}
                        </span>
                        <span class="text-muted-foreground tabular-nums">
                            {{ row.requests }}
                            <span
                                v-if="row.failures > 0"
                                class="text-destructive"
                            >
                                · {{ row.failures }} failed
                            </span>
                        </span>
                    </div>
                    <div
                        v-for="row in ai.by_provider"
                        :key="row.provider"
                        class="flex items-center justify-between gap-2 border-t pt-1 text-xs text-muted-foreground"
                    >
                        <span class="capitalize">{{ row.provider }}</span>
                        <span class="tabular-nums">
                            {{ row.requests }} · ${{ row.cost.toFixed(2) }}
                        </span>
                    </div>
                    <div
                        v-if="ai.top_users.length > 0"
                        class="space-y-1 border-t pt-2"
                    >
                        <p class="text-xs font-medium">Top workspaces</p>
                        <div
                            v-for="user in ai.top_users"
                            :key="user.email ?? user.name"
                            class="flex items-center justify-between gap-2 text-xs text-muted-foreground"
                        >
                            <span class="truncate">{{ user.name }}</span>
                            <span class="tabular-nums">{{
                                user.requests
                            }}</span>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >Revenue · 30 days</CardTitle
                    >
                    <CircleDollarSign class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent class="space-y-1">
                    <p
                        v-for="entry in revenue"
                        :key="entry.currency"
                        class="text-2xl font-semibold tabular-nums"
                    >
                        {{
                            entry.total.toLocaleString(undefined, {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2,
                            })
                        }}
                        <span class="text-sm font-normal text-muted-foreground">
                            {{ entry.currency }}
                        </span>
                    </p>
                    <p
                        v-if="revenue.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No completed payments yet.
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >New subscriptions</CardTitle
                    >
                    <Receipt class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">
                        {{ stats.newSubscriptionsThisWeek }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Completed payments this week
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >Expiring soon</CardTitle
                    >
                    <CalendarClock class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">
                        {{ stats.expiringSubscriptions }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Plans ending in the next 7 days
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle class="text-sm font-medium"
                        >Needs attention</CardTitle
                    >
                    <ShieldCheck class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent class="space-y-1 text-xs text-muted-foreground">
                    <Link
                        :href="purchasesIndex()"
                        class="flex items-center justify-between gap-3 rounded px-1 py-0.5 hover:bg-muted"
                    >
                        <span>Pending payments</span>
                        <span
                            class="font-semibold text-foreground tabular-nums"
                        >
                            {{ attention.pendingPurchases }}
                        </span>
                    </Link>
                    <Link
                        :href="usersIndex()"
                        class="flex items-center justify-between gap-3 rounded px-1 py-0.5 hover:bg-muted"
                    >
                        <span>Unverified accounts</span>
                        <span
                            class="font-semibold text-foreground tabular-nums"
                        >
                            {{ attention.unverifiedUsers }}
                        </span>
                    </Link>
                    <Link
                        :href="profilesIndex()"
                        class="flex items-center justify-between gap-3 rounded px-1 py-0.5 hover:bg-muted"
                    >
                        <span>Hidden pages</span>
                        <span
                            class="font-semibold text-foreground tabular-nums"
                        >
                            {{ attention.unpublishedPages }}
                        </span>
                    </Link>
                </CardContent>
            </Card>
        </div>

        <div
            class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <div
                class="flex items-center justify-between border-b border-sidebar-border/70 px-4 py-3 dark:border-sidebar-border"
            >
                <h2 class="text-sm font-medium">Top pages</h2>
                <Link
                    :href="profilesIndex()"
                    class="text-sm text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                >
                    Manage pages
                </Link>
            </div>

            <table class="w-full text-sm">
                <thead
                    class="text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Page</th>
                        <th class="px-4 py-2 font-medium">Owner</th>
                        <th class="px-4 py-2 font-medium">Links</th>
                        <th class="px-4 py-2 font-medium">Clicks</th>
                        <th class="px-4 py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="profile in topProfiles"
                        :key="profile.id"
                        class="border-t border-sidebar-border/70 dark:border-sidebar-border"
                    >
                        <td class="px-4 py-2">@{{ profile.username }}</td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ profile.user.name }}
                        </td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ profile.links_count }}
                        </td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ profile.links_sum_clicks ?? 0 }}
                        </td>
                        <td class="px-4 py-2">
                            <Badge
                                :variant="
                                    profile.is_published
                                        ? 'default'
                                        : 'secondary'
                                "
                            >
                                {{ profile.is_published ? 'Public' : 'Hidden' }}
                            </Badge>
                        </td>
                    </tr>
                    <tr v-if="topProfiles.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No bio pages yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <div
                class="flex items-center justify-between border-b border-sidebar-border/70 px-4 py-3 dark:border-sidebar-border"
            >
                <h2 class="text-sm font-medium">Recent payments</h2>
                <Link
                    :href="purchasesIndex()"
                    class="text-sm text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                >
                    Manage purchases
                </Link>
            </div>

            <table class="w-full text-sm">
                <thead
                    class="text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Customer</th>
                        <th class="px-4 py-2 font-medium">Plan</th>
                        <th class="px-4 py-2 font-medium">Amount</th>
                        <th class="px-4 py-2 font-medium">Status</th>
                        <th class="px-4 py-2 font-medium">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="purchase in recentPurchases"
                        :key="purchase.id"
                        class="border-t border-sidebar-border/70 dark:border-sidebar-border"
                    >
                        <td class="px-4 py-2">
                            <p>{{ purchase.customer }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ purchase.email }}
                            </p>
                        </td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ purchase.plan }}
                        </td>
                        <td class="px-4 py-2 tabular-nums">
                            {{ purchase.amount }}
                        </td>
                        <td class="px-4 py-2">
                            <span
                                :class="purchase.status_class"
                                class="text-xs font-medium"
                            >
                                {{ purchase.status }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ purchase.created_at }}
                        </td>
                    </tr>
                    <tr v-if="recentPurchases.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No payments recorded yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <div
                class="flex items-center justify-between border-b border-sidebar-border/70 px-4 py-3 dark:border-sidebar-border"
            >
                <h2 class="text-sm font-medium">Recent users</h2>
                <Link
                    :href="usersIndex()"
                    class="text-sm text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                >
                    Manage users
                </Link>
            </div>

            <table class="w-full text-sm">
                <thead
                    class="text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-2 font-medium">Name</th>
                        <th class="px-4 py-2 font-medium">Email</th>
                        <th class="px-4 py-2 font-medium">Role</th>
                        <th class="px-4 py-2 font-medium">Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in recentUsers"
                        :key="user.id"
                        class="border-t border-sidebar-border/70 dark:border-sidebar-border"
                    >
                        <td class="px-4 py-2">{{ user.name }}</td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ user.email }}
                        </td>
                        <td class="px-4 py-2">
                            <Badge
                                :variant="
                                    user.is_admin ? 'default' : 'secondary'
                                "
                            >
                                {{ user.is_admin ? 'Admin' : 'User' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-2 text-muted-foreground">
                            {{ new Date(user.created_at).toLocaleDateString() }}
                        </td>
                    </tr>
                    <tr v-if="recentUsers.length === 0">
                        <td
                            colspan="4"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No users yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
