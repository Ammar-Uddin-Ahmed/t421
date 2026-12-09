import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { Pressable, RefreshControl, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLiveSessions } from '@/api/hooks';
import type { LiveSession } from '@/api/types';
import { FeatureGate } from '@/components/FeatureGate';
import { OrnamentEyebrow } from '@/components/Riwaq';
import { canJoin, sessionPhase, SessionCard } from '@/components/SessionCard';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { countdown, dateTime } from '@/lib/format';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { space, useTheme } from '@/theme';
import { Button, Card, Chip, CurvedHeader, IconTile, SegmentedControl, Text } from '@/ui';

/**
 * Live (Redesign v2 board M07 styling): page title, the next class as a card with its join state, a seven-day date strip (days that have a real class carry a dot; tapping a day shows only that day's classes), the schedule as icon rows.
 * The board's expert cards, ratings, prices, booking and filters are not built (expert booking is off), so they are left out.
 * "Add to calendar" and "Remind me" from the design are not built: the app has no calendar or notification module, so they are left out.
 */
/** G-1: live classes exist only while the live_sessions server flag is on; the server refuses child accounts. */
export default function GuardedLive() {
  return (
    <FeatureGate name="live_sessions" fallback="/">
      <Live />
    </FeatureGate>
  );
}

function Live() {
  const { t, i18n } = useTranslation();
  const c = useTheme();
  const [scope, setScope] = useState<'upcoming' | 'past'>('upcoming');
  const sessions = useLiveSessions(scope);
  const { join, joiningId } = useJoinSession();
  const now = useNow(30_000);

  const dayKey = (d: Date) => `${d.getFullYear()}-${d.getMonth()}-${d.getDate()}`;
  const month = new Intl.DateTimeFormat(i18n.language, { month: 'long', year: 'numeric' }).format(new Date(now));
  const list: LiveSession[] = sessions.data ?? [];
  const next = scope === 'upcoming' ? list[0] : undefined;
  const rest = scope === 'upcoming' ? list.slice(1) : list;
  const joinable = next ? canJoin(next, now) : false;
  const [picked, setPicked] = useState<string | null>(null);
  const days = Array.from({ length: 7 }, (_, i) => new Date(now + i * 86_400_000));
  const busy = new Set(list.map((x) => dayKey(new Date(x.starts_at))));
  const shown = scope === 'upcoming' && picked ? rest.filter((x) => dayKey(new Date(x.starts_at)) === picked) : rest;
  const weekday = new Intl.DateTimeFormat(i18n.language, { weekday: 'short' });

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <ScrimScrollView
        contentContainerStyle={{ paddingBottom: 120 }}
        refreshControl={<RefreshControl refreshing={sessions.isRefetching && !sessions.isLoading} onRefresh={() => void sessions.refetch()} tintColor={c.teal} colors={[c.teal]} />}>
        <CurvedHeader title={t('live.title')} subtitle={t('live.subtitle')} />

        <View style={{ paddingHorizontal: 20, paddingTop: 8, gap: space.md }}>
          {sessions.isLoading ? (
            <LoadingState />
          ) : sessions.isError && !sessions.data ? (
            <ErrorState error={sessions.error} onRetry={() => sessions.refetch()} />
          ) : list.length === 0 ? (
            <EmptyState icon="video" title={scope === 'upcoming' ? t('live.emptyUpcoming') : t('live.emptyPast')} />
          ) : (
            <>
              {next ? (
                <Card padding={16} style={{ gap: 6, backgroundColor: c.card, borderTopWidth: 3, borderTopColor: c.gold }}>
                  <OrnamentEyebrow label={sessionPhase(next, now) === 'live' ? t('live.liveNow') : t('home.nextLive')} />
                  <Text weight="semibold" style={{ fontSize: 20, lineHeight: 26 }}>
                    {next.title}
                  </Text>
                  <Text variant="sm" tone="muted">
                    {[next.cohort?.course_title, dateTime(next.starts_at)].filter(Boolean).join(' · ')}
                  </Text>
                  <Text variant="sm" weight="semibold" tone="gold">
                    {sessionPhase(next, now) === 'live' ? t('live.liveNow') : t('live.startsIn', { time: countdown(next.starts_at, now) })}
                  </Text>
                  <View style={{ marginTop: 8 }}>
                    <Button
                      label={t('live.join')}
                      icon="video"
                      variant="gold"
                      disabled={!joinable}
                      loading={joiningId === next.id}
                      onPress={() => join(next.id)}
                      accessibilityLabel={`${t('live.join')} ${next.title}`}
                    />
                    {!joinable ? (
                      <Text variant="sm" tone="muted" style={{ marginTop: 8 }}>
                        {t('live.opensSoon')}
                      </Text>
                    ) : null}
                  </View>
                </Card>
              ) : null}

              <SegmentedControl
                label={t('live.title')}
                value={scope}
                onChange={setScope}
                options={[
                  { value: 'upcoming', label: t('live.upcoming') },
                  { value: 'past', label: t('live.past') },
                ]}
              />

              {scope === 'upcoming' ? (
                <View>
                  <Text variant="h3" accessibilityRole="header" style={{ marginBottom: 10 }}>
                    {month}
                  </Text>
                  <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
                    {days.map((d) => {
                      const k = dayKey(d);
                      const on = picked === k;
                      return (
                        <Pressable
                          key={k}
                          onPress={() => setPicked(on ? null : k)}
                          accessibilityRole="button"
                          accessibilityState={{ selected: on }}
                          accessibilityLabel={new Intl.DateTimeFormat(i18n.language, { weekday: 'long', day: 'numeric', month: 'long' }).format(d)}
                          style={{ width: 46, minHeight: 64, paddingVertical: 9, alignItems: 'center', borderRadius: 16, borderWidth: on ? 2 : 0, borderColor: c.teal, backgroundColor: on ? c.tealT : 'transparent' }}>
                          <Text weight="semibold" style={{ fontSize: 17, lineHeight: 22 }}>{d.getDate()}</Text>
                          <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>{weekday.format(d)}</Text>
                          <View style={{ width: 5, height: 5, borderRadius: 3, marginTop: 3, backgroundColor: busy.has(k) ? c.gold : 'transparent' }} />
                        </Pressable>
                      );
                    })}
                  </View>
                </View>
              ) : null}

              {scope === 'upcoming' && picked && shown.length === 0 ? (
                <Text tone="muted" align="center">
                  {t('live.emptyUpcoming')}
                </Text>
              ) : null}

              {shown.length > 0 ? (
                scope === 'upcoming' ? (
                  <View style={{ gap: 10 }}>
                    {shown.map((s) => (
                      <Card key={s.id} padding={12} style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 64 }} accessibilityLabel={`${s.title}, ${s.cohort?.course_title ?? ''}, ${dateTime(s.starts_at)}`}>
                        <IconTile icon="calendar" size={44} />
                        <View style={{ flex: 1 }}>
                          <Text weight="semibold">{s.title}</Text>
                          {s.cohort?.course_title ? (
                            <Text variant="sm" tone="muted" numberOfLines={1}>
                              {s.cohort.course_title}
                            </Text>
                          ) : null}
                        </View>
                        <Chip tone="gold" label={dateTime(s.starts_at)} />
                      </Card>
                    ))}
                  </View>
                ) : (
                  <View style={{ gap: space.sm }}>
                    {shown.map((s) => (
                      <SessionCard key={s.id} session={s} now={now} onJoin={join} joining={joiningId === s.id} onRecording={(url) => WebBrowser.openBrowserAsync(url)} />
                    ))}
                  </View>
                )
              ) : null}
            </>
          )}
        </View>
      </ScrimScrollView>
    </View>
  );
}
