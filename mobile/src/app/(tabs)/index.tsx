import { router } from 'expo-router';
import type { ComponentProps } from 'react';
import { Pressable, RefreshControl, ScrollView, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useLiveSessions, useProgress } from '@/api/hooks';
import type { EnrollmentSummary, PathUnit } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { StreakCard } from '@/components/GoalStreak';
import { MessageButton, useUnreadCount } from '@/components/MessageButton';
import { ProgressCard } from '@/components/ProgressCard';
import { canJoin, sessionPhase } from '@/components/SessionCard';
import { SectionTitle, V2Empty, V2Error, V2Loading } from '@/components/V2Screen';
import { useCurrentLesson } from '@/hooks/useCurrentLesson';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { countdown, dateTime } from '@/lib/format';
import { features } from '@/lib/features';
import { LOCKED_TRACK } from '@/lib/variant';
import { useTopInset } from '@/hooks/useTopInset';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { onDark, useTheme } from '@/theme';
import { Avatar, Button, Card, Chip, FeatureGrid, HomeHeader, ServiceTile, Icon, IconTile, LogoMark, Meter, SettingsRow, StatChip, Text, AmbientBackground } from '@/ui';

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
  const { t, i18n } = useTranslation();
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
  const joinable = !!nextSession && canJoin(nextSession, now);
  // The live card shows only when a class is live now or starts within the hour.
  const liveSoon = !!nextSession && (sessionPhase(nextSession, now) === 'live' || new Date(nextSession.starts_at).getTime() - now <= 60 * 60_000);
  const lessonOrSpeak = () => (current.href ? router.push(current.href) : router.navigate('/speak'));
  const dateLabel = new Intl.DateTimeFormat(i18n.language, { weekday: 'short', day: 'numeric', month: 'short' }).format(new Date(now));
  const unread = useUnreadCount();

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <AmbientBackground />
      <ScrimScrollView
        contentContainerStyle={{ paddingBottom: 120 }}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={c.teal} colors={[c.teal]} />}>
        {/* Top bar (V4): greeting and name, streak chip, messages, avatar (opens Me) */}
        <HomeHeader bottomPad={92}>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, paddingTop: topInset + 12, paddingHorizontal: 20, minHeight: 64 }}>
          <View style={{ flex: 1 }}>
            <Text variant="sm" color={onDark.soft}>
              {`${t(greetingKey())} · ${dateLabel}`}
            </Text>
            <Text weight="semibold" tone="onFill" numberOfLines={1} style={{ fontSize: 20, lineHeight: 26 }}>
              {user?.name ?? firstName}
            </Text>
          </View>
          {!quiet && progress.data ? <StatChip kind="streak" value={progress.data.current_streak} label={t('home.streakDays', { count: progress.data.current_streak })} /> : null}
          <MessageButton />
          <Pressable onPress={() => router.navigate('/profile')} accessibilityRole="button" accessibilityLabel={t('tabs.me')} style={{ minWidth: 44, minHeight: 44, justifyContent: 'center' }}>
            <Avatar initials={user?.initials || '·'} size="m" me label={user?.name} />
          </Pressable>
        </View>
        <QuickLinks />
        </HomeHeader>

        <View style={{ paddingHorizontal: 16, gap: 16 }}>
          {/* Overlaps the header's bottom padding by 70px; zIndex keeps it above the header layer. */}
          <View style={{ marginTop: -70, zIndex: 2, elevation: 2 }}>
            <ContinueCard current={current} />
          </View>

          {/* Services: round icon tiles, 4 per row */}
          <Card padding={14} style={{ borderRadius: 24 }}>
            <Text variant="h3" accessibilityRole="header" style={{ marginBottom: 10 }}>
              {t('home.learnSection')}
            </Text>
            <FeatureGrid>
              {[
                <ServiceTile key="lessons" icon="book" label={t('home.tileLessons')} onPress={() => (current.active ? router.push({ pathname: '/enrollment/[id]', params: { id: String(current.active.id) } }) : router.push('/courses'))} />,
                LOCKED_TRACK === 'pro' ? <View key="quran" style={{ flex: 1 }} /> : <ServiceTile key="quran" icon="file" label={t('home.tileQuran')} onPress={() => router.push({ pathname: '/courses', params: { track: 'quran' } })} />,
                <ServiceTile key="phrases" icon="message" label={t('home.tilePhrases')} onPress={lessonOrSpeak} />,
                <ServiceTile key="speaking" icon="mic" label={t('home.tileSpeaking')} onPress={() => router.navigate('/speak')} />,
                <ServiceTile key="classes" icon="calendar" tone="gold" label={t('tabs.classes')} onPress={() => router.navigate('/live')} />,
                <ServiceTile key="chat" icon="chat" tone="gold" label={t('home.tileTutor')} badge={unread || undefined} onPress={() => router.push('/chat')} />,
                <ServiceTile key="ranks" icon="trophy" tone="gold" label={t('tabs.ranks')} onPress={() => router.navigate('/ranks')} />,
                <ServiceTile key="more" icon="grid" tone="gold" label={t('home.tileMore')} onPress={() => router.navigate('/profile')} />,
              ]}
            </FeatureGrid>
          </Card>

          {/* Live-class hero with the skyline: real next class and countdown */}
          {/* Live card: only when a class is live now or starts within the hour. Otherwise nothing is shown. */}
          {liveSoon && nextSession ? (
            <Card padding={16} accessibilityLabel={`${t('home.nextLive')}, ${nextSession.title}`} style={{ gap: 8, borderRadius: 22, backgroundColor: c.tealT, borderColor: c.teal }}>
              <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
                <Chip
                  tone="gold"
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
                variant="primary"
                press
                disabled={!joinable}
                onPress={() => join(nextSession.id)}
                accessibilityLabel={`${t('live.join')} ${nextSession.title}`}
              />
            </Card>
          ) : null}

          {/* Daily goal and level side by side, each with a gold progress bar. Quiet mode hides the level (it is points). */}
          {goal || (progress.data && !quiet) ? (
            <View style={{ flexDirection: 'row', gap: 12 }}>
              {goal ? (
                <StatCard
                  label={t('home.dailyGoal')}
                  value={`${goal.done}/${goal.target}`}
                  sub={goal.target > 0 && goal.done >= goal.target && !quiet ? t('home.goalReached') : t('home.goalLeft', { count: goal.remaining })}
                  ratio={goal.target > 0 ? (goal.done / goal.target) * 100 : 0}
                />
              ) : null}
              {progress.data && !quiet ? (
                <StatCard
                  label={t('play.level', { level: progress.data.level })}
                  value={String(progress.data.points)}
                  sub={t('play.toNext', { count: progress.data.points_to_next_level, level: progress.data.level + 1 })}
                  ratio={progress.data.level_progress_percent}
                />
              ) : null}
            </View>
          ) : null}

          {/* Quiet mode: no streak card, no streak or points chips, no goal-reached wording. */}
          {features.grace_days && !quiet && progress.data?.week ? <StreakCard week={progress.data.week} streak={progress.data.current_streak} /> : null}

          <ProgressCard />

      {features.voice_commands || features.ai_tutor || features.expert_booking || features.kids_mode ? <FlaggedRows /> : null}

      <YourPath current={current} />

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
            style={{ marginHorizontal: -16 }}
            contentContainerStyle={{ paddingHorizontal: 16, gap: 12, paddingBottom: 4 }}>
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

        </View>
      </ScrimScrollView>
    </View>
  );
}

/** Stat card: a label, a big number, a line of detail and a 6px gold progress bar. Two sit side by side. */
function StatCard({ label, value, sub, ratio }: { label: string; value: string; sub: string; ratio: number }) {
  const c = useTheme();
  const pct = Math.max(0, Math.min(100, ratio));
  return (
    <Card padding={14} accessibilityLabel={`${label}, ${value}, ${sub}`} style={{ flex: 1, gap: 4, borderRadius: 20 }}>
      <Text variant="sm" tone="muted" numberOfLines={1}>
        {label}
      </Text>
      <Text weight="bold" style={{ fontSize: 22, lineHeight: 26, fontVariant: ['tabular-nums'] }}>
        {value}
      </Text>
      <Text variant="sm" tone="muted" numberOfLines={1}>
        {sub}
      </Text>
      <View style={{ height: 6, borderRadius: 3, backgroundColor: c.tealT, overflow: 'hidden', marginTop: 6 }}>
        <View style={{ width: `${pct}%`, height: 6, borderRadius: 3, backgroundColor: c.gold }} />
      </View>
    </Card>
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

/** Quick links row inside the emerald header (white icons, thin dividers), like the shortcut strip on the reference app. */
function QuickLinks() {
  const { t } = useTranslation();
  const c = useTheme();
  const items: { key: string; icon: ComponentProps<typeof Icon>['name']; label: string; onPress: () => void }[] = [
    { key: 'lessons', icon: 'book', label: t('home.tileLessons'), onPress: () => router.push('/courses') },
    LOCKED_TRACK === 'pro'
      ? { key: 'speak', icon: 'mic', label: t('home.tileSpeaking'), onPress: () => router.navigate('/speak') }
      : { key: 'quran', icon: 'file', label: t('home.tileQuran'), onPress: () => router.push({ pathname: '/courses', params: { track: 'quran' } }) },
    { key: 'classes', icon: 'calendar', label: t('tabs.classes'), onPress: () => router.navigate('/live') },
    { key: 'ranks', icon: 'trophy', label: t('tabs.ranks'), onPress: () => router.navigate('/ranks') },
  ];
  return (
    <View style={{ flexDirection: 'row', marginHorizontal: 20, marginTop: 18, paddingTop: 12, borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.18)' }}>
      {items.map((it, i) => (
        <Pressable
          key={it.key}
          onPress={it.onPress}
          accessibilityRole="button"
          accessibilityLabel={it.label}
          style={{ flex: 1, alignItems: 'center', gap: 6, minHeight: 56, borderStartWidth: i === 0 ? 0 : 1, borderStartColor: 'rgba(255,255,255,0.18)' }}>
          <Icon name={it.icon} size={22} color={c.onBrand} />
          <Text variant="sm" tone="onFill" align="center" numberOfLines={1}>
            {it.label}
          </Text>
        </Pressable>
      ))}
    </View>
  );
}

type Current = ReturnType<typeof useCurrentLesson>;

/** Continue card: the next lesson of the active enrollment. Real data only; no active enrollment means a Browse prompt. */
function ContinueCard({ current }: { current: Current }) {
  const { t } = useTranslation();
  const c = useTheme();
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
    <Card padding={20} style={{ borderRadius: 26, gap: 10, boxShadow: `0px 14px 30px -10px rgba(${c.shadowRgb}, 0.35)` }}>
      <Text variant="sm" weight="semibold" tone="gold">
        {t('home.continueSection')}
      </Text>
      <Chip label={t('home.unitStep', { n: unit.index, title: unit.title })} />
      <Text variant="h2" style={{ lineHeight: 30 }}>
        {lesson.title}
      </Text>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
        <View style={{ flex: 1 }}>
          <Meter value={unit.total ? (unit.done / unit.total) * 100 : 0} label={stepLabel} />
        </View>
        <Text variant="sm" tone="muted" style={{ fontVariant: ['tabular-nums'] }}>
          {stepLabel}
        </Text>
      </View>
      <Button label={t('common.continue')} press full onPress={() => router.push(href)} />
    </Card>
  );
}

/** Your path, from GET /enrollments/{id}/path (unit states come from the server). */
function YourPath({ current }: { current: Current }) {
  const { t } = useTranslation();
  const c = useTheme();
  const detail = current.detail.data;
  if (!current.active || current.units.length === 0) return null;
  const units = pathWindow(current.units);
  if (units.length === 0) return null;
  const href = current.href;
  const nodes = units.map((u) => ({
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
      {/* One list card: 40px round icon, dashed dividers, the current step filled green with a gold "Now" tag, locked steps muted. */}
      <Card padding={0} style={{ borderRadius: 22, paddingHorizontal: 14, paddingVertical: 4 }}>
        {nodes.map((n, i) => {
          const isNow = n.state === 'now';
          const isDone = n.state === 'done';
          return (
            <Pressable
              key={n.key}
              onPress={n.onPress}
              disabled={!n.onPress}
              accessibilityRole={n.onPress ? 'button' : 'text'}
              accessibilityLabel={`${n.title}, ${n.meta}`}
              style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 64, paddingVertical: 10, borderBottomWidth: i === nodes.length - 1 ? 0 : 1, borderBottomColor: c.line2, borderStyle: 'dashed' }}>
              <View style={{ width: 40, height: 40, borderRadius: 20, alignItems: 'center', justifyContent: 'center', backgroundColor: isNow ? c.teal : isDone ? c.tealT : c.sunk }}>
                <Icon name={isDone ? 'check' : isNow ? 'play-fill' : 'lock'} size={18} color={isNow ? c.onBrand : isDone ? c.tealX : c.ink2} />
              </View>
              <View style={{ flex: 1 }}>
                <Text weight="semibold" numberOfLines={2}>
                  {n.title}
                </Text>
                <Text variant="sm" tone="muted">
                  {n.meta}
                </Text>
              </View>
              {isNow ? <Chip tone="gold" label={t('home.now')} /> : null}
            </Pressable>
          );
        })}
      </Card>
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
