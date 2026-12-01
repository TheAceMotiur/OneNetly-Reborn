<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import { useI18n } from '@/lib/i18n';
import { dashboard, login, register } from '@/routes';

const { t } = useI18n();
</script>

<template>
    <header
        class="mx-auto flex w-full max-w-6xl items-center justify-between gap-3 px-4 py-5 sm:px-6 sm:py-6"
    >
        <Link href="/" class="flex items-center gap-2 font-semibold">
            <img src="/favicon.svg" alt="" class="size-8" />
            {{ $page.props.name }}
        </Link>

        <nav class="flex items-center gap-1 sm:gap-2">
            <Link
                href="/leaderboard"
                class="hidden rounded-md px-4 py-2 text-sm font-medium text-muted-foreground transition hover:text-foreground sm:block"
            >
                {{ t('Leaderboard') }}
            </Link>

            <Link
                v-if="!$page.props.auth.user"
                href="/pricing"
                class="hidden rounded-md px-4 py-2 text-sm font-medium text-muted-foreground transition hover:text-foreground sm:block"
            >
                {{ t('Pricing') }}
            </Link>

            <template v-if="$page.props.auth.user">
                <Link
                    :href="dashboard()"
                    class="inline-flex items-center gap-1 rounded-md bg-foreground px-4 py-2 text-sm font-medium text-background transition hover:opacity-90"
                >
                    {{ t('Go to dashboard') }}
                    <ArrowRight class="size-4" />
                </Link>
            </template>
            <template v-else>
                <Link
                    :href="login()"
                    class="rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition hover:text-foreground sm:px-4"
                >
                    {{ t('Log in') }}
                </Link>
                <Link
                    :href="register()"
                    class="inline-flex items-center gap-1 rounded-md bg-foreground px-3 py-2 text-sm font-medium text-background transition hover:opacity-90 sm:px-4"
                >
                    {{ t('Get started') }}
                    <ArrowRight class="size-4" />
                </Link>
            </template>

            <LanguageSwitcher class="ms-1 sm:ms-2" />
        </nav>
    </header>
</template>
