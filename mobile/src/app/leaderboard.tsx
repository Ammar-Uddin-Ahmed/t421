import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLeaderboard } from '@/api/hooks';
import type { LeaderboardPeriod } from '@/api/types';
import { Avatar, Card } from '@/components/primitives';
import { Screen } from '@/components/Screen';
import { SegmentedControl } from '@/components/SegmentedControl';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { space, useTheme } from '@/theme';

export default function Leaderboard() {
  const colors = useTheme();
  const { t } = useTranslation();
  const [period, setPeriod] = useState<LeaderboardPeriod>('all');
  const board = useLeaderboard(period);

  return (
    <Screen edges={['bottom']} refreshing={board.isRefetching && !board.isLoading} onRefresh={() => void board.refetch()}>
      <SegmentedControl
        value={period}
        onChange={setPeriod}
        options={[
          { value: 'all', label: t('play.leaderboardAll') },
          { value: 'week', label: t('play.leaderboardWeek') },
        ]}
      />

      {board.isLoading ? (
        <LoadingState style={{ paddingVertical: space.lg }} />
      ) : board.isError && !board.data ? (
        <ErrorState error={board.error} onRetry={() => board.refetch()} />
      ) : board.data && board.data.entries.length > 0 ? (
        <View style={{ gap: space.xs }}>
          {board.data.entries.map((entry) => (
            <Card
              key={`${entry.rank}-${entry.name}`}
              style={{
                flexDirection: 'row',
                alignItems: 'center',
                gap: space.sm,
                borderColor: entry.is_me ? colors.gold : colors.line,
                backgroundColor: entry.is_me ? colors.goldSoft : colors.surface,
              }}>
              <Text weight="bold" color={entry.rank <= 3 ? colors.gold : colors.subtle} style={{ width: 28, textAlign: 'center' }}>
                {entry.rank}
              </Text>
              <Avatar label={entry.name.slice(0, 1)} size={38} color={colors.onBrand} background={colors.btn} />
              <View style={{ flex: 1 }}>
                <Text weight="bold" color={colors.ink} numberOfLines={1}>
                  {entry.is_me ? `${entry.name} · ${t('play.you')}` : entry.name}
                </Text>
                <Text variant="caption" muted>
                  {t('play.level', { level: entry.level })}
                </Text>
              </View>
              <Text weight="bold" color={colors.ink}>
                {t('play.points', { count: entry.points })}
              </Text>
            </Card>
          ))}
        </View>
      ) : (
        <Card>
          <EmptyState icon="trophy-outline" title={t('play.leaderboardEmpty')} />
        </Card>
      )}
    </Screen>
  );
}
