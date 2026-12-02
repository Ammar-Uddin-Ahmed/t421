import { useEffect, useState } from 'react';
import { Animated, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { LiveSession } from '@/api/types';
import { countdown, dateTime } from '@/lib/format';
import { space, useShadow, useTheme, useTrackPalette } from '@/theme';

import { Button } from './Button';
import { Avatar, Card, HeroGlow, MetaItem, TrackBadge } from './primitives';
import { Text } from './Text';

export type SessionPhase = 'live' | 'upcoming' | 'ended';

export function sessionPhase(s: LiveSession, now: number): SessionPhase {
  const start = new Date(s.starts_at).getTime();
  const end = new Date(s.ends_at).getTime();
  if (s.status === 'ended' || s.status === 'cancelled' || now > end) return 'ended';
  if (s.is_live || (now >= start && now <= end)) return 'live';
  return 'upcoming';
}

/** Join opens 10 minutes before start (mirrors LiveSession::isJoinable on the server). */
export function canJoin(s: LiveSession, now: number): boolean {
  const start = new Date(s.starts_at).getTime();
  const end = new Date(s.ends_at).getTime();
  return s.is_joinable || (now >= start - 10 * 60_000 && now <= end && s.status !== 'cancelled' && s.status !== 'ended');
}

function PulseDot({ color }: { color: string }) {
  const [scale] = useState(() => new Animated.Value(1));
  useEffect(() => {
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(scale, { toValue: 1.8, duration: 800, useNativeDriver: true }),
        Animated.timing(scale, { toValue: 1, duration: 800, useNativeDriver: true }),
      ]),
    );
    loop.start();
    return () => loop.stop();
  }, [scale]);
  return (
    <View style={{ width: 10, height: 10, alignItems: 'center', justifyContent: 'center' }}>
      <Animated.View style={{ position: 'absolute', width: 10, height: 10, borderRadius: 5, backgroundColor: color, opacity: 0.3, transform: [{ scale }] }} />
      <View style={{ width: 8, height: 8, borderRadius: 4, backgroundColor: color }} />
    </View>
  );
}

export function StatusDot({ phase }: { phase: SessionPhase }) {
  const colors = useTheme();
  const { t } = useTranslation();
  const color = phase === 'live' ? colors.success : phase === 'upcoming' ? colors.warning : colors.subtle;
  const label = phase === 'live' ? t('live.liveNow') : phase === 'upcoming' ? t('live.scheduled') : t('live.ended');
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
      {phase === 'live' ? <PulseDot color={color} /> : <View style={{ width: 8, height: 8, borderRadius: 4, backgroundColor: color }} />}
      <Text variant="caption" weight="semibold" color={color}>
        {label}
      </Text>
    </View>
  );
}

type Props = {
  session: LiveSession;
  now: number;
  onJoin: (id: number) => void;
  joining?: boolean;
  onRecording?: (url: string) => void;
  /** Prominent variant for the Home screen. */
  featured?: boolean;
  trackCode?: string | null;
  courseTitle?: string | null;
};

export function SessionCard({ session, now, onJoin, joining, onRecording, featured, trackCode, courseTitle }: Props) {
  const colors = useTheme();
  const { t } = useTranslation();
  const code = trackCode ?? session.cohort?.track_code;
  const p = useTrackPalette(code);
  const phase = sessionPhase(session, now);
  const shadow = useShadow();
  const joinable = phase !== 'ended' && canJoin(session, now);
  const title = courseTitle ?? session.cohort?.course_title;

  if (featured) {
    return (
      <View style={{ borderRadius: 28, backgroundColor: p.deep, padding: space.lg - 2, gap: space.md - 4, overflow: 'hidden', ...shadow.raised }}>
        <View style={{ position: 'absolute', top: -60, end: -50, width: 200, height: 200, borderRadius: 100, backgroundColor: p.from, opacity: 0.7 }} />
        <View style={{ position: 'absolute', bottom: -70, start: -40, width: 160, height: 160, borderRadius: 80, backgroundColor: p.to, opacity: 0.8 }} />
        <HeroGlow />
        {code === 'quran' ? (
          <View style={{ position: 'absolute', top: 24, end: 24, width: 44, height: 44, borderRadius: 10, borderWidth: 2, borderColor: p.accent, transform: [{ rotate: '45deg' }], opacity: 0.8 }} />
        ) : null}
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm }}>
          <TrackBadge code={code} inverted />
        </View>
        <View style={{ gap: 2 }}>
          <Text variant="caption" weight="semibold" color="rgba(255,255,255,0.75)">
            {t('home.nextLive').toUpperCase()}
          </Text>
          <Text variant="h3" weight="bold" color={colors.onBrand}>
            {session.title}
          </Text>
          {title ? (
            <Text color="rgba(255,255,255,0.85)" numberOfLines={1}>
              {title}
            </Text>
          ) : null}
        </View>
        <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: space.sm }}>
          <View style={{ flex: 1, gap: 2 }}>
            <Text variant="small" color="rgba(255,255,255,0.85)">
              {dateTime(session.starts_at)}
            </Text>
            <Text variant="title" weight="bold" color={colors.onBrand}>
              {phase === 'live' ? t('live.liveNow') : t('live.startsIn', { time: countdown(session.starts_at, now) })}
            </Text>
          </View>
          <Button
            title={t('live.join')}
            icon="videocam"
            variant="secondary"
            style={{ borderRadius: 14 }}
            onPress={() => onJoin(session.id)}
            disabled={!joinable}
            loading={joining}
            accessibilityLabel={`${t('live.join')} ${session.title}`}
          />
        </View>
        {!joinable && phase === 'upcoming' ? (
          <Text variant="caption" color="rgba(255,255,255,0.7)">
            {t('live.opensSoon')}
          </Text>
        ) : null}
      </View>
    );
  }

  return (
    <Card style={{ gap: space.sm }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
        <StatusDot phase={phase} />
        <TrackBadge code={code} />
      </View>
      <View>
        <Text variant="bodyLg" weight="semibold" color={colors.ink}>
          {session.title}
        </Text>
        {title ? (
          <Text variant="small" muted numberOfLines={1}>
            {title}
          </Text>
        ) : null}
      </View>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: space.md }}>
        <MetaItem icon="calendar-outline" label={dateTime(session.starts_at)} />
        <MetaItem icon="time-outline" label={t('common.minutes', { count: session.duration_minutes })} />
      </View>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: space.sm, marginTop: space.xxs }}>
        {session.tutor ? (
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.xs, flex: 1 }}>
            <Avatar label={session.tutor.initials} size={28} color={p.text} background={p.tint} />
            <Text variant="small" numberOfLines={1} style={{ flexShrink: 1 }}>
              {session.tutor.name}
            </Text>
          </View>
        ) : (
          <View style={{ flex: 1 }} />
        )}
        {phase === 'ended' ? (
          session.recording_url && onRecording ? (
            <Button title={t('live.recording')} size="sm" variant="secondary" icon="play-circle-outline" onPress={() => onRecording(session.recording_url!)} />
          ) : null
        ) : (
          <View style={{ alignItems: 'flex-end', gap: 2 }}>
            <Button
              title={t('live.join')}
              size="sm"
              variant="track"
              color={p.main}
              icon="videocam"
              disabled={!joinable}
              loading={joining}
              onPress={() => onJoin(session.id)}
            />
            {phase === 'upcoming' ? (
              <Text variant="caption" muted>
                {t('live.startsIn', { time: countdown(session.starts_at, now) })}
              </Text>
            ) : null}
          </View>
        )}
      </View>
    </Card>
  );
}
