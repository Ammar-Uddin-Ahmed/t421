import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { RefreshControl, ScrollView, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLiveSessions } from '@/api/hooks';
import type { LiveSession } from '@/api/types';
import { canJoin, sessionPhase, SessionCard } from '@/components/SessionCard';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { countdown, dateTime } from '@/lib/format';
import { onDark, space, useTheme } from '@/theme';
import { Button, Card, CurvedHeader, HeroPanel, SegmentedControl, Text } from '@/ui';

/**
 * Classes (V3): curved header with the month, the next class highlighted in live green with its join state, the rest of the schedule as rows.
 * "Add to calendar" and "Remind me" from the design are not built: the app has no calendar or notification module, so they are left out.
 */
export default function Live() {
  const { t, i18n } = useTranslation();
  const c = useTheme();
  const [scope, setScope] = useState<'upcoming' | 'past'>('upcoming');
  const sessions = useLiveSessions(scope);
  const { join, joiningId } = useJoinSession();
  const now = useNow(30_000);

  const month = new Intl.DateTimeFormat(i18n.language, { month: 'long', year: 'numeric' }).format(new Date(now));
  const list: LiveSession[] = sessions.data ?? [];
  const next = scope === 'upcoming' ? list[0] : undefined;
  const rest = scope === 'upcoming' ? list.slice(1) : list;
  const joinable = next ? canJoin(next, now) : false;

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <ScrollView
        contentContainerStyle={{ paddingBottom: 32 }}
        refreshControl={<RefreshControl refreshing={sessions.isRefetching && !sessions.isLoading} onRefresh={() => void sessions.refetch()} tintColor={c.teal} colors={[c.teal]} />}>
        <CurvedHeader title={t('tabs.classes')} subtitle={t('live.subtitle')}>
          <View style={{ marginTop: 16, backgroundColor: onDark.chip, borderRadius: 16, padding: 12, alignItems: 'center' }}>
            <Text weight="semibold" tone="onFill">
              {month}
            </Text>
          </View>
        </CurvedHeader>

        <View style={{ padding: 16, gap: space.md }}>
          <SegmentedControl
            label={t('live.title')}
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
          ) : list.length === 0 ? (
            <EmptyState icon="video" title={scope === 'upcoming' ? t('live.emptyUpcoming') : t('live.emptyPast')} />
          ) : (
            <>
              {next ? (
                <HeroPanel tone="live" padding={18} style={{ borderRadius: 24, gap: 6 }}>
                  <Text variant="cap" color={onDark.soft}>
                    {sessionPhase(next, now) === 'live' ? t('live.liveNow') : t('home.nextLive')}
                  </Text>
                  <Text weight="semibold" tone="onFill" style={{ fontSize: 20, lineHeight: 26 }}>
                    {next.title}
                  </Text>
                  <Text variant="sm" color={onDark.soft}>
                    {[next.cohort?.course_title, dateTime(next.starts_at)].filter(Boolean).join(' · ')}
                  </Text>
                  <Text variant="sm" weight="semibold" tone="onFill">
                    {sessionPhase(next, now) === 'live' ? t('live.liveNow') : t('live.startsIn', { time: countdown(next.starts_at, now) })}
                  </Text>
                  <View style={{ marginTop: 8 }}>
                    <Button
                      label={t('live.join')}
                      icon="video"
                      variant="gold"
                      press
                      disabled={!joinable}
                      loading={joiningId === next.id}
                      onPress={() => join(next.id)}
                      accessibilityLabel={`${t('live.join')} ${next.title}`}
                    />
                    {!joinable ? (
                      <Text variant="sm" color={onDark.soft} style={{ marginTop: 8 }}>
                        {t('live.opensSoon')}
                      </Text>
                    ) : null}
                  </View>
                </HeroPanel>
              ) : null}

              {rest.length > 0 ? (
                scope === 'upcoming' ? (
                  <Card padding={0} style={{ borderRadius: 24, overflow: 'hidden' }}>
                    {rest.map((s, i) => (
                      <View
                        key={s.id}
                        accessible
                        accessibilityLabel={`${s.title}, ${s.cohort?.course_title ?? ''}, ${dateTime(s.starts_at)}`}
                        style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 64, paddingHorizontal: 16, paddingVertical: 12, borderBottomWidth: i === rest.length - 1 ? 0 : 1, borderBottomColor: c.line }}>
                        <View style={{ flex: 1 }}>
                          <Text weight="semibold">{s.title}</Text>
                          {s.cohort?.course_title ? (
                            <Text variant="sm" tone="muted" numberOfLines={1}>
                              {s.cohort.course_title}
                            </Text>
                          ) : null}
                        </View>
                        <Text weight="semibold" variant="sm">
                          {dateTime(s.starts_at)}
                        </Text>
                      </View>
                    ))}
                  </Card>
                ) : (
                  <View style={{ gap: space.sm }}>
                    {rest.map((s) => (
                      <SessionCard key={s.id} session={s} now={now} onJoin={join} joining={joiningId === s.id} onRecording={(url) => WebBrowser.openBrowserAsync(url)} />
                    ))}
                  </View>
                )
              ) : null}
            </>
          )}
        </View>
      </ScrollView>
    </View>
  );
}
