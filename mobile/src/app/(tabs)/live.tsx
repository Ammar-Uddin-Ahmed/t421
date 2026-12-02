import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLiveSessions } from '@/api/hooks';
import { PageHeader, Screen } from '@/components/Screen';
import { SegmentedControl } from '@/components/SegmentedControl';
import { SessionCard } from '@/components/SessionCard';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { space } from '@/theme';

export default function Live() {
  const { t } = useTranslation();
  const [scope, setScope] = useState<'upcoming' | 'past'>('upcoming');
  const sessions = useLiveSessions(scope);
  const { join, joiningId } = useJoinSession();
  const now = useNow(30_000);

  return (
    <Screen tabs refreshing={sessions.isRefetching} onRefresh={() => sessions.refetch()}>
      <PageHeader title={t('live.title')} />
      <SegmentedControl
        value={scope}
        onChange={setScope}
        options={[
          { value: 'upcoming', label: t('live.upcoming') },
          { value: 'past', label: t('live.past') },
        ]}
      />
      {sessions.isLoading ? (
        <LoadingState />
      ) : sessions.isError && !sessions.data ? (
        <ErrorState error={sessions.error} onRetry={() => sessions.refetch()} />
      ) : sessions.data && sessions.data.length > 0 ? (
        <View style={{ gap: space.sm }}>
          {sessions.data.map((s) => (
            <SessionCard
              key={s.id}
              session={s}
              now={now}
              onJoin={join}
              joining={joiningId === s.id}
              onRecording={(url) => WebBrowser.openBrowserAsync(url)}
            />
          ))}
        </View>
      ) : (
        <EmptyState icon="videocam-outline" title={scope === 'upcoming' ? t('live.emptyUpcoming') : t('live.emptyPast')} />
      )}
    </Screen>
  );
}
