import * as WebBrowser from 'expo-web-browser';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useCompleteLesson, useEnrollment } from '@/api/hooks';
import { MetaLine, TrackLabel } from '@/components/CourseParts';
import { LessonPlayerPanel } from '@/components/LessonPlayerParts';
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

  const goNext = () => {
    if (next) router.replace({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(e.id), lessonId: String(next.id) } });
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
                icon="check"
                full
                variant="gold"
                loading={complete.isPending}
                onPress={() => complete.mutate(lesson.id)}
              />
            )}
          </View>
          {next ? (
            <View style={{ flex: 1 }}>
              <Button label={t('enrollment.nextLesson')} variant="quiet" press full iconEnd="chevron" onPress={goNext} />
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

      {lesson.video_url ? (
        <Pressable role="button" accessibilityLabel={t('enrollment.watchVideo')} onPress={() => WebBrowser.openBrowserAsync(lesson.video_url!)}>
          <HeroPanel tone={quran ? 'em' : 'teal'} padding={0} style={{ aspectRatio: 16 / 9, alignItems: 'center', justifyContent: 'center', gap: 8 }}>
            <View style={{ width: 64, height: 64, borderRadius: 32, backgroundColor: onDark.chip, alignItems: 'center', justifyContent: 'center' }}>
              <Icon name="play-fill" size={30} color={c.onBrand} />
            </View>
            <Text weight="semibold" color={c.onBrand}>
              {t('enrollment.watchVideo')}
            </Text>
          </HeroPanel>
        </Pressable>
      ) : null}

      <LessonPlayerPanel enrollmentId={e.id} lessonId={lesson.id} />

      {lesson.content ? (
        <Card>
          <Text style={{ lineHeight: 26 }}>{lesson.content}</Text>
        </Card>
      ) : null}

      {lesson.has_phrases ? <PhrasePractice enrollmentId={e.id} lessonId={lesson.id} /> : null}

      {lesson.has_quiz ? (
        <Button label={t('play.takeQuiz')} icon="clipboard" variant="quiet" press onPress={() => router.push({ pathname: '/quiz/[lessonId]', params: { lessonId: String(lesson.id) } })} />
      ) : null}
    </Screen>
  );
}
