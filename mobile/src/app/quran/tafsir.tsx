/** Tafsir (F-006) with its named author and short or detailed level, and a published explanation for children (F-011). */
import { useQuery } from '@tanstack/react-query';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { NoSource, QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { QuranApi } from '@/lib/quranStudy';
import { useTheme } from '@/theme';
import { Card, SegmentedControl, Text } from '@/ui';

export default function TafsirScreen() {
  return (
    <QuranGate>
      <Tafsir />
    </QuranGate>
  );
}

function Tafsir() {
  const c = useTheme();
  const { t } = useTranslation();
  const p = useLocalSearchParams<{ surah: string; ayah: string }>();
  const surah = Number(p.surah) || 1;
  const ayah = Number(p.ayah) || 1;
  const [level, setLevel] = useState<'short' | 'detailed'>('short');
  const verse = useQuery({ queryKey: ['quran-verses', surah, ayah, 'one'], queryFn: () => QuranApi.verses({ surah, from: ayah, to: ayah }) });
  const tafsir = useQuery({ queryKey: ['quran-tafsir', surah, ayah, level], queryFn: () => QuranApi.tafsir(surah, ayah, level) });
  const kids = useQuery({ queryKey: ['quran-kids', surah, ayah], queryFn: () => QuranApi.kidsExplanations(surah, ayah) });
  const v = verse.data?.verses[0];

  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: `${t('quranStudy.tafsir')} ${surah}:${ayah}` }} />
      {v ? (
        <Card padding={16} style={{ backgroundColor: c.quranGround }}>
          <Text quran align="end" style={{ fontSize: 26, lineHeight: 50, writingDirection: 'rtl' }}>{v.text}</Text>
          <Text variant="sm" tone="muted">{verse.data?.text_source.credit}</Text>
        </Card>
      ) : null}
      {tafsir.isLoading ? (
        <V2Loading />
      ) : tafsir.isError || !tafsir.data ? (
        <V2Error error={tafsir.error} onRetry={() => tafsir.refetch()} />
      ) : !tafsir.data.available ? (
        <NoSource what={t('quranStudy.tafsir')} testID="tafsir-empty" />
      ) : (
        <>
          <SegmentedControl label={t('quranStudy.tafsir')} value={level} onChange={setLevel} options={[{ value: 'short', label: t('quranStudy.tafsirShort') }, { value: 'detailed', label: t('quranStudy.tafsirDetailed') }]} />
          <Card padding={16} style={{ gap: 8 }} testID="tafsir-text">
            <Text weight="semibold">{tafsir.data.edition?.name}</Text>
            <Text variant="sm" tone="muted">{t('quranStudy.by', { name: tafsir.data.edition?.source.author ?? tafsir.data.edition?.source.name })} · {tafsir.data.edition?.source.attribution}</Text>
            {tafsir.data.entries.map((e, i) => <Text key={i}>{e.text}</Text>)}
          </Card>
        </>
      )}
      {(kids.data ?? []).map((k) => (
        <Card key={k.id} padding={16} style={{ backgroundColor: c.goldT, gap: 6 }}>
          <Text variant="cap">{t('quranStudy.forChildren')}</Text>
          <Text weight="semibold">{k.title}</Text>
          <Text>{k.body}</Text>
        </Card>
      ))}
    </V2Screen>
  );
}
