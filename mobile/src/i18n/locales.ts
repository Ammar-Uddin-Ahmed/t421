/**
 * Locale registry. One place that says which interface languages exist and how each one is laid out.
 *
 * Urdu (F-043) follows these steps, with a server flag in place of `enabled` while its strings are a draft. Its font
 * is the system's Arabic-script font for now (decision D-17: Nastaliq or Naskh).
 *
 * To add a language:
 *   1. add `src/i18n/ur.ts`, typed from `en.ts`, with the same key structure (keys are grouped by screen:
 *      common, tracks, tabs, home, courses, ... so a missing group is easy to spot);
 *   2. register it in `resources` in ./index.ts;
 *   3. flip `enabled` to true here and add it to the `Language` union;
 *   4. choose its font. Urdu is normally set in Nastaliq, which Readex Pro does not cover, so that needs its own
 *      font decision (`script: 'nastaliq'`).
 * Layout direction is read from `rtl` below. Never compare a language code to 'ar' to decide direction.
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
  /** F-043: machine-drafted strings. Offered only while this server flag is on, and marked DRAFT. */
  draftFlag?: 'urdu';
};

export const LOCALES: Record<Language, LocaleInfo> = {
  en: { name: 'English', native: 'English', rtl: false, script: 'latin', enabled: true },
  ar: { name: 'Arabic', native: 'العربية', rtl: true, script: 'arabic', enabled: true },
  // F-043: a machine draft. Not offered unless the server's urdu flag is on (useLanguageChoices).
  ur: { name: 'Urdu', native: 'اردو', rtl: true, script: 'nastaliq', enabled: false, draftFlag: 'urdu' },
};

export function isRtlLanguage(code: string | null | undefined): boolean {
  return code ? (LOCALES as Record<string, LocaleInfo | undefined>)[code]?.rtl === true : false;
}

export const enabledLanguages = (Object.keys(LOCALES) as (keyof typeof LOCALES)[]).filter(
  (code): code is Language => LOCALES[code].enabled,
);
