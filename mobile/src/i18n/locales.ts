/**
 * Locale registry. One place that says which interface languages exist and how each one is laid out.
 *
 * To add a language (Urdu is next):
 *   1. add `src/i18n/ur.ts`, typed from `en.ts`, with the same key structure (keys are grouped by screen:
 *      common, tracks, tabs, home, courses, ... so a missing group is easy to spot);
 *   2. register it in `resources` in ./index.ts;
 *   3. flip `enabled` to true here and add it to the `Language` union;
 *   4. choose its font. Urdu is normally set in Nastaliq, which Readex Pro does not cover, so that needs its own
 *      font decision (`script: 'nastaliq'`).
 * Layout direction is read from `rtl` below. Never compare a language code to 'ar' to decide direction.
 */
export type Language = 'en' | 'ar';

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

export const LOCALES: Record<Language | 'ur', LocaleInfo> = {
  en: { name: 'English', native: 'English', rtl: false, script: 'latin', enabled: true },
  ar: { name: 'Arabic', native: 'العربية', rtl: true, script: 'arabic', enabled: true },
  // Deferred. Kept here so direction and font handling are already structured for it.
  ur: { name: 'Urdu', native: 'اردو', rtl: true, script: 'nastaliq', enabled: false },
};

export function isRtlLanguage(code: string | null | undefined): boolean {
  return code ? (LOCALES as Record<string, LocaleInfo | undefined>)[code]?.rtl === true : false;
}

export const enabledLanguages = (Object.keys(LOCALES) as (keyof typeof LOCALES)[]).filter(
  (code): code is Language => LOCALES[code].enabled,
);
