import { router } from 'expo-router';
import { useState } from 'react';
import { RefreshControl, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLeaderboard, useProgress } from '@/api/hooks';
import type { LeaderboardEntry, LeaderboardPeriod } from '@/api/types';
import { V2Empty, V2Error, V2Loading } from '@/components/V2Screen';
import { useCurrentLesson } from '@/hooks/useCurrentLesson';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { useTheme } from '@/theme';
import { Avatar, Button, Card, CurvedHeader, Podium, SegmentedControl, Text, type PodiumEntry, AmbientBackground } from '@/ui';

const initialsOf = (name: string) =>
  name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w.charAt(0))
    .join('')
    .toUpperCase();

/**
 * Ranks (V3): curved header, a level hero (level, points to next level), All time / This week tabs, then the board or an empty state with a
 * call to action. Keeps the podium, the list and the hide-me privacy hint. Friends, School and contests are Later.
 */
export function RanksView({ back = false }: { back?: boolean }) {
  const { t } = useTranslation();
  const c = useTheme();
  const [period, setPeriod] = useState<LeaderboardPeriod>('all');
  const board = useLeaderboard(period);
  const progress = useProgress();
  const current = useCurrentLesson();
  const entries = board.data?.entries ?? [];
  const p = progress.data;

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <AmbientBackground />
      <ScrimScrollView
        contentContainerStyle={{ paddingBottom: 120 }}
        refreshControl={
          <RefreshControl
            refreshing={board.isRefetching && !board.isLoading}
            onRefresh={() => {
              void board.refetch();
              void progress.refetch();
            }}
            tintColor={c.teal}
            colors={[c.teal]}
          />
        }>
        <CurvedHeader back={back} title={t('play.leaderboard')} subtitle={t('ranks.subtitle')} overlap={48} />
        <View style={{ padding: 20, gap: 14 }}>
          {p ? (
            <Card padding={18} style={{ flexDirection: 'row', alignItems: 'center', gap: 14, marginTop: -64, borderRadius: 24, boxShadow: `0px 12px 28px -12px rgba(${c.shadowRgb}, 0.35)` }}>
              <View style={{ width: 56, height: 56, borderRadius: 28, backgroundColor: c.gold, alignItems: 'center', justifyContent: 'center' }}>
                <Text weight="bold" color={c.inkSurface} style={{ fontSize: 22, lineHeight: 28, fontVariant: ['tabular-nums'] }}>
                  {p.level}
                </Text>
              </View>
              <View style={{ flex: 1, gap: 6 }}>
                <Text weight="semibold">
                  {t('play.level', { level: p.level })}
                </Text>
                <View
                  accessible
                  accessibilityRole="progressbar"
                  accessibilityLabel={t('play.toNext', { count: p.points_to_next_level, level: p.level + 1 })}
                  accessibilityValue={{ min: 0, max: 100, now: p.level_progress_percent }}
                  style={{ height: 6, borderRadius: 4, backgroundColor: c.tealT, overflow: 'hidden' }}>
                  <View style={{ width: `${Math.max(2, Math.min(100, p.level_progress_percent))}%`, height: 6, borderRadius: 4, backgroundColor: c.gold }} />
                </View>
                <Text variant="sm" tone="muted">
                  {t('play.toNext', { count: p.points_to_next_level, level: p.level + 1 })}
                </Text>
              </View>
            </Card>
          ) : null}
          <SegmentedControl
            value={period}
            onChange={setPeriod}
            options={[
              { value: 'all', label: t('play.leaderboardAll') },
              { value: 'week', label: t('play.leaderboardWeek') },
            ]}
          />
          {board.isLoading ? (
            <V2Loading />
          ) : board.isError && !board.data ? (
            <V2Error error={board.error} onRetry={() => board.refetch()} />
          ) : entries.length === 0 ? (
            <Card style={{ alignItems: 'center', gap: 4, paddingVertical: 28 }}>
              <V2Empty
                icon="trophy"
                title={t('ranks.emptyTitle')}
                body={t('ranks.emptyBody')}
                action={current.href ? t('ranks.startLesson') : t('home.browse')}
                onAction={() => (current.href ? router.push(current.href) : router.push('/courses'))}
              />
            </Card>
          ) : (
            <RanksBoard entries={entries} />
          )}
        </View>
      </ScrimScrollView>
    </View>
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
              style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 48, paddingHorizontal: 6, borderRadius: 12, backgroundColor: e.is_me ? c.tealT : 'transparent', borderBottomWidth: i === rest.length - 1 ? 0 : 1, borderBottomColor: c.line, borderStyle: 'dashed' }}>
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
