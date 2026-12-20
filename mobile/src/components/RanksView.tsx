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
import { Avatar, Button, Card, CurvedHeader, IconTile, Meter, Podium, SegmentedControl, Text, type PodiumEntry } from '@/ui';

const initialsOf = (name: string) =>
  name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w.charAt(0))
    .join('')
    .toUpperCase();

/**
 * Ranks (Redesign v2 board M05): page title, All time / This week segments, the podium and the list, the hide-me privacy hint, then the
 * learner's level card. The board's Friends / Class / School / Global scopes, contests and "Invite a friend" do not exist in the app or
 * the API, so they are left out.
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
        <CurvedHeader back={back} title={t('tabs.ranks')} />
        <View style={{ paddingHorizontal: 20, paddingTop: 8, gap: 12 }}>
          <SegmentedControl
            label={t('play.leaderboard')}
            value={period}
            onChange={setPeriod}
            options={[
              { value: 'all', label: t('play.leaderboardAll') },
              { value: 'week', label: t('play.leaderboardWeek') },
            ]}
          />
          {board.data?.available !== false && board.data?.opted_in === false ? (
            // F-081: listing is opt-in; tell an unlisted adult where to change it.
            <Card style={{ gap: 8 }}>
              <Text>{t('ranks.notListed')}</Text>
              <Button label={t('ranks.changeInProfile')} variant="quiet" size="sm" onPress={() => router.navigate('/profile')} />
            </Card>
          ) : null}
          {board.isLoading ? (
            <V2Loading />
          ) : board.isError && !board.data ? (
            <V2Error error={board.error} onRetry={() => board.refetch()} />
          ) : board.data?.available === false ? (
            // F-081: child accounts have no leaderboard.
            <Card style={{ alignItems: 'center', gap: 4, paddingVertical: 28 }}>
              <V2Empty icon="trophy" title={t('ranks.adultsOnlyTitle')} body={t('ranks.adultsOnlyBody')} />
            </Card>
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
          {p ? (
            <Card padding={14} style={{ flexDirection: 'row', alignItems: 'center', gap: 14 }}>
              <IconTile icon="trophy" tone="gold" size={44} />
              <View style={{ flex: 1, gap: 6 }}>
                <Text weight="semibold" style={{ fontVariant: ['tabular-nums'] }}>
                  {t('play.level', { level: p.level })} · {t('play.points', { count: p.points })}
                </Text>
                <Meter value={p.level_progress_percent} tone="gold" label={t('play.toNext', { count: p.points_to_next_level, level: p.level + 1 })} />
                <Text variant="sm" tone="muted">
                  {t('play.toNext', { count: p.points_to_next_level, level: p.level + 1 })}
                </Text>
              </View>
            </Card>
          ) : null}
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
              style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 48, paddingHorizontal: 6, borderRadius: 12, backgroundColor: e.is_me ? c.tealT : 'transparent', borderBottomWidth: i === rest.length - 1 ? 0 : 1, borderBottomColor: c.line }}>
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
