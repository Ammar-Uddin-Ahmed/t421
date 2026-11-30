import { getLocales } from 'expo-localization';
import * as Updates from 'expo-updates';
import i18n from 'i18next';
import { initReactI18next, useTranslation } from 'react-i18next';
import { Alert, DevSettings, I18nManager, Platform } from 'react-native';

import { prefsStorage } from '@/lib/storage';

import ar from './ar';
import en from './en';

export type Language = 'en' | 'ar';

function deviceLanguage(): Language {
  try {
    return getLocales()[0]?.languageCode === 'ar' ? 'ar' : 'en';
  } catch {
    return 'en';
  }
}

i18n.use(initReactI18next).init({
  resources: { en: { translation: en }, ar: { translation: ar } },
  lng: deviceLanguage(),
  fallbackLng: 'en',
  interpolation: { escapeValue: false },
  returnNull: false,
});

function applyWebDirection(lang: Language) {
  if (Platform.OS !== 'web' || typeof document === 'undefined') return;
  document.documentElement.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
  document.documentElement.setAttribute('lang', lang);
}

/** Loads the persisted language (falls back to the device locale) and aligns native RTL. */
export async function initLanguage(): Promise<Language> {
  const prefs = await prefsStorage.get();
  const lang: Language = prefs.language ?? deviceLanguage();
  if (i18n.language !== lang) await i18n.changeLanguage(lang);
  applyWebDirection(lang);
  if (Platform.OS !== 'web') {
    I18nManager.allowRTL(true);
    // If the layout direction doesn't match yet (e.g. a reload failed), it applies on the next launch.
    if (I18nManager.isRTL !== (lang === 'ar')) I18nManager.forceRTL(lang === 'ar');
  }
  return lang;
}

export function currentLanguage(): Language {
  return i18n.language === 'ar' ? 'ar' : 'en';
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

  const wantRTL = lang === 'ar';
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
  const lang: Language = inst.language === 'ar' ? 'ar' : 'en';
  const isRTL = Platform.OS === 'web' ? lang === 'ar' : I18nManager.isRTL;
  return { lang, isRTL, isArabic: lang === 'ar' };
}

export default i18n;
