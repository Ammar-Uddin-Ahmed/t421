import { router } from 'expo-router';
import { Pressable, RefreshControl, ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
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
import { onDark, useTheme } from '@/theme';
import { Avatar, Button, Card, Chip, FeatureGrid, FeatureTile, HeroPanel, Icon, IconTile, LogoMark, Meter, PathTimeline, ProgressRing, SettingsRow, StarPattern, StatChip, Text, type PathNode } from '@/ui';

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
  const insets = useSafeAreaInsets();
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
  const lessonOrSpeak = () => (current.href ? router.push(current.href) : router.navigate('/speak'));
  const dateLabel = new Intl.DateTimeFormat(i18n.language, { weekday: 'short', day: 'numeric', month: 'short' }).format(new Date(now));
  const unread = useUnreadCount();

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <ScrollView
        contentContainerStyle={{ paddingBottom: 32 }}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={c.teal} colors={[c.teal]} />}>
        {/* Curved teal header: avatar (opens Me), date and greeting, streak chip, messages */}
        <View style={{ backgroundColor: c.teal, borderBottomLeftRadius: 32, borderBottomRightRadius: 32, overflow: 'hidden', paddingTop: insets.top + 12, paddingBottom: 108, paddingHorizontal: 20 }}>
          <StarPattern opacity={0.07} />
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 48 }}>
            <Pressable onPress={() => router.navigate('/profile')} accessibilityRole="button" accessibilityLabel={t('tabs.me')} style={{ minWidth: 44, minHeight: 44, justifyContent: 'center' }}>
              <Avatar initials={user?.initials || '·'} size="m" me label={user?.name} />
            </Pressable>
            <View style={{ flex: 1 }}>
              <Text weight="semibold" tone="onFill" numberOfLines={1} style={{ fontSize: 18, lineHeight: 24 }}>
                {firstName ? `${t(greetingKey())}, ${firstName}` : t(greetingKey())}
              </Text>
              <Text variant="sm" color={onDark.soft}>
                {dateLabel}
              </Text>
            </View>
            {!quiet && progress.data ? <StatChip solid kind="streak" value={progress.data.current_streak} label={t('home.streakDays', { count: progress.data.current_streak })} /> : null}
            <MessageButton />
          </View>
        </View>

        <View style={{ paddingHorizontal: 16, gap: 16, marginTop: -88 }}>
          {/* Two overlapping cards: next live class and today's goal */}
          <View style={{ flexDirection: 'row', gap: 12 }}>
            <Pressable
              onPress={() => (nextSession && joinable ? join(nextSession.id) : router.navigate('/live'))}
              accessibilityRole="button"
              accessibilityLabel={nextSession ? `${t('home.nextLive')}, ${nextSession.title}` : t('home.noLive')}
              style={{ flex: 1 }}>
              <HeroPanel tone="live" padding={16} style={{ borderRadius: 24, minHeight: 132, justifyContent: 'space-between' }}>
                <Text variant="cap" color={onDark.soft}>
                  {t('home.nextLive')}
                </Text>
                {nextSession ? (
                  <View style={{ gap: 2 }}>
                    <Text weight="semibold" tone="onFill" numberOfLines={2} style={{ fontSize: 17, lineHeight: 22 }}>
                      {nextSession.title}
                    </Text>
                    <Text variant="sm" color={onDark.soft} numberOfLines={1}>
                      {dateTime(nextSession.starts_at)}
                    </Text>
                    <Text variant="sm" weight="semibold" tone="onFill">
                      {sessionPhase(nextSession, now) === 'live' ? t('live.liveNow') : joinable ? t('live.join') : t('live.startsIn', { time: countdown(nextSession.starts_at, now) })}
                    </Text>
                  </View>
                ) : (
                  <Text tone="onFill">{upcoming.isLoading ? t('common.loading') : t('home.noLive')}</Text>
                )}
              </HeroPanel>
            </Pressable>
            {goal ? (
              <Card onPress={lessonOrSpeak} padding={16} accessibilityLabel={`${t('home.dailyGoal')}, ${t('home.goalCount', { done: goal.done, target: goal.target })}`} style={{ flex: 1, minHeight: 132, borderRadius: 24, justifyContent: 'space-between' }}>
                <Text variant="cap" tone="muted">
                  {t('home.dailyGoal')}
                </Text>
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
                  <ProgressRing value={goal.target > 0 ? (goal.done / goal.target) * 100 : 0} size={56} stroke={6} tone="teal" label={t('home.dailyGoal')}>
                    <Text weight="semibold" style={{ fontSize: 13, fontVariant: ['tabular-nums'] }}>{`${goal.done}/${goal.target}`}</Text>
                  </ProgressRing>
                  <Text variant="sm" tone="muted" style={{ flex: 1 }}>
                    {goal.target > 0 && goal.done >= goal.target && !quiet ? t('home.goalReached') : t('home.goalLeft', { count: goal.remaining })}
                  </Text>
                </View>
              </Card>
            ) : null}
          </View>

          {/* 4 x 2 raised feature tiles */}
          <FeatureGrid>
            {[
              <FeatureTile key="lessons" icon="book" label={t('home.tileLessons')} onPress={() => (current.active ? router.push({ pathname: '/enrollment/[id]', params: { id: String(current.active.id) } }) : router.push('/courses'))} />,
              <FeatureTile key="quran" icon="file" tone="em" label={t('home.tileQuran')} onPress={() => router.push({ pathname: '/courses', params: { track: 'quran' } })} />,
              <FeatureTile key="phrases" icon="message" tone="gold" label={t('home.tilePhrases')} onPress={lessonOrSpeak} />,
              <FeatureTile key="speaking" icon="mic" tone="flame" label={t('home.tileSpeaking')} onPress={lessonOrSpeak} />,
              <FeatureTile key="classes" icon="calendar" label={t('tabs.classes')} onPress={() => router.navigate('/live')} />,
              <FeatureTile key="chat" icon="chat" tone="ind" label={t('home.tileTutor')} badge={unread || undefined} onPress={() => router.push('/chat')} />,
              <FeatureTile key="ranks" icon="trophy" tone="gold" label={t('tabs.ranks')} onPress={() => router.navigate('/ranks')} />,
              <FeatureTile key="more" icon="grid" tone="em" label={t('home.tileMore')} onPress={() => router.navigate('/profile')} />,
            ]}
          </FeatureGrid>

          <ContinueCard current={current} />

          {/* Quiet mode: no streak card, no streak or points chips, no goal-reached wording. */}
          {features.grace_days && !quiet && progress.data?.week ? <StreakCard week={progress.data.week} streak={progress.data.current_streak} /> : null}

          <ProgressCard />

      {features.voice_commands || features.ai_tutor || features.expert_booking || features.kids_mode ? <FlaggedRows /> : null}

      <YourPath current={current} />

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

        </View>
      </ScrollView>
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
