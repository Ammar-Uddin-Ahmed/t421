import * as WebBrowser from 'expo-web-browser';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useCompleteLesson, useEnrollment } from '@/api/hooks';
import { Button } from '@/components/Button';
import { Icon } from '@/components/Icon';
import { Card, MetaItem, Pill, TrackBadge } from '@/components/primitives';
import { Screen } from '@/components/Screen';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { space, useTheme, useTrackPalette } from '@/theme';

export default function LessonView() {
  const colors = useTheme();
  const { t } = useTranslation();
  const { id, lessonId } = useLocalSearchParams<{ id: string; lessonId: string }>();
  const enrollmentId = Number(id);
  const query = useEnrollment(enrollmentId);
  const complete = useCompleteLesson(enrollmentId);
  const p = useTrackPalette(query.data?.course.track?.code);

  if (query.isLoading) return <LoadingState style={{ flex: 1 }} />;
  if (!query.data) return <ErrorState error={query.error} onRetry={() => query.refetch()} />;

  const e = query.data;
  const flat = e.modules.flatMap((m) => m.lessons.map((l) => ({ ...l, moduleTitle: m.title })));
  const idx = flat.findIndex((l) => String(l.id) === lessonId);
  const lesson = flat[idx];
  const next = idx >= 0 ? flat[idx + 1] : undefined;

  if (!lesson) return <EmptyState icon="book-outline" title={t('common.errorTitle')} />;

  const goNext = () => {
    if (next) router.replace({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(e.id), lessonId: String(next.id) } });
    else router.back();
  };

  return (
    <Screen
      edges={['bottom']}
      footer={
        <View style={{ flexDirection: 'row', gap: space.sm, paddingHorizontal: 20, paddingVertical: space.md, backgroundColor: colors.bg, borderTopWidth: 1, borderTopColor: colors.line }}>
          {lesson.completed ? (
            <Button title={t('enrollment.completed')} icon="checkmark-circle" variant="secondary" disabled style={{ flex: 1 }} />
          ) : (
            <Button title={t('enrollment.markComplete')} icon="checkmark" variant="track" color={p.main} loading={complete.isPending} onPress={() => complete.mutate(lesson.id)} style={{ flex: 1 }} />
          )}
          {next ? <Button title={t('enrollment.nextLesson')} variant="secondary" icon="arrow-forward" iconDirectional iconPosition="end" onPress={goNext} style={{ flex: 1 }} /> : null}
        </View>
      }>
      <Stack.Screen options={{ title: t('enrollment.lesson') }} />
      <View style={{ gap: space.sm }}>
        <TrackBadge code={e.course.track?.code} />
        <Text variant="caption" muted weight="semibold">
          {lesson.moduleTitle.toUpperCase()}
        </Text>
        <Text variant="h3" weight="bold" color={colors.ink} style={{ letterSpacing: -0.4 }}>
          {lesson.title}
        </Text>
        <View style={{ flexDirection: 'row', gap: space.md, alignItems: 'center' }}>
          {lesson.duration_minutes ? <MetaItem icon="time-outline" label={t('common.minutes', { count: lesson.duration_minutes })} /> : null}
          {lesson.completed ? <Pill label={t('enrollment.completed')} icon="checkmark-circle" color={colors.success} background={colors.successTint} /> : null}
          {complete.data && complete.data.points_awarded > 0 ? <Pill label={t('play.pointsEarned', { count: complete.data.points_awarded })} icon="star" color={colors.gold} background={colors.goldSoft} /> : null}
        </View>
      </View>

      {lesson.video_url ? (
        <Card onPress={() => WebBrowser.openBrowserAsync(lesson.video_url!)} padded={false} style={{ overflow: 'hidden', borderRadius: 24 }}>
          <View style={{ aspectRatio: 16 / 9, backgroundColor: p.deep, alignItems: 'center', justifyContent: 'center', gap: space.xs }}>
            <View style={{ width: 64, height: 64, borderRadius: 32, backgroundColor: 'rgba(255,255,255,0.18)', alignItems: 'center', justifyContent: 'center' }}>
              <Icon name="play" size={30} color={colors.onBrand} />
            </View>
            <Text weight="semibold" color={colors.onBrand}>
              {t('enrollment.watchVideo')}
            </Text>
          </View>
        </Card>
      ) : null}

      <Card>
        <Text style={{ lineHeight: 26 }}>{lesson.content}</Text>
      </Card>

      {lesson.has_quiz ? (
        <Button title={t('play.takeQuiz')} icon="help-circle-outline" variant="secondary" onPress={() => router.push({ pathname: '/quiz/[lessonId]', params: { lessonId: String(lesson.id) } })} />
      ) : null}
    </Screen>
  );
}
