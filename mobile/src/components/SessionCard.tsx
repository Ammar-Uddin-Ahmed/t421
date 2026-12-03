import { useEffect, useState } from 'react';
import { AccessibilityInfo, Animated, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { LiveSession } from '@/api/types';
import { countdown, dateTime } from '@/lib/format';
import { onDark, useTheme } from '@/theme';
import { Avatar, Button, Card, HeroPanel, Icon, Text } from '@/ui';

import { MetaLine, TrackLabel } from './CourseParts';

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

/** Pulsing dot for "live now". Still when the system asks to reduce motion. */
function PulseDot({ color }: { color: string }) {
  const [scale] = useState(() => new Animated.Value(1));
  const [reduce, setReduce] = useState(false);
  useEffect(() => {
    AccessibilityInfo.isReduceMotionEnabled()
      .then(setReduce)
      .catch(() => {});
    const sub = AccessibilityInfo.addEventListener('reduceMotionChanged', setReduce);
    return () => sub.remove();
  }, []);
  useEffect(() => {
    if (reduce) {
      scale.setValue(1);
      return;
    }
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(scale, { toValue: 1.8, duration: 800, useNativeDriver: true }),
        Animated.timing(scale, { toValue: 1, duration: 800, useNativeDriver: true }),
      ]),
    );
    loop.start();
    return () => loop.stop();
  }, [scale, reduce]);
  return (
    <View style={{ width: 10, height: 10, alignItems: 'center', justifyContent: 'center' }}>
      <Animated.View style={{ position: 'absolute', width: 10, height: 10, borderRadius: 5, backgroundColor: color, opacity: 0.3, transform: [{ scale }] }} />
      <View style={{ width: 8, height: 8, borderRadius: 4, backgroundColor: color }} />
    </View>
  );
}

/** Status marker: a dot plus a word, never colour alone. */
export function StatusDot({ phase, onPanel = false }: { phase: SessionPhase; onPanel?: boolean }) {
  const c = useTheme();
  const { t } = useTranslation();
  const color = onPanel ? c.onBrand : phase === 'live' ? c.ok : phase === 'upcoming' ? c.goldX : c.ink2;
  const label = phase === 'live' ? t('live.liveNow') : phase === 'upcoming' ? t('live.scheduled') : t('live.ended');
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
      {phase === 'live' ? <PulseDot color={color} /> : <View style={{ width: 8, height: 8, borderRadius: 4, backgroundColor: color }} />}
      <Text variant="sm" weight="semibold" color={color}>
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

/** Live class card (v2). Join opens 10 minutes before the start; ended classes offer the recording when there is one. */
export function SessionCard({ session, now, onJoin, joining, onRecording, featured, trackCode, courseTitle }: Props) {
  const c = useTheme();
  const { t } = useTranslation();
  const code = trackCode ?? session.cohort?.track_code;
  const quran = code === 'quran';
  const phase = sessionPhase(session, now);
  const joinable = phase !== 'ended' && canJoin(session, now);
  const title = courseTitle ?? session.cohort?.course_title;
  const when = phase === 'live' ? t('live.liveNow') : t('live.startsIn', { time: countdown(session.starts_at, now) });

  if (featured) {
    return (
      <HeroPanel tone={quran ? 'em' : 'teal'} padding={20} style={{ gap: 12 }}>
        <TrackLabel code={code} onPanel />
        <View style={{ gap: 2 }}>
          <Text variant="cap" color={onDark.text2}>
            {t('home.nextLive')}
          </Text>
          <Text variant="h2" color={c.onBrand}>
            {session.title}
          </Text>
          {title ? (
            <Text color={onDark.soft} numberOfLines={1}>
              {title}
            </Text>
          ) : null}
        </View>
        <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
          <View style={{ flex: 1, gap: 2 }}>
            <Text variant="sm" color={onDark.soft}>
              {dateTime(session.starts_at)}
            </Text>
            <Text variant="h3" color={c.onBrand}>
              {when}
            </Text>
          </View>
          <Button
            label={t('live.join')}
            icon="video"
            variant="gold"
            press
            onPress={() => onJoin(session.id)}
            disabled={!joinable}
            loading={joining}
            accessibilityLabel={`${t('live.join')} ${session.title}`}
          />
        </View>
        {!joinable && phase === 'upcoming' ? (
          <Text variant="sm" color={onDark.text2}>
            {t('live.opensSoon')}
          </Text>
        ) : null}
      </HeroPanel>
    );
  }

  return (
    <Card style={{ gap: 12, padding: 16, borderColor: phase === 'live' ? c.ok : c.line, borderWidth: phase === 'live' ? 2 : 1 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
        <StatusDot phase={phase} />
        <TrackLabel code={code} />
      </View>
      <View style={{ gap: 2 }}>
        <Text variant="h3">{session.title}</Text>
        {title ? (
          <Text variant="sm" tone="muted" numberOfLines={1}>
            {title}
          </Text>
        ) : null}
      </View>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 16 }}>
        <MetaLine icon="calendar" label={dateTime(session.starts_at)} />
        <MetaLine icon="gauge" label={t('common.minutes', { count: session.duration_minutes })} />
      </View>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
        {session.tutor ? (
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, flex: 1 }}>
            <Avatar initials={session.tutor.initials} size="s" label={session.tutor.name} />
            <Text variant="sm" numberOfLines={1} style={{ flexShrink: 1 }}>
              {session.tutor.name}
            </Text>
          </View>
        ) : (
          <View style={{ flex: 1 }} />
        )}
        {phase === 'ended' ? (
          session.recording_url && onRecording ? (
            <Button label={t('live.recording')} size="sm" variant="quiet" icon="play" onPress={() => onRecording(session.recording_url!)} />
          ) : null
        ) : (
          <View style={{ alignItems: 'flex-end', gap: 4 }}>
            <Button
              label={t('live.join')}
              size="sm"
              variant={quran ? 'em' : 'primary'}
              press
              icon="video"
              disabled={!joinable}
              loading={joining}
              accessibilityLabel={`${t('live.join')} ${session.title}`}
              onPress={() => onJoin(session.id)}
            />
            {phase === 'upcoming' ? (
              <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>
                {when}
              </Text>
            ) : null}
          </View>
        )}
      </View>
      {phase === 'upcoming' && !joinable ? (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
          <Icon name="info" size={16} color={c.ink2} />
          <Text variant="sm" tone="muted" style={{ flex: 1 }}>
            {t('live.opensSoon')}
          </Text>
        </View>
      ) : null}
    </Card>
  );
}
