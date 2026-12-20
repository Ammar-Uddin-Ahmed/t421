import { getLocales } from 'expo-localization';
import * as Updates from 'expo-updates';
import i18n from 'i18next';
import { createContext, useContext } from 'react';
import { initReactI18next, useTranslation } from 'react-i18next';
import { Alert, DevSettings, I18nManager, Platform } from 'react-native';

import { prefsStorage } from '@/lib/storage';

import ar from './ar';
import en from './en';
import { isRtlLanguage, toLanguage, usesArabicScript, type Language } from './locales';
import ur from './ur';

export { enabledLanguages, isRtlLanguage, LOCALES, toLanguage, usesArabicScript, type Language } from './locales';

function deviceLanguage(): Language {
  try {
    return toLanguage(getLocales()[0]?.languageCode);
  } catch {
    return 'en';
  }
}

i18n.use(initReactI18next).init({
  // Urdu is machine-drafted (F-043); any key it lacks falls back to English.
  resources: { en: { translation: en }, ar: { translation: ar }, ur: { translation: ur } },
  lng: deviceLanguage(),
  fallbackLng: 'en',
  interpolation: { escapeValue: false },
  returnNull: false,
});

function applyWebDirection(lang: Language) {
  if (Platform.OS !== 'web' || typeof document === 'undefined') return;
  document.documentElement.setAttribute('dir', isRtlLanguage(lang) ? 'rtl' : 'ltr');
  document.documentElement.setAttribute('lang', lang);
}

/** Loads the persisted language (falls back to the device locale) and aligns native RTL. */
export async function initLanguage(): Promise<Language> {
  const prefs = await prefsStorage.get();
  const lang: Language = prefs.language ? toLanguage(prefs.language) : deviceLanguage();
  if (i18n.language !== lang) await i18n.changeLanguage(lang);
  applyWebDirection(lang);
  if (Platform.OS !== 'web') {
    I18nManager.allowRTL(true);
    // If the layout direction doesn't match yet (e.g. a reload failed), it applies on the next launch.
    if (I18nManager.isRTL !== isRtlLanguage(lang)) I18nManager.forceRTL(isRtlLanguage(lang));
  }
  return lang;
}

export function currentLanguage(): Language {
  return toLanguage(i18n.language);
}

/**
 * Persist the language, flip native layout direction and reload the JS bundle.
 * React Native only applies a direction change after a restart.
 */
export async function setLanguage(lang: Language): Promise<void> {
  await prefsStorage.merge({ language: lang });
  await i18n.changeLanguage(lang);

  if (Platform.OS === 'web') {
    applyWebDirection(lang);
    return;
  }

  const wantRTL = isRtlLanguage(lang);
  I18nManager.allowRTL(true);
  I18nManager.forceRTL(wantRTL);
  if (I18nManager.isRTL === wantRTL) return;

  try {
    await Updates.reloadAsync();
    return;
  } catch {
    // expo-updates can't reload in some dev setups; try the dev reload, then ask for a manual restart.
  }
  if (__DEV__) {
    try {
      DevSettings.reload();
      return;
    } catch {
      // fall through
    }
  }
  Alert.alert(i18n.t('common.restartTitle'), i18n.t('common.restartBody'));
}

/** Layout direction for the current render. Native uses I18nManager (needs reload); web follows the language. */
export function useDirection() {
  const { i18n: inst } = useTranslation();
  const override = useContext(DirectionOverrideContext);
  if (override) {
    // UI-kit preview: pretend the whole subtree is in this direction (the View also needs style `direction`).
    return {
      lang: override === 'rtl' ? ('ar' as Language) : ('en' as Language),
      isRTL: override === 'rtl',
      isArabic: override === 'rtl',
      arabicScript: override === 'rtl',
    };
  }
  const lang: Language = toLanguage(inst.language);
  const isRTL = Platform.OS === 'web' ? isRtlLanguage(lang) : I18nManager.isRTL;
  // isArabic: the interface language is Arabic (content in Arabic). arabicScript: Arabic or Urdu, for the font choice.
  return { lang, isRTL, isArabic: lang === 'ar', arabicScript: usesArabicScript(lang) };
}

/** Forces the direction `useDirection` reports for a subtree. Only the UI-kit screen uses it; pair it with a View style `direction`. */
export const DirectionOverrideContext = createContext<'ltr' | 'rtl' | null>(null);

export default i18n;
