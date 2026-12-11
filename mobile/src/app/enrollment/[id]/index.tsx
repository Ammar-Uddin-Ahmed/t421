import * as WebBrowser from 'expo-web-browser';
import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, Platform, Pressable, RefreshControl, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useAssignments, useCompetitions, useCompleteLesson, useEnrollment, useEnrollmentPath } from '@/api/hooks';
import type { EnrollmentDetail, EnrollmentLesson } from '@/api/types';
import { SectionTitle } from '@/components/CourseParts';
import { TwoToneHeading } from '@/components/Riwaq';
import { SessionCard, sessionPhase } from '@/components/SessionCard';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { useTheme } from '@/theme';
import { Avatar, Button, Card, Chip, CurvedHeader, Icon, Journey, Meter, SettingsRow, Text, type IconName, type JourneyNode } from '@/ui';

export default function EnrollmentScreen() {
  const colors = useTheme();
  const { t } = useTranslation();
  const { id } = useLocalSearchParams<{ id: string }>();
  const enrollmentId = Number(id);
  const query = useEnrollment(enrollmentId);
  const path = useEnrollmentPath(enrollmentId);
  const complete = useCompleteLesson(enrollmentId);
  const assignments = useAssignments(enrollmentId);
  // One request for all of the learner's competitions, sent alongside the course request; filtered to this class below.
  const competitions = useCompetitions();
  const { join, joiningId } = useJoinSession();
  const now = useNow(30_000);
  const [opening, setOpening] = useState(false);

  if (query.isLoading) return <LoadingState style={{ flex: 1 }} />;
  if (!query.data) return <ErrorState error={query.error} onRetry={() => query.refetch()} />;

  const e = query.data;
  const quran = e.course.track?.code === 'quran';
  const allLessons = e.modules.flatMap((m) => m.lessons);
  const done = allLessons.filter((l) => l.completed).length;
  const nextLessonId = allLessons.find((l) => !l.completed)?.id;
  const upcoming = e.sessions.filter((s) => sessionPhase(s, now) !== 'ended');
  const past = e.sessions.filter((s) => sessionPhase(s, now) === 'ended').reverse();

  const units = path.data?.units ?? [];
  const journeyUnit = units.find((u) => u.state === 'now') ?? units.find((u) => u.state !== 'complete') ?? units[0];
  const lessonById = new Map(allLessons.map((l) => [l.id, l]));
  const journeyNodes: JourneyNode[] = (journeyUnit?.steps ?? []).map((st) => {
    const lesson = lessonById.get(st.id);
    const state = st.state === 'complete' ? 'done' : st.state;
    return { key: String(st.id), title: st.title, state, onPress: lesson && st.state !== 'locked' ? () => openLesson(lesson) : undefined };
  });

  const messageTutor = async () => {
    setOpening(true);
    try {
      const conv = await Api.directConversation(e.cohort.id);
      router.push({ pathname: '/conversation/[id]', params: { id: String(conv.id), title: conv.title } });
    } catch (err) {
      const msg = err instanceof ApiError ? err.message : t('common.errorBody');
      if (Platform.OS === 'web') window.alert(msg);
      else Alert.alert(t('common.errorTitle'), msg);
    } finally {
      setOpening(false);
    }
  };

  const openLesson = (lesson: EnrollmentLesson) =>
    router.push({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(e.id), lessonId: String(lesson.id) } });

  return (
    <View style={{ flex: 1, backgroundColor: colors.paper }}>
      <ScrimScrollView
        contentContainerStyle={{ paddingBottom: 40 }}
        refreshControl={<RefreshControl refreshing={query.isRefetching} onRefresh={() => { void query.refetch(); void path.refetch(); }} tintColor={colors.teal} colors={[colors.teal]} />}>
      <CurvedHeader back title={e.course.title} subtitle={`${e.cohort.name} · ${e.cohort.schedule_label}`}>
        <View style={{ gap: 8, marginTop: 14 }}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 8 }}>
            <Text variant="sm" weight="semibold">
              {t('enrollment.progress', { percent: e.progress_percent })}
            </Text>
            <Text variant="sm" tone="muted">
              {t('enrollment.lessonsDone', { done, total: allLessons.length })}
            </Text>
          </View>
          <Meter value={e.progress_percent} tone="gold" label={t('enrollment.progress', { percent: e.progress_percent })} />
        </View>
      </CurvedHeader>

      {journeyUnit ? (
        <View accessibilityLabel={t('enrollment.journey')}>
          <View style={{ paddingHorizontal: 20, paddingTop: 22 }}>
            <TwoToneHeading eyebrow={t('enrollment.journey')} title={journeyUnit.title} size="h2" />
          </View>
          <Journey nodes={journeyNodes} startLabel={t('enrollment.start')} />
        </View>
      ) : null}

      <View style={{ paddingHorizontal: 20, gap: 20 }}>

      <Card style={{ gap: 16 }}>
        {e.cohort.tutor ? (
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
            <Avatar initials={e.cohort.tutor.initials} size="l" label={e.cohort.tutor.name} />
            <View style={{ flex: 1 }}>
              <Text variant="cap" tone="muted">
                {t('common.tutor')}
              </Text>
              <Text weight="semibold">{e.cohort.tutor.name}</Text>
            </View>
          </View>
        ) : null}
        <View style={{ flexDirection: 'row', gap: 10 }}>
          <View style={{ flex: 1 }}>
            <Button label={t('enrollment.messageTutor')} icon="chat-round" press full loading={opening} onPress={messageTutor} size="sm" />
          </View>
          {e.conversation_id ? (
            <View style={{ flex: 1 }}>
              <Button
                label={t('enrollment.classChat')}
                icon="group"
                variant="quiet"
                press
                full
                size="sm"
                onPress={() => router.push({ pathname: '/conversation/[id]', params: { id: String(e.conversation_id) } })}
              />
            </View>
          ) : null}
        </View>
      </Card>

      {upcoming[0] ? (
        <View>
          <SectionTitle title={t('enrollment.sessions')} />
          <View style={{ gap: 12 }}>
            {upcoming.slice(0, 3).map((s) => (
              <SessionCard key={s.id} session={s} now={now} onJoin={join} joining={joiningId === s.id} trackCode={e.course.track?.code} courseTitle={e.course.title} />
            ))}
          </View>
        </View>
      ) : null}

      <View>
        <SectionTitle title={t('enrollment.content')} />
        <View style={{ gap: 12 }}>
          {e.modules.map((m, i) => (
            <ModuleBlock key={m.id} index={i} module={m} quran={quran} nextId={nextLessonId} onOpen={openLesson} onComplete={(l) => complete.mutate(l.id)} />
          ))}
        </View>
      </View>

      {e.certificate ? (
        <Card style={{ gap: 12 }} testID="certificate-card">
          <SettingsRow icon="award" tone="gold" label={t('lms.courseCompleted')} sublabel={e.certificate.number} />
          <Button label={t('lms.viewCertificate')} variant="gold" press full onPress={() => WebBrowser.openBrowserAsync(e.certificate!.url)} />
        </Card>
      ) : null}

      {/* F-070 assignments set by the tutor */}
      <View testID="assignments-section">
        <SectionTitle title={t('lms.assignments')} />
        {(assignments.data ?? []).length === 0 ? (
          <EmptyState icon="clipboard" title={t('lms.noAssignments')} />
        ) : (
          <Card padding={16} style={{ gap: 4 }}>
            {(assignments.data ?? []).map((a) => {
              const graded = a.submission?.graded_at != null;
              const status = graded ? `${a.submission!.score} / ${a.max_score}` : a.submission ? t('lms.submitted') : t('lms.toDo');
              return (
                <SettingsRow
                  key={a.id}
                  icon="clipboard"
                  tone={quran ? 'em' : 'teal'}
                  label={a.title}
                  sublabel={status}
                  onPress={() => router.push({ pathname: '/assignment/[id]', params: { id: String(a.id), enrollmentId: String(e.id) } })}
                />
              );
            })}
          </Card>
        )}
      </View>

      {/* F-086 word match: lessons with enough reviewed phrases (never on the Quran track) */}
      {allLessons.some((l) => l.has_game) ? (
        <View testID="games-section">
          <SectionTitle title={t('engage.practiceGames')} />
          <Card padding={16} style={{ gap: 4 }}>
            {allLessons.filter((l) => l.has_game).map((l) => (
              <SettingsRow
                key={l.id}
                icon="grid"
                tone="teal"
                label={t('engage.playWordMatch')}
                sublabel={l.title}
                onPress={() => router.push({ pathname: '/game/[lessonId]', params: { lessonId: String(l.id) } })}
              />
            ))}
          </Card>
        </View>
      ) : null}

      {/* F-083 class competitions: points per learner per class, no learner named */}
      {(competitions.data ?? []).filter((comp) => comp.standings.some((row) => row.cohort_id === e.cohort.id)).map((comp) => (
        <Card key={comp.id} style={{ gap: 8 }} testID="competition-card">
          <Text variant="h3">{comp.title}</Text>
          <Text variant="sm" tone="muted">{comp.finished ? t('engage.finalResult') : t('engage.endsOn', { date: new Date(comp.ends_at).toLocaleDateString() })}</Text>
          {comp.standings.map((row) => {
            const mine = row.cohort_id === comp.my_cohort_id;
            return (
              <View key={row.cohort_id} accessible style={{ flexDirection: 'row', gap: 10, alignItems: 'center', minHeight: 32 }}>
                <Text weight={mine ? 'semibold' : undefined} style={{ width: 28 }}>{`${row.rank}.`}</Text>
                <Text weight={mine ? 'semibold' : undefined} style={{ flex: 1 }}>{mine ? `${row.name} (${t('engage.yourClass')})` : row.name}</Text>
                <Text tone="muted">{t('engage.perLearner', { score: row.score })}</Text>
              </View>
            );
          })}
        </Card>
      ))}

      <Card padding={16}>
        <SettingsRow icon="chart" tone={quran ? 'em' : 'teal'} label={t('lms.transcript')} onPress={() => router.push('/transcript')} />
      </Card>

      <View>
        <SectionTitle title={t('enrollment.materials')} />
        {e.materials.length === 0 ? (
          <EmptyState icon="file" title={t('enrollment.noMaterials')} />
        ) : (
          <Card padding={16} style={{ gap: 4 }}>
            {e.materials.map((m) => (
              <SettingsRow key={m.id} icon={materialIcon(m.type)} tone={quran ? 'em' : 'teal'} label={m.title} sublabel={m.type.toUpperCase()} onPress={() => WebBrowser.openBrowserAsync(m.url)} />
            ))}
          </Card>
        )}
      </View>

      {past.length > 0 ? (
        <View>
          <SectionTitle title={t('live.past')} />
          <View style={{ gap: 12 }}>
            {past.slice(0, 5).map((s) => (
              <SessionCard key={s.id} session={s} now={now} onJoin={join} trackCode={e.course.track?.code} courseTitle={e.course.title} onRecording={(url) => WebBrowser.openBrowserAsync(url)} />
            ))}
          </View>
        </View>
      ) : upcoming.length === 0 ? (
        <EmptyState icon="video" title={t('enrollment.noSessions')} />
      ) : null}
      </View>
      </ScrimScrollView>
    </View>
  );
}

function materialIcon(type: string): IconName {
  if (type === 'pdf') return 'file';
  if (type === 'video') return 'video';
  return 'language';
}

function ModuleBlock({
  module,
  index,
  quran,
  nextId,
  onOpen,
  onComplete,
}: {
  module: EnrollmentDetail['modules'][number];
  index: number;
  quran: boolean;
  nextId?: number;
  onOpen: (l: EnrollmentLesson) => void;
  onComplete: (l: EnrollmentLesson) => void;
}) {
  const colors = useTheme();
  const { t } = useTranslation();
  const done = module.lessons.filter((l) => l.completed).length;
  const all = done === module.lessons.length;
  const [open, setOpen] = useState(!all);
  return (
    <Card padding={0}>
      <Pressable
        role="button"
        accessibilityLabel={`${module.title}, ${done}/${module.lessons.length}`}
        aria-expanded={open}
        onPress={() => setOpen((v) => !v)}
        style={{ flexDirection: 'row', alignItems: 'center', gap: 12, padding: 16, minHeight: 64 }}>
        <View style={{ width: 32, height: 32, borderRadius: 10, backgroundColor: all ? colors.ok : quran ? colors.emT : colors.tealT, alignItems: 'center', justifyContent: 'center' }}>
          {all ? (
            <Icon name="check" size={16} color={colors.onBrand} />
          ) : (
            <Text variant="sm" weight="semibold" tone={quran ? 'em' : 'teal'}>
              {index + 1}
            </Text>
          )}
        </View>
        <View style={{ flex: 1 }}>
          <Text weight="semibold">{module.title}</Text>
          <Text variant="sm" tone="muted">
            {done}/{module.lessons.length}
          </Text>
        </View>
        <View style={{ transform: [{ rotate: open ? '180deg' : '0deg' }] }}>
          <Icon name="chevron-down" size={20} color={colors.ink2} />
        </View>
      </Pressable>
      {open ? (
        <View style={{ borderTopWidth: 1, borderTopColor: colors.line }}>
          {module.lessons.map((l) => {
            // LessonGate: a pending quiz or a locked lesson cannot be ticked here; the tick opens the lesson instead.
            const gated = !l.completed && (!!l.quiz_required || !!l.locked);
            return (
            <View key={l.id} style={{ flexDirection: 'row', alignItems: 'center', paddingHorizontal: 8 }}>
              <Pressable
                role="checkbox"
                aria-checked={l.completed} aria-disabled={l.completed || gated}
                accessibilityLabel={`${t('enrollment.markComplete')}: ${l.title}`}
                accessibilityHint={gated ? (l.locked ? t('enrollment.lessonLockedBody') : t('enrollment.quizToContinue')) : undefined}
                disabled={l.completed}
                onPress={() => (gated ? onOpen(l) : onComplete(l))}
                style={{ width: 44, height: 48, alignItems: 'center', justifyContent: 'center' }}>
                <View
                  style={{
                    width: 24,
                    height: 24,
                    borderRadius: 12,
                    alignItems: 'center',
                    justifyContent: 'center',
                    backgroundColor: l.completed ? colors.ok : colors.card,
                    borderWidth: l.completed ? 0 : 2,
                    borderColor: colors.line2,
                  }}>
                  {l.completed ? <Icon name="check" size={14} color={colors.onBrand} /> : gated ? <Icon name="lock" size={12} color={colors.ink2} /> : null}
                </View>
              </Pressable>
              <Pressable
                role="button"
                accessibilityLabel={l.title}
                onPress={() => onOpen(l)}
                style={{ flex: 1, minHeight: 52, flexDirection: 'row', alignItems: 'center', gap: 8, paddingEnd: 8 }}>
                <View style={{ flex: 1 }}>
                  <Text variant="sm" weight="semibold" tone={l.completed ? 'muted' : 'ink'}>
                    {l.title}
                  </Text>
                  {l.duration_minutes ? (
                    <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>
                      {t('common.minutes', { count: l.duration_minutes })}
                    </Text>
                  ) : null}
                </View>
                {l.locked ? <Chip label={t('enrollment.locked')} icon="lock" /> : l.id === nextId ? <Chip label={t('enrollment.upNext')} tone="gold" /> : null}
                <Icon name="chevron" size={18} color={colors.ink2} />
              </Pressable>
            </View>
            );
          })}
        </View>
      ) : null}
    </Card>
  );
}
