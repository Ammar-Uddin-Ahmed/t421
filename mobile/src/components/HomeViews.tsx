/**
 * Home (design v5 "Riwaq"), one composition per app so the two are different at first glance:
 *   ProHome   (Lisan Pro, and the combined app): a deep ink hero band with a white headline and a gold second line, an everyday
 *             office phrase card, a floating stat row, the Continue panel, "this week" as a dated timeline and a horizontal rail of
 *             course cards.
 *   QuranHome (Lisan Quran): an ivory, centred hero with an emerald arch holding the app name, a floating stat row, a calm Continue
 *             card, a vertical numbered learning path, softer course cards and a prominent families section.
 * Every number is real (progress, path, enrollment and live-session endpoints); quiet mode hides streak, points and level.
 * No religious text is typed here: the Quran app's arch carries only the app name and a short interface line.
 */
import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { RefreshControl, ScrollView, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { qk, useLiveSessions, useProgress } from '@/api/hooks';
import type { EnrollmentSummary, LiveSession, PathUnit } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { DailyGoalCard, StreakCard } from '@/components/GoalStreak';
import { MessageButton } from '@/components/MessageButton';
import { canJoin, sessionPhase } from '@/components/SessionCard';
import { SectionTitle, V2Empty, V2Error, V2Loading } from '@/components/V2Screen';
import { useCurrentLesson } from '@/hooks/useCurrentLesson';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useFeature } from '@/lib/useFeature';
import { useNow } from '@/hooks/useNow';
import { useTopInset } from '@/hooks/useTopInset';
import { VerseCard } from '@/components/VerseCard';
import { useDirection } from '@/i18n';
import { countdown, dateTime } from '@/lib/format';
import { features } from '@/lib/features';
import { LOCKED_TRACK } from '@/lib/variant';
import { getAppProfile, onDark, useRiwaq, useTheme } from '@/theme';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { Button, Card, Chip, HeroPanel, Icon, IconTile, LightStatusBar, LogoMark, Meter, PathTimeline, StarPattern, Text, type PathNode } from '@/ui';

import { ArchFrame, GoldButton, HeroGlass, LiftCard, OrnamentEyebrow, StatStrip, StepPath, TwoToneHeading, WeekTimeline, type StatItem, type StepItem } from './Riwaq';

/* ------------------------------------------------------------------------------------------------ Shared data */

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

function useHomeData() {
  const { user, refreshUser } = useAuth();
  const queryClient = useQueryClient();
  const current = useCurrentLesson();
  const upcoming = useLiveSessions('upcoming');
  const liveOn = useFeature('live_sessions');
  const now = useNow(30_000);
  const progress = useProgress();
  const quiet = user?.profile?.quiet_mode === true;
  const enrollments = current.enrollments;
  const nextSession = upcoming.data?.find((s) => sessionPhase(s, now) !== 'ended');

  const refreshing = (enrollments.isRefetching || upcoming.isRefetching) && !enrollments.isLoading;
  const onRefresh = () => {
    void enrollments.refetch();
    void upcoming.refetch();
    void progress.refetch();
    // The verse is cached for an hour and the flags for 5 minutes; a pull asks the server again for both.
    void queryClient.invalidateQueries({ queryKey: ['server-flags'] });
    void queryClient.invalidateQueries({ queryKey: qk.verse() });
    if (current.active) {
      void current.detail.refetch();
      void current.path.refetch();
    }
    if (user && user.id === 0) void refreshUser().catch(() => {});
  };
  const liveSoon = !!nextSession && (sessionPhase(nextSession, now) === 'live' || new Date(nextSession.starts_at).getTime() - now <= 60 * 60_000);
  return { user, current, upcoming, now, progress, quiet, enrollments, nextSession, refreshing, onRefresh, liveSoon, liveOn, goal: features.daily_goal ? progress.data?.daily_goal : undefined };
}

type HomeData = ReturnType<typeof useHomeData>;
type Current = HomeData['current'];

/** Stat items for the floating strip. Only real figures; quiet mode shows no streak, points or level. */
function useStats(d: HomeData): StatItem[] {
  const { t } = useTranslation();
  const items: StatItem[] = [
    { icon: 'book', value: String(d.enrollments.data?.length ?? 0), label: t('riwaq.statCourses'), onPress: () => router.push('/courses') },
  ];
  const p = d.progress.data;
  if (p && !d.quiet) {
    items.push({ icon: 'flame', value: String(p.current_streak), label: t('riwaq.statStreak') });
    items.push({ icon: 'star', value: String(p.points), label: t('riwaq.statPoints'), onPress: () => router.navigate('/ranks') });
  } else if (d.liveOn) {
    items.push({ icon: 'video', value: String(d.upcoming.data?.length ?? 0), label: t('riwaq.statLive'), onPress: () => router.navigate('/live') });
  }
  return items;
}

/* ------------------------------------------------------------------------------------------------ Lisan Pro */

export function ProHome() {
  const { t } = useTranslation();
  const c = useTheme();
  const r = useRiwaq();
  const topInset = useTopInset();
  const d = useHomeData();
  const stats = useStats(d);
  const p = d.progress.data;

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <LightStatusBar />
      <ScrimScrollView
        contentContainerStyle={{ paddingBottom: 120 }}
        refreshControl={<RefreshControl refreshing={d.refreshing} onRefresh={d.onRefresh} tintColor={c.gold} colors={[c.teal]} />}>
        {/* Hero band: deep ink with the lattice, a white headline with a gold second line, and the example office phrase. */}
        <View style={{ backgroundColor: r.band, paddingTop: topInset + 10, paddingHorizontal: 20, paddingBottom: 64, overflow: 'hidden', gap: 18 }}>
          <StarPattern />
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 48 }}>
            <LogoMark size={36} variant="light" />
            <View style={{ flex: 1 }}>
              <Text variant="sm" color={onDark.soft} numberOfLines={1}>
                {t(greetingKey())}
              </Text>
              <Text weight="semibold" color={c.onBrand} numberOfLines={1} style={{ fontSize: 17, lineHeight: 22 }}>
                {d.user?.name ?? ''}
              </Text>
            </View>
            <MessageButton />
          </View>
          <HeroGlass>
            <TwoToneHeading eyebrow={getAppProfile().name} title={t('riwaq.proHeroTitle')} highlight={t('riwaq.proHeroHighlight')} lead={t('riwaq.proHeroBody')} size="display" onDark stacked />
          </HeroGlass>
          <PhraseCard />
        </View>

        <View style={{ paddingHorizontal: 20, marginTop: -36, gap: 18 }}>
          <StatStrip items={stats} />

          <ContinuePanel current={d.current} />

          {d.goal || (p && !d.quiet) ? (
            <View style={{ flexDirection: 'row', gap: 12, alignItems: 'stretch' }}>
              {d.goal ? (
                <View style={{ flex: 1 }}>
                  <DailyGoalCard goal={d.goal} quiet={d.quiet} />
                </View>
              ) : null}
              {p && !d.quiet ? <LevelCard level={p.level} toGo={p.points_to_next_level} /> : null}
            </View>
          ) : null}

          {d.liveSoon && d.nextSession ? <LiveSoonCard session={d.nextSession} now={d.now} /> : null}

          <ThisWeek d={d} />

          <View style={{ gap: 8 }}>
            <SectionTitle eyebrow={t('riwaq.coursesEyebrow')} title={t('home.yourCourses')} action={t('common.seeAll')} onAction={() => router.push('/courses')} />
            <CourseRail d={d} />
          </View>

          <YourPath current={d.current} />

          <VerseCard />

          {features.grace_days && !d.quiet && p?.week ? <StreakCard week={p.week} streak={p.current_streak} /> : null}
          {LOCKED_TRACK ? null : <QuranShortcut />}
        </View>
      </ScrimScrollView>
    </View>
  );
}

/** Everyday office phrase (fixed example, non-religious), the web hero's phrase card. Decorative copy, not lesson data. */
function PhraseCard() {
  const { t } = useTranslation();
  const c = useTheme();
  const r = useRiwaq();
  const { isArabic } = useDirection();
  return (
    <View style={{ backgroundColor: c.card, borderRadius: r.radius.card + 4, padding: 18, paddingBottom: 20, gap: 6, boxShadow: r.float }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
        <Chip tone="teal" icon="briefcase" label={t('riwaq.builtForOffice')} />
        <Text variant="sm" tone="muted" style={{ marginStart: 'auto', fontSize: 12 }}>
          {t('riwaq.examplePhrase')}
        </Text>
      </View>
      <Text arabic align="center" weight="semibold" style={{ fontSize: 28, lineHeight: 44, marginTop: 6, writingDirection: 'rtl' }}>
        هل يمكننا تحديد موعد؟
      </Text>
      <Text variant="sm" tone="muted" align="center" style={{ fontStyle: 'italic', writingDirection: 'ltr' }}>
        {"hal yumkinuna tahdid maw'id?"}
      </Text>
      {isArabic ? null : (
        <Text weight="semibold" align="center">
          {t('riwaq.phraseMeaning')}
        </Text>
      )}
    </View>
  );
}

/** "This week" (Lisan Pro): the current lesson, then the live classes of the next seven days, on a dated timeline. */
function ThisWeek({ d }: { d: HomeData }) {
  const { t } = useTranslation();
  const weekEnd = d.now + 7 * 86_400_000;
  const sessions: LiveSession[] = (d.upcoming.data ?? []).filter((s) => sessionPhase(s, d.now) !== 'ended' && new Date(s.starts_at).getTime() <= weekEnd).slice(0, 4);
  const rows: Parameters<typeof WeekTimeline>[0]['rows'] = [];
  const href = d.current.href;
  if (d.current.next && href) {
    rows.push({ key: 'lesson', when: t('riwaq.upNext'), title: d.current.next.lesson.title, meta: t('home.unitStep', { n: d.current.next.unit.index, title: d.current.next.unit.title }), icon: 'play', active: true, onPress: () => router.push(href) });
  }
  sessions.forEach((s) =>
    rows.push({ key: `s${s.id}`, when: sessionPhase(s, d.now) === 'live' ? t('live.liveNow') : dateTime(s.starts_at), title: s.title, meta: s.cohort?.course_title ?? undefined, icon: 'video', onPress: () => router.navigate('/live') }),
  );
  if (rows.length === 0) return null;
  return (
    <View style={{ gap: 10 }}>
      <SectionTitle eyebrow={t('riwaq.scheduleEyebrow')} title={t('riwaq.thisWeekTitle')} highlight={t('riwaq.thisWeekHighlight')} action={t('common.seeAll')} onAction={() => router.navigate('/live')} />
      <WeekTimeline rows={rows} />
    </View>
  );
}

/** Horizontal rail of course cards (Lisan Pro). */
function CourseRail({ d }: { d: HomeData }) {
  const { t } = useTranslation();
  const enrollments = d.enrollments;
  if (enrollments.isLoading) return <V2Loading />;
  if (enrollments.isError && !enrollments.data) return <V2Error error={enrollments.error} onRetry={() => enrollments.refetch()} />;
  if (!enrollments.data || enrollments.data.length === 0) {
    return (
      <Card>
        <V2Empty icon="book" title={t('home.noCourses')} action={t('home.browse')} onAction={() => router.push('/courses')} />
      </Card>
    );
  }
  return (
    <ScrollView
      horizontal
      showsHorizontalScrollIndicator={false}
      snapToInterval={252}
      decelerationRate="fast"
      style={{ marginHorizontal: -20 }}
      contentContainerStyle={{ paddingHorizontal: 20, gap: 12, paddingBottom: 12, paddingTop: 2 }}>
      {enrollments.data.map((e) => (
        <View key={e.id} style={{ width: 240 }}>
          <EnrollmentCard enrollment={e} />
        </View>
      ))}
    </ScrollView>
  );
}

/* ------------------------------------------------------------------------------------------------ Lisan Quran */

export function QuranHome() {
  const { t } = useTranslation();
  const c = useTheme();
  const r = useRiwaq();
  const topInset = useTopInset();
  const d = useHomeData();
  const stats = useStats(d);
  const p = d.progress.data;

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <ScrimScrollView
        contentContainerStyle={{ paddingTop: topInset + 8, paddingHorizontal: 20, paddingBottom: 130, gap: 22 }}
        refreshControl={<RefreshControl refreshing={d.refreshing} onRefresh={d.onRefresh} tintColor={c.teal} colors={[c.teal]} />}>
        {/* Top row: logo, the greeting and name in the centre, messages on the end side. */}
        <View style={{ flexDirection: 'row', alignItems: 'center', minHeight: 48 }}>
          <View style={{ width: 48 }}>
            <LogoMark size={36} variant="em" />
          </View>
          <View style={{ flex: 1, alignItems: 'center' }}>
            <Text variant="sm" tone="muted" numberOfLines={1}>
              {t(greetingKey())}
            </Text>
            <Text weight="semibold" numberOfLines={1} style={{ fontSize: 16, lineHeight: 21 }}>
              {d.user?.name ?? ''}
            </Text>
          </View>
          <MessageButton />
        </View>

        <TwoToneHeading eyebrow={t('tracks.quran')} title={t('riwaq.quranHeroTitle')} highlight={t('riwaq.quranHeroHighlight')} size="display" center />

        {/* Emerald arch with the app name only (no Quran text is typed in the app). */}
        <View style={{ alignItems: 'center' }}>
          <ArchFrame size={290}>
            <LogoMark size={44} variant="light" />
            <Text weight="semibold" align="center" color={c.onBrand} style={{ fontSize: 21, lineHeight: 27 }}>
              {t('tracks.quran')}
            </Text>
            <View style={{ width: 40, height: 1, backgroundColor: r.goldTo }} />
            <Text align="center" color={onDark.soft} style={{ fontSize: 13, lineHeight: 17 }}>
              {t('riwaq.quranArchLine')}
            </Text>
          </ArchFrame>
          <View style={{ alignSelf: 'stretch', marginTop: -34 }}>
            <StatStrip items={stats} />
          </View>
        </View>

        <CalmContinue current={d.current} />

        <VerseCard />

        {d.liveSoon && d.nextSession ? <LiveSoonCard session={d.nextSession} now={d.now} /> : null}

        <QuranPath current={d.current} />

        {d.goal ? <DailyGoalCard goal={d.goal} quiet={d.quiet} /> : null}
        {p && !d.quiet ? <LevelCard level={p.level} toGo={p.points_to_next_level} /> : null}
        {features.grace_days && !d.quiet && p?.week ? <StreakCard week={p.week} streak={p.current_streak} /> : null}

        <View style={{ gap: 12 }}>
          <SectionTitle eyebrow={t('riwaq.coursesEyebrow')} title={t('home.yourCourses')} action={t('common.seeAll')} onAction={() => router.push('/courses')} />
          {d.enrollments.isLoading ? (
            <V2Loading />
          ) : d.enrollments.isError && !d.enrollments.data ? (
            <V2Error error={d.enrollments.error} onRetry={() => d.enrollments.refetch()} />
          ) : d.enrollments.data && d.enrollments.data.length > 0 ? (
            d.enrollments.data.map((e) => <EnrollmentCard key={e.id} enrollment={e} />)
          ) : (
            <Card>
              <V2Empty icon="book" title={t('home.noCourses')} action={t('home.browse')} onAction={() => router.push('/courses')} />
            </Card>
          )}
        </View>

        <FamiliesCard />
      </ScrimScrollView>
    </View>
  );
}

/** Calm Continue card: centred lesson title, the unit meter and a gold Continue button. */
function CalmContinue({ current }: { current: Current }) {
  const { t } = useTranslation();
  const r = useRiwaq();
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
    <LiftCard padding={20} style={{ alignItems: 'center', gap: 10, backgroundColor: r.washGold }}>
      <OrnamentEyebrow label={t('home.continueSection')} />
      <Text variant="sm" tone="muted" align="center">
        {t('home.unitStep', { n: unit.index, title: unit.title })}
      </Text>
      <Text weight="semibold" align="center" style={{ fontSize: 21, lineHeight: 27 }}>
        {lesson.title}
      </Text>
      <View style={{ alignSelf: 'stretch', gap: 6 }}>
        <Meter value={unit.total ? (unit.done / unit.total) * 100 : 0} tone="em" label={stepLabel} />
        <Text variant="sm" tone="muted" align="center" style={{ fontVariant: ['tabular-nums'] }}>
          {stepLabel}
        </Text>
      </View>
      <View style={{ alignSelf: 'stretch' }}>
        <GoldButton label={t('common.continue')} iconEnd="chevron" size="lg" full onPress={() => router.push(href)} />
      </View>
    </LiftCard>
  );
}

/** Vertical numbered learning path (Lisan Quran), from GET /enrollments/{id}/path. */
function QuranPath({ current }: { current: Current }) {
  const { t } = useTranslation();
  if (!current.active || current.units.length === 0) return null;
  const units = pathWindow(current.units);
  if (units.length === 0) return null;
  const href = current.href;
  const steps: StepItem[] = units.map((u) => ({
    key: String(u.id),
    icon: 'book',
    title: u.title,
    meta: u.state === 'complete' ? t('home.complete') : u.state === 'now' ? t('home.pathStep', { current: Math.min(u.completed_steps + 1, u.total_steps), total: u.total_steps }) : t('home.locked'),
    state: u.state === 'complete' ? 'done' : u.state,
    onPress: u.state === 'now' && href ? () => router.push(href) : undefined,
  }));
  return (
    <View style={{ gap: 16 }}>
      <TwoToneHeading eyebrow={t('riwaq.pathEyebrow')} title={t('riwaq.pathTitle')} highlight={t('riwaq.pathHighlight')} size="h2" center />
      <LiftCard padding={18}>
        <StepPath steps={steps} nowLabel={t('home.now')} />
      </LiftCard>
    </View>
  );
}

/** Families section (Lisan Quran): what the parent account offers. Information only; parents sign in with their own account. */
function FamiliesCard() {
  const { t } = useTranslation();
  const c = useTheme();
  const r = useRiwaq();
  return (
    <View style={{ borderRadius: r.radius.hero, padding: 22, gap: 14, alignItems: 'center', backgroundColor: r.washAccent, borderWidth: 1, borderColor: r.frame }}>
      <TwoToneHeading eyebrow={t('riwaq.familiesEyebrow')} title={t('riwaq.familiesTitle')} highlight={t('riwaq.familiesHighlight')} lead={t('riwaq.familiesBody')} size="h2" center />
      <View style={{ alignSelf: 'stretch', gap: 10 }}>
        {[t('riwaq.familiesPoint1'), t('riwaq.familiesPoint2'), t('riwaq.familiesPoint3')].map((line) => (
          <View key={line} style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
            <View style={{ width: 28, height: 28, borderRadius: 14, backgroundColor: c.okT, alignItems: 'center', justifyContent: 'center' }}>
              <Icon name="check" size={16} color={c.ok} />
            </View>
            <Text style={{ flex: 1 }}>{line}</Text>
          </View>
        ))}
      </View>
      <Text variant="sm" tone="muted" align="center">
        {t('riwaq.familiesHint')}
      </Text>
    </View>
  );
}

/* ------------------------------------------------------------------------------------------------ Shared blocks */

/** Level and points to go; opens Ranks. */
function LevelCard({ level, toGo }: { level: number; toGo: number }) {
  const { t } = useTranslation();
  return (
    <Card
      onPress={() => router.navigate('/ranks')}
      accessibilityLabel={`${t('play.level', { level })}, ${t('home.toGo', { count: toGo })}`}
      padding={14}
      style={{ flex: 1, flexDirection: 'row', alignItems: 'center', gap: 12 }}>
      <IconTile icon="trophy" tone="gold" size={44} />
      <View style={{ flex: 1 }}>
        <Text weight="semibold" numberOfLines={1}>
          {t('play.level', { level })}
        </Text>
        <Text variant="sm" tone="muted" numberOfLines={1}>
          {t('home.toGo', { count: toGo })}
        </Text>
      </View>
    </Card>
  );
}

/** Live card: only when a class is live now or starts within the hour. Join behaviour is unchanged. */
function LiveSoonCard({ session, now }: { session: LiveSession; now: number }) {
  const { t } = useTranslation();
  const { join } = useJoinSession();
  const live = sessionPhase(session, now) === 'live';
  return (
    <LiftCard padding={16} accessibilityLabel={`${t('home.nextLive')}, ${session.title}`} style={{ gap: 8 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
        <Chip tone={live ? 'ok' : 'teal'} icon="video" label={live ? t('live.liveNow') : t('live.startsIn', { time: countdown(session.starts_at, now) })} />
        <Text variant="sm" tone="muted">
          {dateTime(session.starts_at)}
        </Text>
      </View>
      <Text weight="semibold">{session.title}</Text>
      {session.cohort?.course_title ? (
        <Text variant="sm" tone="muted" numberOfLines={1}>
          {session.cohort.course_title}
        </Text>
      ) : null}
      <GoldButton label={t('live.join')} icon="video" full disabled={!canJoin(session, now)} onPress={() => join(session.id)} accessibilityLabel={`${t('live.join')} ${session.title}`} />
    </LiftCard>
  );
}

/** Shortcut to the Lisan Quran track (combined app only): opens Courses already filtered to it. */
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

/**
 * Continue panel (Lisan Pro): the ink hero panel with a gold frame, a "Unit n · title" chip, the lesson title, a gold step meter and a
 * gold Continue button with dark ink. No active enrollment means a Browse prompt.
 */
function ContinuePanel({ current }: { current: Current }) {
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
    <HeroPanel padding={18} style={{ gap: 10 }}>
      <OrnamentEyebrow label={t('home.continueSection')} onDark />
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
        <Button label={t('common.continue')} iconEnd="chevron" variant="gold" full onPress={() => router.push(href)} />
      </View>
    </HeroPanel>
  );
}

/** Your path (Lisan Pro): compact timeline of units from GET /enrollments/{id}/path. */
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
      <View style={{ flexDirection: 'row', alignItems: 'flex-end', gap: 8 }}>
        <View style={{ flex: 1 }}>
          <SectionTitle eyebrow={t('riwaq.pathEyebrow')} title={t('home.yourPath')} />
        </View>
        {dialect ? <Chip tone="teal" label={dialect} /> : null}
      </View>
      <LiftCard padding={16}>
        <PathTimeline nodes={nodes} nowLabel={t('home.now')} />
      </LiftCard>
    </View>
  );
}

/** Enrolled course card: track tag, title, schedule and a gold progress bar. Start-aligned in Pro, centred in Quran. */
function EnrollmentCard({ enrollment }: { enrollment: EnrollmentSummary }) {
  const { t } = useTranslation();
  const c = useTheme();
  const r = useRiwaq();
  const quran = enrollment.course.track?.code === 'quran';
  const pct = Math.max(0, Math.min(100, enrollment.progress_percent));
  return (
    <Card
      onPress={() => router.push({ pathname: '/enrollment/[id]', params: { id: String(enrollment.id) } })}
      accessibilityLabel={enrollment.course.title}
      padding={r.calm ? 18 : 14}
      style={{ gap: 8, alignItems: r.calm ? 'center' : 'stretch', borderTopWidth: r.calm ? 1 : 3, borderTopColor: r.calm ? c.line : r.goldTo }}>
      <Chip tone={quran ? 'em' : 'teal'} label={quran ? t('tracks.quran') : t('tracks.pro')} />
      <Text weight="semibold" numberOfLines={2} align={r.calm ? 'center' : undefined} style={{ minHeight: r.calm ? undefined : 40 }}>
        {enrollment.course.title}
      </Text>
      <Text variant="sm" tone="muted" numberOfLines={1}>
        {enrollment.cohort.schedule_label}
      </Text>
      <Text variant="sm" tone="teal" style={{ fontVariant: ['tabular-nums'] }}>
        {t('home.progress', { percent: enrollment.progress_percent })}
      </Text>
      <View style={{ alignSelf: 'stretch', height: 6, borderRadius: 3, backgroundColor: r.accentTint, overflow: 'hidden' }}>
        <View style={{ width: `${pct}%`, height: 6, borderRadius: 3, backgroundColor: c.gold }} />
      </View>
    </Card>
  );
}
