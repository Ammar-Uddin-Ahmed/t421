/** Tajweed colour key (F-004) and course outline (F-014). Lessons open only once scholars approve and publish them. */
import { useQuery } from '@tanstack/react-query';
import { Stack } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { Legend, QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { QuranApi } from '@/lib/quranStudy';
import { Card, Text } from '@/ui';

export default function TajweedScreen() {
  return (
    <QuranGate>
      <Tajweed />
    </QuranGate>
  );
}

function Tajweed() {
  const { t } = useTranslation();
  const q = useQuery({ queryKey: ['quran-tajweed'], queryFn: QuranApi.tajweed });
  const d = q.data;
  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.tajweed') }} />
      {q.isLoading ? (
        <V2Loading />
      ) : q.isError || !d ? (
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      ) : (
        <>
          <Card padding={14} style={{ gap: 8 }}>
            <Text variant="h3" role="heading">{t('quranStudy.legend')}</Text>
            {d.status !== 'approved_source' && d.status !== 'approved_engine' ? <Text variant="sm" tone="muted" testID="tajweed-status">{t('quranStudy.tajweedPending')}</Text> : null}
            <Legend items={d.legend} />
          </Card>
          <Text variant="h3" role="heading">{d.course.title ?? t('quranStudy.course')}</Text>
          {!d.course.available ? <Text tone="muted">{t('quranStudy.courseMissing')}</Text> : null}
          {d.course.modules.map((m) => (
            <Card key={m.title} padding={14} style={{ gap: 8 }}>
              <Text weight="semibold">{m.title}</Text>
              {m.lessons.map((l) => (
                <Card key={l.id} padding={10} style={{ gap: 4 }}>
                  <Text>{l.title}</Text>
                  {l.status === 'published' ? (
                    <>
                      <Text>{l.body}</Text>
                      {l.reviewers.length ? <Text variant="sm" tone="muted">{t('quranStudy.reviewedBy', { names: l.reviewers.join(', ') })}</Text> : null}
                    </>
                  ) : (
                    <Text variant="sm" tone="muted">{t('quranStudy.inReview')}</Text>
                  )}
                </Card>
              ))}
            </Card>
          ))}
        </>
      )}
    </V2Screen>
  );
}
