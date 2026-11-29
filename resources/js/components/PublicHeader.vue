<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { dashboard, login, register } from '@/routes';
</script>

<template>
    <header
        class="mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-6"
    >
        <Link href="/" class="flex items-center gap-2 font-semibold">
            <img src="/favicon.svg" alt="" class="size-8" />
            {{ $page.props.name }}
        </Link>

        <nav class="flex items-center gap-2">
            <Link
                href="/leaderboard"
                class="rounded-md px-4 py-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
            >
                Leaderboard
            </Link>

            <template v-if="$page.props.auth.user">
                <Link
                    :href="dashboard()"
                    class="inline-flex items-center gap-1 rounded-md bg-foreground px-4 py-2 text-sm font-medium text-background transition hover:opacity-90"
                >
                    Go to dashboard
                    <ArrowRight class="size-4" />
                </Link>
            </template>
            <template v-else>
                <Link
                    href="/pricing"
                    class="rounded-md px-4 py-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
                >
                    Pricing
                </Link>
                <Link
                    :href="login()"
                    class="rounded-md px-4 py-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
                >
                    Log in
                </Link>
                <Link
                    :href="register()"
                    class="inline-flex items-center gap-1 rounded-md bg-foreground px-4 py-2 text-sm font-medium text-background transition hover:opacity-90"
                >
                    Get started
                    <ArrowRight class="size-4" />
                </Link>
            </template>
        </nav>
    </header>
</template>
