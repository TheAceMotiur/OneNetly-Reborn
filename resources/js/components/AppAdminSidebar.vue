<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    ExternalLink,
    Globe,
    LayoutDashboard,
    Package,
    Percent,
    Receipt,
    Settings,
    UserRound,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard as userDashboard, home } from '@/routes';
import { analytics, dashboard } from '@/routes/admin';
import { index as adminCouponsIndex } from '@/routes/admin/coupons';
import { index as adminPlansIndex } from '@/routes/admin/plans';
import { index as adminProfilesIndex } from '@/routes/admin/profiles';
import { index as adminPurchasesIndex } from '@/routes/admin/purchases';
import { edit as adminSettingsEdit } from '@/routes/admin/settings';
import { index as adminUsersIndex } from '@/routes/admin/users';
import type { NavItem } from '@/types';

const page = usePage();
const alerts = computed<Record<string, number>>(() => {
    return (page.props.alerts as Record<string, number> | undefined) ?? {};
});

const overviewNavItems: NavItem[] = [
    {
        title: 'Overview',
        href: dashboard(),
        icon: LayoutDashboard,
    },
    {
        title: 'Analytics',
        href: analytics(),
        icon: BarChart3,
    },
];

const customerNavItems = computed<NavItem[]>(() => [
    {
        title: 'Users',
        href: adminUsersIndex(),
        icon: Users,
        badge: alerts.value.unverified_users,
    },
    {
        title: 'Bio pages',
        href: adminProfilesIndex(),
        icon: Globe,
    },
]);

const revenueNavItems = computed<NavItem[]>(() => [
    {
        title: 'Plans',
        href: adminPlansIndex(),
        icon: Package,
    },
    {
        title: 'Coupons',
        href: adminCouponsIndex(),
        icon: Percent,
    },
    {
        title: 'Purchases',
        href: adminPurchasesIndex(),
        icon: Receipt,
        badge: alerts.value.pending_purchases,
    },
]);

const settingsGroups = computed<{ key: string; label: string }[]>(() => {
    return (
        (page.props.adminSettingsGroups as
            | { key: string; label: string }[]
            | undefined) ?? []
    );
});

const configurationNavItems = computed<NavItem[]>(() => [
    {
        title: 'Settings',
        href: adminSettingsEdit(),
        icon: Settings,
        children: settingsGroups.value.map((group) => ({
            title: group.label,
            href:
                group.key === 'general'
                    ? '/admin/settings'
                    : `/admin/settings/${group.key}`,
        })),
    },
]);

const accountNavItems: NavItem[] = [
    {
        title: 'My dashboard',
        href: userDashboard(),
        icon: UserRound,
    },
    {
        title: 'View site',
        href: home(),
        icon: ExternalLink,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <p
                class="mx-2 mt-2 rounded-md bg-indigo-500/10 px-2 py-1 text-center text-[11px] font-semibold tracking-wide text-indigo-600 uppercase group-data-[collapsible=icon]:hidden dark:text-indigo-400"
            >
                Admin console
            </p>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="overviewNavItems" label="Overview" />
            <NavMain :items="customerNavItems" label="Customers" />
            <NavMain :items="revenueNavItems" label="Revenue" />
            <NavMain :items="configurationNavItems" label="Configuration" />
            <NavMain :items="accountNavItems" label="My account" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
