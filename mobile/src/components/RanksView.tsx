import { router } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLeaderboard } from '@/api/hooks';
import type { LeaderboardEntry, LeaderboardPeriod } from '@/api/types';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Avatar, Button, Card, Podium, SegmentedControl, Text, type PodiumEntry } from '@/ui';
import { useTheme } from '@/theme';

const initialsOf = (name: string) =>
  name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w.charAt(0))
    .join('')
    .toUpperCase();

/** Ranks (mobile-05): period switch, podium for the top three, list, and the hide-me hint. Friends, School and contests are Later. */
export function RanksView({ title, edges }: { title?: boolean; edges?: ('top' | 'bottom')[] }) {
  const { t } = useTranslation();
  const [period, setPeriod] = useState<LeaderboardPeriod>('week');
  const board = useLeaderboard(period);
  const entries = board.data?.entries ?? [];

  return (
    <V2Screen edges={edges} gap={12} refreshing={board.isRefetching && !board.isLoading} onRefresh={() => void board.refetch()}>
      {title ? (
        <Text variant="h1" accessibilityRole="header" style={{ fontSize: 28, lineHeight: 33 }}>
          {t('tabs.ranks')}
        </Text>
      ) : null}
      <SegmentedControl
        value={period}
        onChange={setPeriod}
        options={[
          { value: 'week', label: t('play.leaderboardWeek') },
          { value: 'all', label: t('play.leaderboardAll') },
        ]}
      />
      {board.isLoading ? (
        <V2Loading />
      ) : board.isError && !board.data ? (
        <V2Error error={board.error} onRetry={() => board.refetch()} />
      ) : entries.length === 0 ? (
        <Card>
          <V2Empty icon="trophy" title={t('play.leaderboardEmpty')} />
        </Card>
      ) : (
        <RanksBoard entries={entries} />
      )}
    </V2Screen>
  );
}

/** Presentational board: podium for the top three, the rest as a list, then the hide-me hint. Plain props. */
export function RanksBoard({ entries }: { entries: LeaderboardEntry[] }) {
  const { t } = useTranslation();
  const c = useTheme();
  const podium: PodiumEntry[] = entries
    .filter((e) => e.rank <= 3)
    .map((e) => ({ rank: e.rank as 1 | 2 | 3, initials: initialsOf(e.name), name: e.name, me: e.is_me }));
  const rest = entries.filter((e) => e.rank > 3);
  return (
    <View style={{ gap: 12 }}>
      <Podium entries={podium} topLabel={t('play.top')} youLabel={t('play.you')} />
      {rest.length > 0 ? (
        <Card padding={0} style={{ paddingHorizontal: 14, paddingVertical: 4 }}>
          {rest.map((e, i) => (
            <View
              key={`${e.rank}-${e.name}`}
              accessible
              accessibilityLabel={`${e.rank}, ${e.is_me ? t('play.you') : e.name}, ${t('play.points', { count: e.points })}`}
              style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 44, borderBottomWidth: i === rest.length - 1 ? 0 : 1, borderBottomColor: c.line }}>
              <Text weight="semibold" style={{ width: 24, fontVariant: ['tabular-nums'] }}>
                {e.rank}
              </Text>
              <Avatar initials={initialsOf(e.name)} size="s" me={e.is_me} />
              <Text style={{ flex: 1 }} weight={e.is_me ? 'semibold' : 'regular'} tone={e.is_me ? 'teal' : 'ink'} numberOfLines={1}>
                {e.is_me ? t('play.you') : e.name}
              </Text>
              <Text weight="semibold" style={{ fontVariant: ['tabular-nums'] }}>
                {e.points}
              </Text>
            </View>
          ))}
        </Card>
      ) : null}
  <Text variant="sm" tone="muted">
    {t('ranks.hideHint')}
  </Text>
  <Button label={t('ranks.hideMe')} icon="eye-off" variant="quiet" size="sm" onPress={() => router.navigate('/profile')} />
    </View>
  );
}
