import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ar from './lang/ar.json';
import bn from './lang/bn.json';
import es from './lang/es.json';

/**
 * Interface translations, keyed by the English text used in the components.
 * Anything that is not translated yet is shown in English, so a page can be
 * added to the dictionary one string at a time.
 */
const dictionaries: Record<string, Record<string, string>> = { ar, bn, es };

const rtlLocales = ['ar', 'he', 'fa', 'ur'];

export type TranslationParams = Record<string, string | number>;

let activeLocale = document.documentElement.lang || 'en';

function interpolate(text: string, params?: TranslationParams): string {
    if (!params) {
        return text;
    }

    return Object.entries(params).reduce(
        (result, [key, value]) => result.replaceAll(`:${key}`, String(value)),
        text,
    );
}

export function applyDocumentLocale(locale: string): void {
    activeLocale = locale;
    document.documentElement.lang = locale;
    document.documentElement.dir = rtlLocales.includes(locale) ? 'rtl' : 'ltr';
}

/**
 * Translate outside a component, e.g. while building page data in script.
 */
export function translate(text: string, params?: TranslationParams): string {
    return interpolate(dictionaries[activeLocale]?.[text] ?? text, params);
}

export function useI18n() {
    const page = usePage<{ locale?: string }>();

    const locale = computed(() => String(page.props.locale ?? activeLocale));

    const t = (text: string, params?: TranslationParams): string =>
        interpolate(dictionaries[locale.value]?.[text] ?? text, params);

    return { locale, t };
}
