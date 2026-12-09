import { router } from 'expo-router';
import { RefreshControl, ScrollView, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLiveSessions, useProgress } from '@/api/hooks';
import type { EnrollmentSummary, PathUnit } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { DailyGoalCard, StreakCard } from '@/components/GoalStreak';
import { MessageButton } from '@/components/MessageButton';
import { canJoin, sessionPhase } from '@/components/SessionCard';
import { SectionTitle, V2Empty, V2Error, V2Loading } from '@/components/V2Screen';
import { useCurrentLesson } from '@/hooks/useCurrentLesson';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { useTopInset } from '@/hooks/useTopInset';
import { countdown, dateTime } from '@/lib/format';
import { features } from '@/lib/features';
import { LOCKED_TRACK } from '@/lib/variant';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { onDark, useTheme } from '@/theme';
import { Button, Card, Chip, HeroPanel, Icon, IconTile, LogoMark, Meter, PathTimeline, SettingsRow, StatChip, Text, type PathNode } from '@/ui';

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

/**
 * Home (Redesign v2, boards M02 and M11 for Arabic): greeting and name with the streak and points chips, the Continue panel in the app
 * accent with a gold Continue button, daily goal and level side by side, then the path as a vertical timeline. Every number is real
 * (progress, path and enrollment endpoints); quiet mode hides streak, points and level. Layout uses start/end, so Arabic mirrors.
 */
export default function Home() {
  const { t } = useTranslation();
  const c = useTheme();
  const topInset = useTopInset();
  const { user, refreshUser } = useAuth();
  const current = useCurrentLesson();
  const upcoming = useLiveSessions('upcoming');
  const { join } = useJoinSession();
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

  const goal = features.daily_goal ? progress.data?.daily_goal : undefined;
  const p = progress.data;
  const joinable = !!nextSession && canJoin(nextSession, now);
  // The live card shows only when a class is live now or starts within the hour.
  const liveSoon = !!nextSession && (sessionPhase(nextSession, now) === 'live' || new Date(nextSession.starts_at).getTime() - now <= 60 * 60_000);

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <ScrimScrollView
        contentContainerStyle={{ paddingTop: topInset + 12, paddingHorizontal: 20, paddingBottom: 120, gap: 16 }}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={c.teal} colors={[c.teal]} />}>
        {/* Top bar: greeting and name, streak and points chips (hidden in quiet mode), messages (opens Chat, with the unread badge) */}
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, minHeight: 48 }}>
          <View style={{ flex: 1 }}>
            <Text variant="sm" tone="muted">
              {t(greetingKey())}
            </Text>
            <Text weight="semibold" numberOfLines={1} accessibilityRole="header" style={{ fontSize: 23, lineHeight: 29, letterSpacing: -0.4 }}>
              {user?.name ?? firstName}
            </Text>
          </View>
          {!quiet && p ? <StatChip kind="streak" value={p.current_streak} label={t('play.streak', { count: p.current_streak })} /> : null}
          {!quiet && p ? <StatChip kind="points" value={p.points} label={t('play.points', { count: p.points })} /> : null}
          <MessageButton />
        </View>

        <ContinueCard current={current} />

        {/* Daily goal ring and level, side by side. Quiet mode hides the level (it is points). */}
        {goal || (p && !quiet) ? (
          <View style={{ flexDirection: 'row', gap: 12, alignItems: 'stretch' }}>
            {goal ? (
              <View style={{ flex: 1 }}>
                <DailyGoalCard goal={goal} quiet={quiet} />
              </View>
            ) : null}
            {p && !quiet ? (
              <Card
                onPress={() => router.navigate('/ranks')}
                accessibilityLabel={`${t('play.level', { level: p.level })}, ${t('home.toGo', { count: p.points_to_next_level })}`}
                padding={14}
                style={{ flex: 1, flexDirection: 'row', alignItems: 'center', gap: 12 }}>
                <IconTile icon="trophy" tone="gold" size={44} />
                <View style={{ flex: 1 }}>
                  <Text weight="semibold" numberOfLines={1}>
                    {t('play.level', { level: p.level })}
                  </Text>
                  <Text variant="sm" tone="muted" numberOfLines={1}>
                    {t('home.toGo', { count: p.points_to_next_level })}
                  </Text>
                </View>
              </Card>
            ) : null}
          </View>
        ) : null}

        {/* Live card: only when a class is live now or starts within the hour. Join behaviour is unchanged. */}
        {liveSoon && nextSession ? (
          <Card padding={16} accessibilityLabel={`${t('home.nextLive')}, ${nextSession.title}`} style={{ gap: 8 }}>
            <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
              <Chip
                tone={sessionPhase(nextSession, now) === 'live' ? 'ok' : 'teal'}
                icon="video"
                label={sessionPhase(nextSession, now) === 'live' ? t('live.liveNow') : t('live.startsIn', { time: countdown(nextSession.starts_at, now) })}
              />
              <Text variant="sm" tone="muted">
                {dateTime(nextSession.starts_at)}
              </Text>
            </View>
            <Text weight="semibold">{nextSession.title}</Text>
            {nextSession.cohort?.course_title ? (
              <Text variant="sm" tone="muted" numberOfLines={1}>
                {nextSession.cohort.course_title}
              </Text>
            ) : null}
            <Button
              label={t('live.join')}
              icon="video"
              variant="gold"
              press
              full
              disabled={!joinable}
              onPress={() => join(nextSession.id)}
              accessibilityLabel={`${t('live.join')} ${nextSession.title}`}
            />
          </Card>
        ) : null}

        <YourPath current={current} />

        {/* Quiet mode: no streak card. */}
        {features.grace_days && !quiet && p?.week ? <StreakCard week={p.week} streak={p.current_streak} /> : null}

        {features.voice_commands || features.ai_tutor || features.expert_booking || features.kids_mode ? <FlaggedRows /> : null}

        {LOCKED_TRACK ? null : <QuranShortcut />}

        {/* Your courses */}
        <View>
          <SectionTitle title={t('home.yourCourses')} action={t('common.seeAll')} onAction={() => router.push('/courses')} />
          {enrollments.isLoading ? (
            <V2Loading />
          ) : enrollments.isError && !enrollments.data ? (
            <V2Error error={enrollments.error} onRetry={() => enrollments.refetch()} />
          ) : enrollments.data && enrollments.data.length > 0 ? (
            // Horizontal rail of course cards; the scrollbar is hidden and cards snap.
            <ScrollView
              horizontal
              showsHorizontalScrollIndicator={false}
              snapToInterval={252}
              decelerationRate="fast"
              style={{ marginHorizontal: -20 }}
              contentContainerStyle={{ paddingHorizontal: 20, gap: 12, paddingBottom: 4 }}>
              {enrollments.data.map((e) => (
                <View key={e.id} style={{ width: 240 }}>
                  <EnrollmentRow enrollment={e} />
                </View>
              ))}
            </ScrollView>
          ) : (
            <Card>
              <V2Empty icon="book" title={t('home.noCourses')} action={t('home.browse')} onAction={() => router.push('/courses')} />
            </Card>
          )}
        </View>
      </ScrimScrollView>
    </View>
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

/**
 * Continue panel (v2 board): the accent hero with a "Unit n · title" chip, the lesson title, a gold step meter and a gold Continue
 * button with dark ink. Real data only; no active enrollment means a Browse prompt.
 */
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
      <Text weight="semibold" tone="onFill" style={{ fontSize: 22, lineHeight: 27, letterSpacing: -0.4 }}>
        {lesson.title}
      </Text>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
        <View style={{ flex: 1 }}>
          <Meter value={unit.total ? (unit.done / unit.total) * 100 : 0} tone="gold" onPanel label={stepLabel} />
        </View>
        <Text variant="sm" color={onDark.soft} style={{ fontVariant: ['tabular-nums'] }}>
          {stepLabel}
        </Text>
      </View>
      <View style={{ marginTop: 2 }}>
        <Button label={t('common.continue')} variant="gold" press full onPress={() => router.push(href)} />
      </View>
    </HeroPanel>
  );
}

/** Your path (v2 timeline), from GET /enrollments/{id}/path (unit states come from the server). */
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
    <View style={{ gap: 10 }}>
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

/** Course card for the rail: track tag (brand tint), title, day and time, and a gold progress bar. */
function EnrollmentRow({ enrollment }: { enrollment: EnrollmentSummary }) {
  const { t } = useTranslation();
  const c = useTheme();
  const quran = enrollment.course.track?.code === 'quran';
  const pct = Math.max(0, Math.min(100, enrollment.progress_percent));
  return (
    <Card
      onPress={() => router.push({ pathname: '/enrollment/[id]', params: { id: String(enrollment.id) } })}
      accessibilityLabel={enrollment.course.title}
      padding={14}
      style={{ gap: 8, borderRadius: 22 }}>
      <Chip tone={quran ? 'em' : 'teal'} label={quran ? t('tracks.quran') : t('tracks.pro')} />
      <Text weight="semibold" numberOfLines={2} style={{ minHeight: 40 }}>
        {enrollment.course.title}
      </Text>
      <Text variant="sm" tone="muted" numberOfLines={1}>
        {enrollment.cohort.schedule_label}
      </Text>
      <Text variant="sm" tone="teal" style={{ fontVariant: ['tabular-nums'] }}>
        {t('home.progress', { percent: enrollment.progress_percent })}
      </Text>
      <View style={{ height: 6, borderRadius: 3, backgroundColor: c.tealT, overflow: 'hidden' }}>
        <View style={{ width: `${pct}%`, height: 6, borderRadius: 3, backgroundColor: c.gold }} />
      </View>
    </Card>
  );
}
