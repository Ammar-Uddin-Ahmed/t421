/** Duas and adhkar (F-023): scholar-approved, published board content only, each with its source citation. */
import { useQuery } from '@tanstack/react-query';
import { Stack } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { QuranGate } from '@/components/QuranStudyParts';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { QuranApi } from '@/lib/quranStudy';
import { Card, Text } from '@/ui';

export default function DuasScreen() {
  return (
    <QuranGate flag="duas_adhkar">
      <Duas />
    </QuranGate>
  );
}

function Duas() {
  const { t } = useTranslation();
  const q = useQuery({ queryKey: ['quran-adhkar'], queryFn: QuranApi.adhkar });
  return (
    <V2Screen edges={[]} gap={10} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.duas') }} />
      {q.isLoading ? (
        <V2Loading />
      ) : q.isError ? (
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      ) : (q.data ?? []).length === 0 ? (
        <V2Empty icon="book" title={t('quranStudy.duasEmpty')} />
      ) : (
        (q.data ?? []).map((x) => (
          <Card key={x.id} padding={14} style={{ gap: 6 }}>
            <Text weight="semibold">{x.title}</Text>
            {x.arabic ? <Text quran align="end" style={{ fontSize: 24, lineHeight: 46, writingDirection: 'rtl' }}>{x.arabic}</Text> : null}
            <Text>{x.meaning}</Text>
            <Text variant="sm" tone="muted">{[x.citation, x.source].filter(Boolean).join(' · ')}</Text>
          </Card>
        ))
      )}
    </V2Screen>
  );
}
