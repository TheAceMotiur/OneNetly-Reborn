<?php

namespace App\Support;

class Locales
{
    /**
     * The setting that switches each optional language on or off.
     *
     * @var array<string, string>
     */
    private const SETTINGS = [
        'ar' => 'language_arabic_enabled',
        'bn' => 'language_bengali_enabled',
        'es' => 'language_spanish_enabled',
    ];

    /**
     * The languages the interface currently offers, keyed by locale code.
     *
     * English is always available because it is the fallback for missing
     * translations and the language of the admin screens.
     *
     * @return array<string, string>
     */
    public static function supported(): array
    {
        /** @var array<string, string> $available */
        $available = (array) config('app.supported_locales', ['en' => 'English']);

        $supported = [];

        foreach ($available as $code => $label) {
            $setting = self::SETTINGS[$code] ?? null;

            if ($code === 'en' || $setting === null || setting($setting, true)) {
                $supported[$code] = $label;
            }
        }

        return $supported === [] ? ['en' => $available['en'] ?? 'English'] : $supported;
    }

    /**
     * The language used for visitors who have not picked one.
     */
    public static function default(): string
    {
        $supported = self::supported();
        $locale = (string) setting('default_locale', (string) config('app.locale', 'en'));

        if (array_key_exists($locale, $supported)) {
            return $locale;
        }

        return (string) array_key_first($supported);
    }
}
