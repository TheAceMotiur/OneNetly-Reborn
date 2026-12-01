<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check, Globe } from '@lucide/vue';
import { computed, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { applyDocumentLocale, useI18n } from '@/lib/i18n';

const page = usePage<{ locale?: string; locales?: Record<string, string> }>();

const { locale, t } = useI18n();

const locales = computed(() => page.props.locales ?? { en: 'English' });

const hasChoice = computed(() => Object.keys(locales.value).length > 1);

const currentCode = computed(() => String(locale.value).toUpperCase());

const currentLabel = computed(
    () => locales.value[locale.value] ?? String(locale.value),
);

watch(locale, applyDocumentLocale, { immediate: true });

function change(value: unknown): void {
    if (typeof value !== 'string' || value === locale.value) {
        return;
    }

    const url = new URL(window.location.href);

    url.searchParams.set('lang', value);

    router.get(url.toString(), {}, { preserveScroll: true });
}
</script>

<template>
    <div v-if="hasChoice" class="inline-flex items-center">
        <DropdownMenu>
            <DropdownMenuTrigger :as-child="true">
                <Button
                    variant="ghost"
                    size="sm"
                    class="h-9 gap-1.5 px-2.5 text-xs font-semibold tracking-wide text-muted-foreground hover:text-foreground aria-expanded:bg-accent aria-expanded:text-foreground"
                    :aria-label="`${t('Language')}: ${currentLabel}`"
                    :title="t('Language')"
                >
                    <Globe class="size-4" aria-hidden="true" />
                    <span>{{ currentCode }}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" class="w-48">
                <DropdownMenuLabel
                    class="text-xs font-medium text-muted-foreground"
                >
                    {{ t('Language') }}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuRadioGroup
                    :model-value="locale"
                    @update:model-value="change"
                >
                    <DropdownMenuRadioItem
                        v-for="(label, code) in locales"
                        :key="code"
                        :value="code"
                    >
                        <template #indicator-icon>
                            <Check class="size-3.5" />
                        </template>
                        <span class="flex-1">{{ label }}</span>
                        <span
                            class="text-[0.7rem] uppercase tracking-wide text-muted-foreground"
                        >
                            {{ code }}
                        </span>
                    </DropdownMenuRadioItem>
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    </div>
</template>
