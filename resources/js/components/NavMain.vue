<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

withDefaults(
    defineProps<{
        items: NavItem[];
        label?: string;
        badge?: number;
    }>(),
    {
        label: 'Platform',
        badge: 0,
    },
);

const page = usePage();
const { isCurrentUrl } = useCurrentUrl();

/**
 * Submenu links can differ only by query string, so compare the full URL.
 */
function isChildActive(href: NavItem['href']): boolean {
    const url = toUrl(href);

    return url.includes('?') ? page.url === url : isCurrentUrl(href);
}

function isGroupActive(item: NavItem): boolean {
    return (item.children ?? []).some((child) => isChildActive(child.href));
}
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel class="flex items-center justify-between gap-2">
            <span>{{ label }}</span>
            <span
                v-if="badge"
                class="rounded-full bg-destructive/10 px-1.5 text-[10px] font-semibold text-destructive tabular-nums"
                :title="`${badge} failed automation run(s) in the last 7 days`"
            >
                {{ badge > 99 ? '99+' : badge }}
            </span>
        </SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <Collapsible
                    v-if="item.children?.length"
                    as-child
                    :default-open="isGroupActive(item)"
                >
                    <div class="group/collapsible">
                        <SidebarMenuButton
                            as-child
                            :is-active="isGroupActive(item)"
                        >
                            <CollapsibleTrigger
                                class="flex w-full items-center gap-2"
                            >
                                <component :is="item.icon" v-if="item.icon" />
                                <span>{{ item.title }}</span>
                                <span
                                    v-if="item.badge"
                                    class="rounded-full bg-primary px-1.5 text-[10px] font-semibold text-primary-foreground tabular-nums group-data-[collapsible=icon]:hidden"
                                >
                                    {{ item.badge > 99 ? '99+' : item.badge }}
                                </span>
                                <ChevronRight
                                    class="ml-auto size-4 shrink-0 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                                />
                            </CollapsibleTrigger>
                        </SidebarMenuButton>

                        <CollapsibleContent>
                            <SidebarMenuSub>
                                <SidebarMenuSubItem
                                    v-for="child in item.children"
                                    :key="child.title"
                                >
                                    <SidebarMenuSubButton
                                        as-child
                                        :is-active="isChildActive(child.href)"
                                    >
                                        <Link :href="child.href">{{
                                            child.title
                                        }}</Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </div>
                </Collapsible>

                <SidebarMenuButton
                    v-else
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                        <span
                            v-if="item.badge"
                            class="ml-auto rounded-full bg-primary px-1.5 text-[10px] font-semibold text-primary-foreground tabular-nums group-data-[collapsible=icon]:hidden"
                        >
                            {{ item.badge > 99 ? '99+' : item.badge }}
                        </span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
