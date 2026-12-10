<?php

namespace App\Support;

use App\Services\Features;

/**
 * Interface languages (F-043). English and Arabic are always offered. A language listed in lisan.draft_locales is
 * offered only while its server flag is on: Urdu strings are machine drafts that nobody has checked yet, so the flag
 * stays off until a person reviews them, and the site says DRAFT while it is shown. Untranslated strings fall back to
 * English.
 */
class Locales
{
    /** @return list<string> every language the code knows, offered or not */
    public static function known(): array
    {
        return array_values((array) config('lisan.locales'));
    }

    /** @return list<string> languages a visitor can choose right now, for this app */
    public static function offered(): array
    {
        $features = app(Features::class);

        return array_values(array_filter(
            self::known(),
            fn (string $locale): bool => ($flag = self::flagFor($locale)) === null || $features->enabled($flag),
        ));
    }

    public static function isOffered(?string $locale): bool
    {
        return $locale !== null && in_array($locale, self::offered(), true);
    }

    /** True for a language whose strings are machine drafts (shown with a DRAFT notice). */
    public static function isDraft(?string $locale): bool
    {
        return $locale !== null && self::flagFor($locale) !== null;
    }

    public static function isRtl(?string $locale): bool
    {
        return in_array($locale, (array) config('lisan.rtl_locales'), true);
    }

    /** Name of a language in its own script, for language links. */
    public static function nativeName(string $locale): string
    {
        return match ($locale) {
            'ar' => 'العربية',
            'ur' => 'اردو',
            default => 'English',
        };
    }

    private static function flagFor(string $locale): ?string
    {
        return ((array) config('lisan.draft_locales'))[$locale] ?? null;
    }
}
