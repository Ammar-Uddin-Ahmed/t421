/** Mushaf page view (F-003): page breaks only from an approved layout edition; the text is the Tanzil text. */
import { useQuery } from '@tanstack/react-query';
import { Stack } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { NoSource, QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { QuranApi } from '@/lib/quranStudy';
import { useTheme } from '@/theme';
import { Button, Card, Text } from '@/ui';

export default function MushafScreen() {
  return (
    <QuranGate>
      <Mushaf />
    </QuranGate>
  );
}

function Mushaf() {
  const c = useTheme();
  const { t } = useTranslation();
  const [page, setPage] = useState(1);
  const q = useQuery({ queryKey: ['quran-page', page], queryFn: () => QuranApi.page(page) });
  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.mushaf') }} />
      {q.isLoading ? (
        <V2Loading />
      ) : q.isError || !q.data ? (
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      ) : !q.data.available ? (
        <NoSource what={t('quranStudy.mushafLayouts')} testID="mushaf-empty" />
      ) : (
        <>
          <Text variant="h3">{t('quranStudy.pageN', { n: page })}</Text>
          <Card padding={18} style={{ backgroundColor: c.quranGround }}>
            <Text quran align="end" style={{ fontSize: 24, lineHeight: 50, writingDirection: 'rtl' }}>
              {q.data.segments.flatMap((s) => s.verses.map((v) => `${v.bismillah ? `${v.bismillah}\n` : ''}${v.text} (${v.ayah}) `)).join('')}
            </Text>
          </Card>
          <Text variant="sm" tone="muted">{q.data.layout?.source.attribution}</Text>
          <View style={{ flexDirection: 'row', gap: 12 }}>
            <View style={{ flex: 1 }}><Button label={t('quranStudy.previous')} variant="quiet" full disabled={page <= 1} onPress={() => setPage(page - 1)} /></View>
            <View style={{ flex: 1 }}><Button label={t('quranStudy.next')} variant="gold" full disabled={page >= q.data.pages} onPress={() => setPage(page + 1)} /></View>
          </View>
        </>
      )}
    </V2Screen>
  );
}
