import { useEffect } from 'react';

import { LOCALES, setLanguage, useDirection, type Language } from '@/i18n';

import { useFeatureState } from './useFeature';

export type LanguageChoice = { code: Language; label: string; draft: boolean };

/**
 * Languages the learner can pick (F-043). English and Arabic always; Urdu only while the server's urdu flag is on for
 * this app (fails closed: hidden while loading or offline). Draft languages are labelled DRAFT wherever they are offered.
 */
export function useLanguageChoices(): LanguageChoice[] {
  const urdu = useFeatureState('urdu');
  return (Object.keys(LOCALES) as Language[])
    .filter((code) => LOCALES[code].enabled || (LOCALES[code].draftFlag === 'urdu' && urdu === 'on'))
    .map((code) => ({ code, label: LOCALES[code].native, draft: LOCALES[code].draftFlag !== undefined }));
}

/** If a draft language is in use but the server has switched it off, go back to English. */
export function useDraftLanguageGuard(): void {
  const { lang } = useDirection();
  const urdu = useFeatureState('urdu');
  useEffect(() => {
    if (lang === 'ur' && urdu === 'off') void setLanguage('en');
  }, [lang, urdu]);
}
