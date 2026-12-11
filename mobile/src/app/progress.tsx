import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useMyAnalytics } from '@/api/hooks';
import { LearnerAnalyticsView } from '@/components/AnalyticsParts';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { SegmentedControl } from '@/ui';

/** F-115: the learner's own progress (time, lessons, quizzes, exams, attendance, next steps). No tracking SDK (F-090). */
export default function ProgressScreen() {
  const { t } = useTranslation();
  const [days, setDays] = useState<'7' | '30' | '90'>('30');
  const q = useMyAnalytics(Number(days));

  return (
    <V2Screen edges={['bottom']} refreshing={q.isRefetching} onRefresh={() => q.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('platform.progressTitle')} size="h2" />
        <SegmentedControl
          label={t('platform.lastDays', { days })}
          value={days}
          onChange={setDays}
          options={(['7', '30', '90'] as const).map((d) => ({ value: d, label: t('platform.lastDays', { days: d }) }))}
        />
        {q.isLoading ? <V2Loading /> : q.data ? <LearnerAnalyticsView a={q.data} /> : <V2Error error={q.error} onRetry={() => q.refetch()} />}
      </View>
    </V2Screen>
  );
}
