import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useMissions } from '@/api/hooks';
import { MissionCard } from '@/components/AnalyticsParts';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Text } from '@/ui';

/** F-114: missions set by a teacher or a parent. Shared totals only; no chat, no list of other learners. */
export default function MissionsScreen() {
  const { t } = useTranslation();
  const q = useMissions();

  return (
    <V2Screen edges={['bottom']} refreshing={q.isRefetching} onRefresh={() => q.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('platform.missionsTitle')} size="h2" />
        {q.isLoading ? <V2Loading /> : !q.data ? <V2Error error={q.error} onRetry={() => q.refetch()} /> : null}
        {q.data && q.data.length === 0 ? <Text tone="muted" testID="no-missions">{t('platform.noMissions')}</Text> : null}
        {q.data?.map((m) => <MissionCard key={m.id} m={m} />)}
      </View>
    </V2Screen>
  );
}
