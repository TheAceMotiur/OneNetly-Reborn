<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, UserRoundCog } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes/admin';
import { impersonate, index as usersIndex, update } from '@/routes/admin/users';

type AdminUser = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    email_verified_at: string | null;
    created_at: string;
    pages: number;
    plan_id: number | null;
    plan_name: string | null;
    plan_expires_at: string | null;
};

const props = defineProps<{
    plans: Array<{ id: number; name: string; plan_type: string }>;
    users: {
        data: AdminUser[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        search: string;
        filter: string;
    };
    counts: {
        all: number;
        admins: number;
        paid: number;
        free: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Admin',
                href: dashboard(),
            },
            {
                title: 'Users',
                href: usersIndex(),
            },
        ],
    },
});

const search = ref(props.filters.search);

const filterTabs = [
    { key: 'all', label: 'All accounts' },
    { key: 'paid', label: 'Subscribers' },
    { key: 'free', label: 'Free' },
    { key: 'admins', label: 'Administrators' },
] as const;

const planDrafts = ref<Record<number, string>>(
    Object.fromEntries(
        props.users.data.map((user) => [
            user.id,
            user.plan_id ? String(user.plan_id) : '',
        ]),
    ),
);

function applyFilters(next: { search?: string; filter?: string }): void {
    router.get(
        usersIndex.url({
            query: {
                search: next.search ?? search.value,
                filter: next.filter ?? props.filters.filter,
            },
        }),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function assignPlan(user: AdminUser): void {
    const planId = planDrafts.value[user.id];

    if (!planId) {
        return;
    }

    router.post(
        `/admin/users/${user.id}/plan`,
        { plan_id: Number(planId) },
        { preserveScroll: true },
    );
}

function toggleAdmin(user: AdminUser): void {
    router.patch(
        update.url(user.id),
        { is_admin: !user.is_admin },
        { preserveScroll: true },
    );
}

function viewAs(user: AdminUser): void {
    router.post(impersonate.url(user.id), {}, { preserveScroll: true });
}

function planExpiry(user: AdminUser): string | null {
    if (!user.plan_expires_at) {
        return null;
    }

    const days = Math.ceil(
        (new Date(user.plan_expires_at).getTime() - Date.now()) / 86_400_000,
    );

    if (days <= 0) {
        return 'Ended';
    }

    return days <= 7 ? `${days} days left` : null;
}
</script>

<template>
    <Head title="Users" />

    <div
        class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <Heading
                title="Users"
                description="Search accounts, manage plans, grant administrator access and inspect a workspace"
            />

            <form
                class="flex items-center gap-2"
                @submit.prevent="applyFilters({ search })"
            >
                <Input
                    v-model="search"
                    type="search"
                    placeholder="Name or email"
                    class="h-9 w-56"
                    aria-label="Search users"
                />
                <Button type="submit" variant="outline" size="sm">
                    <Search class="size-4" />
                    Search
                </Button>
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                v-for="tab in filterTabs"
                :key="tab.key"
                type="button"
                :class="
                    props.filters.filter === tab.key
                        ? 'border-foreground/30 bg-muted font-semibold'
                        : 'border-transparent text-muted-foreground hover:bg-muted/60'
                "
                class="rounded-full border px-3 py-1 text-xs transition"
                @click="applyFilters({ filter: tab.key })"
            >
                {{ tab.label }}
                <span class="ml-1 tabular-nums">{{
                    props.counts[tab.key]
                }}</span>
            </button>
        </div>

        <div
            class="rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead
                    class="text-left text-xs text-muted-foreground uppercase"
                >
                    <tr>
                        <th class="px-4 py-3 font-medium">Name</th>
                        <th class="px-4 py-3 font-medium">Email</th>
                        <th class="px-4 py-3 font-medium">Pages</th>
                        <th class="px-4 py-3 font-medium">Plan</th>
                        <th class="px-4 py-3 font-medium">Role</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="user in users.data"
                        :key="user.id"
                        class="border-t border-sidebar-border/70 dark:border-sidebar-border"
                    >
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ user.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{
                                    new Date(
                                        user.created_at,
                                    ).toLocaleDateString()
                                }}
                                ·
                                {{
                                    user.email_verified_at
                                        ? 'Verified'
                                        : 'Unverified'
                                }}
                            </p>
                        </td>
                        <td class="px-4 py-3 text-muted-foreground">
                            {{ user.email }}
                        </td>
                        <td
                            class="px-4 py-3 text-muted-foreground tabular-nums"
                        >
                            {{ user.pages }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <select
                                    v-model="planDrafts[user.id]"
                                    class="h-8 w-28 rounded-md border border-input bg-transparent px-2 text-xs"
                                >
                                    <option value="">No plan</option>
                                    <option
                                        v-for="plan in props.plans"
                                        :key="plan.id"
                                        :value="String(plan.id)"
                                    >
                                        {{ plan.name }}
                                    </option>
                                </select>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :disabled="!planDrafts[user.id]"
                                    @click="assignPlan(user)"
                                >
                                    Assign
                                </Button>
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ user.plan_name ?? 'Free' }}
                                <span
                                    v-if="planExpiry(user)"
                                    class="text-amber-600 dark:text-amber-400"
                                >
                                    · {{ planExpiry(user) }}
                                </span>
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="
                                    user.is_admin ? 'default' : 'secondary'
                                "
                            >
                                {{ user.is_admin ? 'Admin' : 'User' }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <Button
                                    v-if="!user.is_admin"
                                    variant="outline"
                                    size="sm"
                                    :data-test="`impersonate-${user.id}`"
                                    @click="viewAs(user)"
                                >
                                    <UserRoundCog class="size-4" />
                                    View as
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :data-test="`toggle-admin-${user.id}`"
                                    @click="toggleAdmin(user)"
                                >
                                    {{
                                        user.is_admin
                                            ? 'Revoke admin'
                                            : 'Make admin'
                                    }}
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="users.data.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No accounts match these filters.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="flex items-center justify-between text-sm text-muted-foreground"
        >
            <p>
                Showing {{ users.from ?? 0 }}–{{ users.to ?? 0 }} of
                {{ users.total }}
            </p>

            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    as-child
                    :disabled="!users.prev_page_url"
                >
                    <Link
                        v-if="users.prev_page_url"
                        :href="users.prev_page_url"
                    >
                        Previous
                    </Link>
                    <span v-else>Previous</span>
                </Button>

                <span
                    >Page {{ users.current_page }} of
                    {{ users.last_page }}</span
                >

                <Button
                    variant="outline"
                    size="sm"
                    as-child
                    :disabled="!users.next_page_url"
                >
                    <Link
                        v-if="users.next_page_url"
                        :href="users.next_page_url"
                    >
                        Next
                    </Link>
                    <span v-else>Next</span>
                </Button>
            </div>
        </div>
    </div>
</template>
