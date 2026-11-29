<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { applyDocumentLocale, useI18n } from '@/lib/i18n';

const page = usePage<{ locale?: string; locales?: Record<string, string> }>();

const { locale, t } = useI18n();

const locales = computed(() => page.props.locales ?? { en: 'English' });

const hasChoice = computed(() => Object.keys(locales.value).length > 1);

watch(locale, applyDocumentLocale, { immediate: true });

function change(event: Event): void {
    const code = (event.target as HTMLSelectElement).value;
    const url = new URL(window.location.href);

    url.searchParams.set('lang', code);

    window.location.assign(url.toString());
}
</script>

<template>
    <div v-if="hasChoice" class="inline-flex">
        <select
            :value="locale"
            :aria-label="t('Language')"
            :title="t('Language')"
            class="h-8 cursor-pointer rounded-md border border-input bg-background px-2 text-sm text-foreground shadow-xs outline-none focus-visible:border-ring"
            @change="change"
        >
            <option v-for="(label, code) in locales" :key="code" :value="code">
                {{ label }}
            </option>
        </select>
    </div>
</template>
