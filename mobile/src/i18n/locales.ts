/**
 * Locale registry. One place that says which interface languages exist and how each one is laid out.
 *
 * To add a language:
 *   1. add `src/i18n/<code>.ts`, typed as a partial of `en.ts` (see ur.ts), so missing keys fall back to English;
 *   2. register it in `resources` in ./index.ts;
 *   3. flip `enabled` to true here and add it to the `Language` union;
 *   4. choose its font (`script`).
 * Layout direction is read from `rtl` below. Never compare a language code to 'ar' to decide direction.
 *
 * Urdu (F-043) is on with machine-drafted strings waiting for a native review (docs/i18n/urdu-review.csv). It uses
 * the Arabic-script interface font already in the app (Naskh style): Nastaliq would need a new font, so that stays an
 * owner decision.
 */
export type Language = 'en' | 'ar' | 'ur';

export type LocaleInfo = {
  /** Name in English, for logs and the translator checklist. */
  name: string;
  /** Name in its own script, shown in the language picker. */
  native: string;
  rtl: boolean;
  script: 'latin' | 'arabic' | 'nastaliq';
  /** Shown in the picker and usable as an app language. */
  enabled: boolean;
};

export const LOCALES: Record<Language, LocaleInfo> = {
  en: { name: 'English', native: 'English', rtl: false, script: 'latin', enabled: true },
  ar: { name: 'Arabic', native: 'العربية', rtl: true, script: 'arabic', enabled: true },
  ur: { name: 'Urdu', native: 'اردو', rtl: true, script: 'arabic', enabled: true },
};

/** Narrows any stored or device language code to a supported, enabled interface language. */
export function toLanguage(code: string | null | undefined): Language {
  return code && code in LOCALES && LOCALES[code as Language].enabled ? (code as Language) : 'en';
}

/** True when the interface language is written in Arabic script (Arabic, Urdu): pick the Arabic-script font. */
export function usesArabicScript(code: string | null | undefined): boolean {
  const info = code ? (LOCALES as Record<string, LocaleInfo | undefined>)[code] : undefined;
  return info?.script === 'arabic' || info?.script === 'nastaliq';
}

export function isRtlLanguage(code: string | null | undefined): boolean {
  return code ? (LOCALES as Record<string, LocaleInfo | undefined>)[code]?.rtl === true : false;
}

export const enabledLanguages = (Object.keys(LOCALES) as (keyof typeof LOCALES)[]).filter(
  (code): code is Language => LOCALES[code].enabled,
);
