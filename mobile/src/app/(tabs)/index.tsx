import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLiveSessions, useProgress } from '@/api/hooks';
import type { EnrollmentSummary, LiveSession, PathUnit } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { DailyGoalCard, StreakCard } from '@/components/GoalStreak';
import { MessageButton } from '@/components/MessageButton';
import { ProgressCard } from '@/components/ProgressCard';
import { canJoin, sessionPhase } from '@/components/SessionCard';
import { SectionTitle, V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useCurrentLesson } from '@/hooks/useCurrentLesson';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { countdown, dateTime } from '@/lib/format';
import { features } from '@/lib/features';
import { onDark, useTheme } from '@/theme';
import { Avatar, Button, Card, Chip, HeroPanel, Icon, IconTile, LogoMark, Meter, PathTimeline, SettingsRow, Text, type PathNode } from '@/ui';

/** Keeps the path short on a phone: the last finished unit, the current one and the next two. */
function pathWindow(units: PathUnit[]): PathUnit[] {
  const nowAt = units.findIndex((u) => u.state === 'now');
  if (nowAt === -1) return units.slice(-3);
  return units.slice(Math.max(0, nowAt - 1), nowAt + 3);
}

function greetingKey(): 'home.greetMorning' | 'home.greetAfternoon' | 'home.greetEvening' {
  const h = new Date().getHours();
  if (h < 12) return 'home.greetMorning';
  if (h < 17) return 'home.greetAfternoon';
  return 'home.greetEvening';
}

export default function Home() {
  const { t } = useTranslation();
  const { user, refreshUser } = useAuth();
  const current = useCurrentLesson();
  const upcoming = useLiveSessions('upcoming');
  const { join, joiningId } = useJoinSession();
  const now = useNow(30_000);
  const progress = useProgress();
  const quiet = user?.profile?.quiet_mode === true;

  const nextSession = upcoming.data?.find((s) => sessionPhase(s, now) !== 'ended');
  const firstName = user?.name?.split(' ')[0] ?? '';
  const enrollments = current.enrollments;

  const refreshing = (enrollments.isRefetching || upcoming.isRefetching) && !enrollments.isLoading;
  const onRefresh = () => {
    void enrollments.refetch();
    void upcoming.refetch();
    void progress.refetch();
    if (current.active) {
      void current.detail.refetch();
      void current.path.refetch();
    }
    if (user && user.id === 0) void refreshUser().catch(() => {});
  };

  return (
    <V2Screen refreshing={refreshing} onRefresh={onRefresh}>
      {/* Top bar: avatar, greeting, messages */}
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 44 }}>
        <Avatar initials={user?.initials || '·'} size="m" me label={user?.name} />
        <View style={{ flex: 1 }}>
          <Text variant="sm" tone="muted">
            {t(greetingKey())}
          </Text>
          <Text weight="semibold" numberOfLines={1} style={{ fontSize: 23, lineHeight: 28 }}>
            {firstName}
          </Text>
        </View>
        <MessageButton />
      </View>

      <ContinueCard current={current} />

      {features.daily_goal && progress.data?.daily_goal ? <DailyGoalCard goal={progress.data.daily_goal} quiet={quiet} onPress={() => router.navigate('/speak')} /> : null}

      {/* Quiet mode: no streak card, no streak or points chips, no goal-reached wording. */}
      {features.grace_days && !quiet && progress.data?.week ? <StreakCard week={progress.data.week} streak={progress.data.current_streak} /> : null}

      <ProgressCard />

      {features.voice_commands || features.ai_tutor || features.expert_booking || features.kids_mode ? <FlaggedRows /> : null}

      <YourPath current={current} />

      {/* Next live class */}
      {upcoming.isLoading ? (
        <V2Loading />
      ) : upcoming.isError && !upcoming.data ? (
        <V2Error error={upcoming.error} onRetry={() => upcoming.refetch()} />
      ) : nextSession ? (
        <LiveCard session={nextSession} now={now} onJoin={join} joining={joiningId === nextSession.id} />
      ) : (
        <Card>
          <V2Empty icon="calendar" title={t('home.noLive')} />
        </Card>
      )}

      <QuranShortcut />

      {/* Your courses */}
      <View>
        <SectionTitle title={t('home.yourCourses')} action={t('common.seeAll')} onAction={() => router.push('/courses')} />
        {enrollments.isLoading ? (
          <V2Loading />
        ) : enrollments.isError && !enrollments.data ? (
          <V2Error error={enrollments.error} onRetry={() => enrollments.refetch()} />
        ) : enrollments.data && enrollments.data.length > 0 ? (
          <View style={{ gap: 10 }}>
            {enrollments.data.map((e) => (
              <EnrollmentRow key={e.id} enrollment={e} />
            ))}
          </View>
        ) : (
          <Card>
            <V2Empty icon="book" title={t('home.noCourses')} action={t('home.browse')} onAction={() => router.push('/courses')} />
          </Card>
        )}
      </View>

      {/* Quick links */}
      <Card padding={0} style={{ paddingHorizontal: 14 }}>
        <SettingsRow icon="search" label={t('home.qlCourses')} onPress={() => router.push('/courses')} />
        <SettingsRow icon="message" tone="ind" label={t('chat.title')} onPress={() => router.push('/chat')} />
      </Card>
    </V2Screen>
  );
}

/** Shortcut to the Lisan Quran track: opens Courses already filtered to it. Not a Quran reader (that waits for the Tanzil import). */
function QuranShortcut() {
  const { t } = useTranslation();
  const c = useTheme();
  return (
    <Card
      onPress={() => router.push({ pathname: '/courses', params: { track: 'quran' } })}
      accessibilityLabel={t('tracks.quran') + ', ' + t('tracks.quranTagline')}
      padding={14}
      style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 64, backgroundColor: c.emT, borderColor: c.em }}>
      <LogoMark size={44} variant="em" />
      <View style={{ flex: 1 }}>
        <Text weight="semibold" tone="em">
          {t('tracks.quran')}
        </Text>
        <Text variant="sm" tone="muted">
          {t('tracks.quranTagline')}
        </Text>
      </View>
      <Icon name="chevron" size={20} color={c.emX} />
    </Card>
  );
}

type Current = ReturnType<typeof useCurrentLesson>;

/** Continue card: the next lesson of the active enrollment. Real data only; no active enrollment means a Browse prompt. */
function ContinueCard({ current }: { current: Current }) {
  const { t } = useTranslation();
  if (current.isLoading) return <V2Loading />;
  if (current.enrollments.isError && !current.enrollments.data) return <V2Error error={current.enrollments.error} onRetry={() => current.enrollments.refetch()} />;

  if (current.active && current.path.isError && !current.path.data) return <V2Error error={current.path.error} onRetry={() => current.path.refetch()} />;

  if (!current.next || !current.href) {
    return (
      <Card>
        <V2Empty icon="book" title={t('home.noLesson')} action={t('home.browse')} onAction={() => router.push('/courses')} />
      </Card>
    );
  }
  const { lesson, unit } = current.next;
  const href = current.href;
  const stepLabel = t('home.stepOf', { current: unit.done, total: unit.total });
  return (
    <HeroPanel padding={18} style={{ borderRadius: 24, gap: 10 }}>
      <Chip tone="dark" label={t('home.unitStep', { n: unit.index, title: unit.title })} />
      <Text variant="h2" tone="onFill" style={{ lineHeight: 30 }}>
        {lesson.title}
      </Text>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
        <View style={{ flex: 1 }}>
          <GoldMeter value={unit.total ? (unit.done / unit.total) * 100 : 0} label={stepLabel} />
        </View>
        <Text variant="sm" color={onDark.soft} style={{ fontVariant: ['tabular-nums'] }}>
          {stepLabel}
        </Text>
      </View>
      <Button label={t('common.continue')} variant="gold" press full onPress={() => router.push(href)} />
    </HeroPanel>
  );
}

/** Gold bar on a translucent track, for use on the teal panel (the reference's "meter gold dark"). */
function GoldMeter({ value, label }: { value: number; label: string }) {
  const c = useTheme();
  return (
    <View
      accessible
      accessibilityRole="progressbar"
      accessibilityLabel={label}
      accessibilityValue={{ min: 0, max: 100, now: Math.round(value) }}
      style={{ height: 8, borderRadius: 99, backgroundColor: onDark.track, overflow: 'hidden' }}>
      <View style={{ width: `${Math.max(0, Math.min(100, value))}%`, height: '100%', borderRadius: 99, backgroundColor: c.gold }} />
    </View>
  );
}

/** Your path, from GET /enrollments/{id}/path (unit states come from the server). */
function YourPath({ current }: { current: Current }) {
  const { t } = useTranslation();
  const detail = current.detail.data;
  if (!current.active || current.units.length === 0) return null;
  const units = pathWindow(current.units);
  if (units.length === 0) return null;
  const href = current.href;
  const nodes: PathNode[] = units.map((u) => ({
    key: String(u.id),
    title: u.title,
    meta: u.state === 'complete' ? t('home.complete') : u.state === 'now' ? t('home.pathStep', { current: Math.min(u.completed_steps + 1, u.total_steps), total: u.total_steps }) : t('home.locked'),
    state: u.state === 'complete' ? 'done' : u.state,
    onPress: u.state === 'now' && href ? () => router.push(href) : undefined,
  }));
  const dialect = detail?.course.dialect?.name;
  return (
    <View>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', minHeight: 44, gap: 8 }}>
        <Text variant="h3" accessibilityRole="header">
          {t('home.yourPath')}
        </Text>
        {dialect ? <Chip tone="teal" label={dialect} /> : null}
      </View>
      <PathTimeline nodes={nodes} nowLabel={t('home.now')} />
    </View>
  );
}

/** Rows that exist only behind their flags (all off): AI tutor, experts, kids, voice hint. They have no backend yet. */
function FlaggedRows() {
  const { t } = useTranslation();
  const c = useTheme();
  return (
    <View style={{ gap: 12 }}>
      {features.ai_tutor ? <SettingsRow icon="bulb" tone="ind" label={t('ai.title')} onPress={() => router.push('/ai-tutor')} /> : null}
      {features.expert_booking ? <SettingsRow icon="group" tone="ind" label={t('experts.title')} onPress={() => router.push('/experts')} /> : null}
      {features.kids_mode ? <SettingsRow icon="star" tone="gold" label={t('kids.title')} onPress={() => router.push('/kids')} /> : null}
      {features.voice_commands ? (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, padding: 14, borderRadius: 16, borderWidth: 1.5, borderStyle: 'dashed', borderColor: c.line2, backgroundColor: c.card }}>
          <IconTile icon="mic" tone="teal" size={32} />
          <Text variant="sm" tone="muted" style={{ flex: 1 }}>
            {t('home.voiceHint')}
          </Text>
        </View>
      ) : null}
    </View>
  );
}

function LiveCard({ session, now, onJoin, joining }: { session: LiveSession; now: number; onJoin: (id: number) => void; joining: boolean }) {
  const { t } = useTranslation();
  const phase = sessionPhase(session, now);
  const joinable = phase !== 'ended' && canJoin(session, now);
  const title = session.cohort?.course_title;
  return (
    <Card style={{ gap: 12 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
        <IconTile icon="calendar" tone={phase === 'live' ? 'ok' : 'teal'} size={44} />
        <View style={{ flex: 1 }}>
          <Text variant="cap" tone="muted">
            {t('home.nextLive')}
          </Text>
          <Text weight="semibold" numberOfLines={2}>
            {session.title}
          </Text>
          {title ? (
            <Text variant="sm" tone="muted" numberOfLines={1}>
              {title}
            </Text>
          ) : null}
        </View>
      </View>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
        <View style={{ flex: 1 }}>
          <Text variant="sm" tone="muted">
            {dateTime(session.starts_at)}
          </Text>
          <Text weight="semibold" tone={phase === 'live' ? 'ok' : 'ink'}>
            {phase === 'live' ? t('live.liveNow') : t('live.startsIn', { time: countdown(session.starts_at, now) })}
          </Text>
        </View>
        <Button label={t('live.join')} icon="video" size="sm" disabled={!joinable} loading={joining} onPress={() => onJoin(session.id)} accessibilityLabel={`${t('live.join')} ${session.title}`} />
      </View>
      {!joinable && phase === 'upcoming' ? (
        <Text variant="sm" tone="muted">
          {t('live.opensSoon')}
        </Text>
      ) : null}
    </Card>
  );
}

function EnrollmentRow({ enrollment }: { enrollment: EnrollmentSummary }) {
  const { t } = useTranslation();
  const quran = enrollment.course.track?.code === 'quran';
  return (
    <Card
      onPress={() => router.push({ pathname: '/enrollment/[id]', params: { id: String(enrollment.id) } })}
      accessibilityLabel={enrollment.course.title}
      padding={14}
      style={{ gap: 8 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
        <View style={{ flex: 1, gap: 4 }}>
          <Chip tone={quran ? 'em' : 'teal'} label={quran ? t('tracks.quran') : t('tracks.pro')} />
          <Text weight="semibold" numberOfLines={2}>
            {enrollment.course.title}
          </Text>
          <Text variant="sm" tone="muted" numberOfLines={1}>
            {enrollment.cohort.schedule_label}
          </Text>
        </View>
        <Text variant="sm" weight="semibold" tone="teal">
          {t('home.progress', { percent: enrollment.progress_percent })}
        </Text>
      </View>
      <Meter value={enrollment.progress_percent} tone={quran ? 'em' : 'teal'} label={t('home.progress', { percent: enrollment.progress_percent })} />
    </Card>
  );
}
