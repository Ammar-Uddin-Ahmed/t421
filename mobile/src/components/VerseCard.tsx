import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useVerseOfTheDay } from '@/api/hooks';
import { OrnamentEyebrow, LiftCard } from '@/components/Riwaq';
import { useDirection } from '@/i18n';
import { useFeature } from '@/lib/useFeature';
import { Button, Text } from '@/ui';

/**
 * Verse of the day on Home (both apps). Shows only a verse the board approved; the Arabic text is the verbatim Tanzil
 * import with its credit line. Renders nothing while loading, when the flag is off or when no verse is approved.
 */
export function VerseCard() {
  const { t } = useTranslation();
  const { isArabic, lang } = useDirection();
  const verse = useVerseOfTheDay();
  const contentOn = useFeature('religious_content');
  const v = verse.data;
  if (!v) return null;

  const name = (isArabic ? v.surah_name_ar : v.surah_name) ?? v.surah_name;
  // Urdu readers get the Urdu translation, everyone else English; Arabic readers see the verse alone.
  const translationLang: 'en' | 'ur' | null = isArabic ? null : lang === 'ur' && v.translations?.ur ? 'ur' : v.translations?.en ? 'en' : null;
  const translation = translationLang ? v.translations?.[translationLang] : undefined;
  return (
    <LiftCard style={{ gap: 12 }}>
      <View testID="verse-of-the-day" style={{ gap: 12 }}>
        <OrnamentEyebrow label={t('verse.title')} center />
        <Text quran variant="h2" align="center" accessibilityLanguage="ar" testID="verse-text">
          {v.text}
        </Text>
        {translation ? (
          <View style={{ gap: 4 }}>
            <Text align="center" accessibilityLanguage={translationLang ?? undefined} testID="verse-translation">
              {translation.text}
            </Text>
            <Text variant="sm" align="center" tone="muted">
              {t('verse.translation', { name: translation.name })} · {translation.credit}
            </Text>
          </View>
        ) : null}
        <Text variant="sm" weight="semibold" align="center" tone="muted">
          {t('verse.reference', { surah: name ?? String(v.surah), number: v.surah, ayah: v.ayah })}
        </Text>
        <Text variant="sm" align="center" tone="muted">
          {v.credit}
        </Text>
        {contentOn ? (
          <Button label={t('verse.reviewed')} variant="quiet" size="sm" icon="shield-check" onPress={() => router.push({ pathname: '/content/[id]', params: { id: String(v.content_item_id) } })} />
        ) : null}
      </View>
    </LiftCard>
  );
}
