/**
 * Quran app home (F-001 to F-023): the study tools that are switched on and the surah list. Behind quran_reader.
 * Every character of Quran text comes from the API (Tanzil import); nothing is typed here.
 */
import { router, Stack } from 'expo-router';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useQuranSurahs } from '@/api/hooks';
import { TwoToneHeading } from '@/components/Riwaq';
import { QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useQuranFlag } from '@/lib/quranStudy';
import '@/lib/religiousContent';
import { useFeature } from '@/lib/useFeature';
import { useRiwaq, useTheme } from '@/theme';
import { Button, Text } from '@/ui';

export default function QuranHomeScreen() {
  return (
    <QuranGate>
      <QuranHome />
    </QuranGate>
  );
}

function QuranHome() {
  const c = useTheme();
  const rq = useRiwaq();
  const { t } = useTranslation();
  const surahs = useQuranSurahs();
  const hifz = useQuranFlag('hifz_tools') === 'on';
  const qaida = useQuranFlag('qaida') === 'on';
  const duas = useQuranFlag('duas_adhkar') === 'on';
  const religious = useFeature('religious_content');
  const tools: { label: string; href: string; on: boolean }[] = [
    { label: t('quranStudy.bookmarks'), href: '/quran/bookmarks', on: true },
    { label: t('quranStudy.hifz'), href: '/quran/hifz', on: hifz },
    { label: t('quranStudy.qaida'), href: '/quran/qaida', on: qaida },
    { label: t('quranStudy.makharij'), href: '/quran/makharij', on: qaida },
    { label: t('quranStudy.tajweed'), href: '/quran/tajweed', on: true },
    { label: t('quranStudy.duas'), href: '/quran/duas', on: duas },
    { label: t('religiousContent.title'), href: '/content', on: religious },
    { label: t('quranStudy.mushaf'), href: '/quran/page', on: true },
    { label: t('quranStudy.sources'), href: '/quran/sources', on: true },
  ];

  return (
    <V2Screen edges={[]} gap={10} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.title') }} />
      <TwoToneHeading eyebrow={t('quranStudy.tools')} title={t('quranStudy.title')} size="h2" />
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
        {tools.filter((x) => x.on).map((x) => (
          <Button key={x.href} label={x.label} size="sm" variant="quiet" onPress={() => router.push(x.href as never)} testID={`quran-tool-${x.href.split('/').pop()}`} />
        ))}
      </View>
      <Text variant="h3" style={{ marginTop: 8 }}>{t('quranStudy.chooseSurah')}</Text>
      {surahs.isLoading ? (
        <V2Loading />
      ) : surahs.isError ? (
        <V2Error error={surahs.error} onRetry={() => surahs.refetch()} />
      ) : (
        (surahs.data ?? []).map((s) => (
          <Pressable
            key={s.surah}
            role="button"
            accessibilityLabel={t('quranStudy.surahN', { n: s.surah })}
            onPress={() => router.push(`/quran/${s.surah}` as never)}
            style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 56, paddingHorizontal: 14, borderRadius: rq.radius.card, backgroundColor: c.card, borderWidth: 1, borderColor: c.line, opacity: pressed ? 0.85 : 1 })}>
            <Text weight="semibold" tone="gold" style={{ width: 32 }}>{s.surah}</Text>
            <Text style={{ flex: 1 }}>{s.name_transliteration ?? s.name_en ?? ''}</Text>
            <Text quran>{s.name_ar ?? ''}</Text>
          </Pressable>
        ))
      )}
    </V2Screen>
  );
}
