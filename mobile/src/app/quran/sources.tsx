/** F-001: where every part of the Quran app comes from: the Tanzil text with its checksum, and approved editions. */
import { Stack } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { NoSource, QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useQuranSources } from '@/lib/quranStudy';
import { Card, Text } from '@/ui';

export default function SourcesScreen() {
  return (
    <QuranGate>
      <Sources />
    </QuranGate>
  );
}

function Sources() {
  const { t } = useTranslation();
  const q = useQuranSources();
  const d = q.data;
  return (
    <V2Screen edges={[]} gap={10} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.sources') }} />
      <Text tone="muted">{t('quranStudy.sourcesIntro')}</Text>
      {q.isLoading ? (
        <V2Loading />
      ) : q.isError || !d ? (
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      ) : (
        <>
          <Card padding={14} style={{ gap: 4 }} testID="text-source">
            <Text weight="semibold">{t('quranStudy.quranText')}</Text>
            <Text>{d.text.credit}</Text>
            <Text variant="sm">{t('quranStudy.licence')}: {d.text.licence} · {t('quranStudy.version')}: {d.text.version ?? '-'}</Text>
            <Text variant="sm" tone="muted" selectable>{t('quranStudy.checksum')}: {d.text.checksum ?? '-'}</Text>
          </Card>
          {d.editions.length === 0 ? <NoSource what={`${t('quranStudy.translations')}, ${t('quranStudy.tafsir')}, ${t('quranStudy.recitation')}`} testID="sources-empty" /> : null}
          {d.editions.map((e) => (
            <Card key={e.code} padding={14} style={{ gap: 4 }}>
              <Text weight="semibold">{e.name} ({e.kind})</Text>
              <Text variant="sm">{[e.source.name, e.source.author, e.source.licence].filter(Boolean).join(' · ')}</Text>
              <Text variant="sm" tone="muted">{e.source.attribution}</Text>
            </Card>
          ))}
          <Text variant="sm" tone="muted">{d.tajweed.status === 'approved_source' || d.tajweed.status === 'approved_engine' ? '' : t('quranStudy.tajweedPending')}</Text>
        </>
      )}
    </V2Screen>
  );
}
