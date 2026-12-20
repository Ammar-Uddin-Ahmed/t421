import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useFocusAreas } from '@/api/hooks';
import type { FocusArea } from '@/api/types';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Button, Card, Text } from '@/ui';

/** F-064 focus areas: the lessons the learner finds hardest, from their quizzes, reviews and games. */
export default function FocusScreen() {
  const { t } = useTranslation();
  const q = useFocusAreas();

  if (q.isLoading) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (!q.data) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      </V2Screen>
    );
  }

  return (
    <V2Screen edges={['bottom']} refreshing={q.isRefetching} onRefresh={() => q.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('focus.title')} size="h2" />
        <Text tone="muted">{t('focus.lead')}</Text>
        {q.data.length === 0 ? (
          <Card testID="focus-empty">
            <V2Empty icon="bulb" title={t('focus.none')} body={t('focus.noneBody')} />
          </Card>
        ) : (
          q.data.map((spot) => <Spot key={spot.lesson_id} spot={spot} />)
        )}
      </View>
    </V2Screen>
  );
}

function Spot({ spot }: { spot: FocusArea }) {
  const { t } = useTranslation();
  const lessonId = String(spot.lesson_id);

  return (
    <Card style={{ gap: 10 }} testID="focus-spot">
      <Text variant="sm" tone="muted">{spot.course}</Text>
      <Text variant="h3" accessibilityRole="header">{spot.lesson}</Text>
      {spot.quiz ? (
        <View style={{ gap: 4 }} testID="focus-quiz">
          <Text weight="semibold">{t('focus.quiz', { wrong: spot.quiz.wrong, total: spot.quiz.total })}</Text>
          {spot.quiz.questions.map((question) => (
            <Text key={question} variant="sm" tone="muted">{`• ${question}`}</Text>
          ))}
        </View>
      ) : null}
      {spot.phrases.length > 0 ? (
        <View style={{ gap: 4 }} testID="focus-phrases">
          <Text weight="semibold">{t('focus.phrases')}</Text>
          {spot.phrases.map((phrase) => (
            <View key={phrase.text_ar} accessible style={{ gap: 2 }}>
              <Text variant="h3" arabic style={{ writingDirection: 'rtl', textAlign: 'right' }}>{phrase.text_ar}</Text>
              <Text variant="sm" tone="muted">{phrase.meaning}</Text>
            </View>
          ))}
        </View>
      ) : null}
      {spot.game ? <Text weight="semibold" testID="focus-game">{t('focus.game', { correct: spot.game.correct, total: spot.game.total })}</Text> : null}
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
        <Button
          label={t('focus.goOver')}
          variant="gold"
          press
          onPress={() => router.push({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(spot.enrollment_id), lessonId } })}
        />
        {spot.quiz ? <Button label={t('focus.retakeQuiz')} variant="quiet" press onPress={() => router.push({ pathname: '/quiz/[lessonId]', params: { lessonId } })} /> : null}
        {spot.phrases.length > 0 ? <Button label={t('review.title')} variant="quiet" press onPress={() => router.push('/review')} /> : null}
        {spot.game ? <Button label={t('engage.playWordMatch')} variant="quiet" press onPress={() => router.push({ pathname: '/game/[lessonId]', params: { lessonId } })} /> : null}
      </View>
    </Card>
  );
}
