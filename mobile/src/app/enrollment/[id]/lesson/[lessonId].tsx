import { router, Stack, useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useCompleteLesson, useEnrollment } from '@/api/hooks';
import { MetaLine, TrackLabel } from '@/components/CourseParts';
import { LessonVideo } from '@/components/LessonVideo';
import { TwoToneHeading } from '@/components/Riwaq';
import { Screen } from '@/components/Screen';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { onDark, useTheme } from '@/theme';
import { Button, Card, Chip, HeroPanel, Icon, Text } from '@/ui';

/** Entry to the speaking practice. Shown only when the server says the lesson has published, reviewed phrases. */
function PhrasePractice({ enrollmentId, lessonId }: { enrollmentId: number; lessonId: number }) {
  const { t } = useTranslation();
  return (
    <HeroPanel padding={18} style={{ borderRadius: 24, gap: 10 }}>
      <Chip tone="dark" icon="speaker" label={t('speak.listenRead')} />
      <Text variant="h2" tone="onFill" style={{ lineHeight: 30 }}>
        {t('speaking.practise')}
      </Text>
      <Text variant="sm" color={onDark.soft}>
        {t('speaking.practiseBody')}
      </Text>
      <Button
        label={t('speaking.practise')}
        variant="gold"
        press
        full
        icon="play-fill"
        onPress={() => router.push({ pathname: '/practice/[lessonId]', params: { lessonId: String(lessonId), enrollmentId: String(enrollmentId) } })}
      />
    </HeroPanel>
  );
}

export default function LessonView() {
  const c = useTheme();
  const { t } = useTranslation();
  const { id, lessonId } = useLocalSearchParams<{ id: string; lessonId: string }>();
  const enrollmentId = Number(id);
  const query = useEnrollment(enrollmentId);
  const complete = useCompleteLesson(enrollmentId);

  if (query.isLoading) return <LoadingState style={{ flex: 1 }} />;
  if (!query.data) return <ErrorState error={query.error} onRetry={() => query.refetch()} />;

  const e = query.data;
  const quran = e.course.track?.code === 'quran';
  const flat = e.modules.flatMap((m) => m.lessons.map((l) => ({ ...l, moduleTitle: m.title })));
  const idx = flat.findIndex((l) => String(l.id) === lessonId);
  const lesson = flat[idx];
  const next = idx >= 0 ? flat[idx + 1] : undefined;

  if (!lesson) return <EmptyState icon="book" title={t('common.errorTitle')} />;

  const openLesson = (lessonId: number) =>
    router.replace({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(e.id), lessonId: String(lessonId) } });

  // LessonGate (enforced on the server): locked behind an earlier lesson's quiz.
  if (lesson.locked) {
    const blockerId = lesson.blocked_by_lesson_id;
    return (
      <Screen edges={['bottom']}>
        <Stack.Screen options={{ title: t('enrollment.lesson') }} />
        <EmptyState icon="lock" title={t('enrollment.lessonLocked')} body={t('enrollment.lessonLockedBody')} />
        {blockerId ? <Button label={t('enrollment.goToQuizLesson')} variant="gold" press full icon="clipboard" onPress={() => openLesson(blockerId)} testID="go-to-quiz-lesson" /> : null}
      </Screen>
    );
  }

  // The quiz must be passed before the lesson can be completed or the next one opened.
  const quizPending = !!lesson.quiz_required && !lesson.completed;
  const nextBlocked = quizPending || !!next?.locked;
  const takeQuiz = () => router.push({ pathname: '/quiz/[lessonId]', params: { lessonId: String(lesson.id) } });

  const goNext = () => {
    if (next) openLesson(next.id);
    else router.back();
  };

  return (
    <Screen
      edges={['bottom']}
      footer={
        <View style={{ flexDirection: 'row', gap: 12, paddingHorizontal: 20, paddingVertical: 12, backgroundColor: c.card, borderTopWidth: 1, borderTopColor: c.line }}>
          <View style={{ flex: 1 }}>
            {lesson.completed ? (
              <Button label={t('enrollment.completed')} icon="check" variant="quiet" disabled full />
            ) : (
              <Button
                label={t('enrollment.markComplete')}
                icon={quizPending ? 'lock' : 'check'}
                full
                variant={quizPending ? 'quiet' : 'gold'}
                disabled={quizPending}
                loading={complete.isPending}
                onPress={() => complete.mutate(lesson.id)}
                testID="mark-complete"
              />
            )}
          </View>
          {next ? (
            <View style={{ flex: 1 }}>
              <Button label={t('enrollment.nextLesson')} variant="quiet" press full iconEnd={nextBlocked ? 'lock' : 'chevron'} disabled={nextBlocked} onPress={goNext} testID="next-lesson" />
            </View>
          ) : null}
        </View>
      }>
      <Stack.Screen options={{ title: t('enrollment.lesson') }} />
      <View style={{ gap: 8 }}>
        <TrackLabel code={e.course.track?.code} />
        <TwoToneHeading eyebrow={lesson.moduleTitle} title={lesson.title} size="h1" center={false} />
        <View style={{ flexDirection: 'row', gap: 12, alignItems: 'center', flexWrap: 'wrap' }}>
          {lesson.duration_minutes ? <MetaLine icon="gauge" label={t('common.minutes', { count: lesson.duration_minutes })} /> : null}
          {lesson.completed ? <Chip label={t('enrollment.completed')} tone="ok" icon="check" /> : null}
          {complete.data && complete.data.points_awarded > 0 ? <Chip label={t('play.pointsEarned', { count: complete.data.points_awarded })} tone="gold" icon="star-fill" /> : null}
        </View>
      </View>

      <LessonVideo key={lesson.id} videoUrl={lesson.video_url} embedUrl={lesson.video_embed_url} tone={quran ? 'em' : 'teal'} />

      {lesson.transcript ? (
        <Card>
          <Text weight="bold" style={{ marginBottom: 8 }}>{t('enrollment.videoTranscript')}</Text>
          <Text variant="sm" weight="bold" style={{ marginBottom: 8 }}>{t('enrollment.videoTranscriptDescription')}</Text>
          <Text style={{ lineHeight: 26 }}>{lesson.transcript}</Text>
        </Card>
      ) : lesson.content ? (
        <Card>
          <Text style={{ lineHeight: 26 }}>{lesson.content}</Text>
        </Card>
      ) : null}

      {lesson.has_phrases ? <PhrasePractice enrollmentId={e.id} lessonId={lesson.id} /> : null}
      {lesson.has_phrases ? (
        <Button label={t('listen.title')} icon="speaker" variant="quiet" press testID="listen-link" onPress={() => router.push({ pathname: '/listen/[lessonId]', params: { lessonId: String(lesson.id) } })} />
      ) : null}

      {quizPending ? (
        <Card style={{ gap: 12 }} testID="quiz-gate">
          <View style={{ flexDirection: 'row', gap: 8, alignItems: 'flex-start' }}>
            <Icon name="lock" size={18} color={c.ink2} />
            <Text variant="sm" tone="muted" style={{ flex: 1 }}>
              {t('enrollment.quizToContinue')}
            </Text>
          </View>
          <Button label={t('play.takeQuiz')} icon="clipboard" variant="gold" press full onPress={takeQuiz} testID="take-quiz" />
        </Card>
      ) : lesson.has_quiz ? (
        <Button label={t('play.takeQuiz')} icon="clipboard" variant="quiet" press onPress={takeQuiz} testID="take-quiz" />
      ) : null}
    </Screen>
  );
}
