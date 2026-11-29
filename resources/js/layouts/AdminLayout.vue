<script setup lang="ts">
import AppAdminSidebar from '@/components/AppAdminSidebar.vue';
import AppContent from '@/components/AppContent.vue';
import AppNotice from '@/components/AppNotice.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <AppShell variant="sidebar">
        <AppAdminSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <AppNotice />
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>
</template>
