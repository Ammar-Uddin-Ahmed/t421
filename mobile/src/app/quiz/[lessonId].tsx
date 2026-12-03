import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useQuiz, useSubmitQuiz } from '@/api/hooks';
import type { QuizResult } from '@/api/types';
import { Button } from '@/components/Button';
import { Icon } from '@/components/Icon';
import { Card, Pill, ProgressBar } from '@/components/primitives';
import { Screen } from '@/components/Screen';
import { ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { radius, space, useTheme } from '@/theme';

export default function QuizScreen() {
  const colors = useTheme();
  const { t } = useTranslation();
  const { lessonId } = useLocalSearchParams<{ lessonId: string }>();
  const id = Number(lessonId);
  const quiz = useQuiz(id);
  const submit = useSubmitQuiz(id);
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const [result, setResult] = useState<QuizResult | null>(null);

  if (quiz.isLoading) return <LoadingState style={{ flex: 1 }} />;
  if (!quiz.data) return <ErrorState error={quiz.error} onRetry={() => quiz.refetch()} />;

  const q = quiz.data;
  const answered = Object.keys(answers).length;
  const allAnswered = answered === q.questions.length;

  const onSubmit = () => submit.mutate(answers, { onSuccess: (res) => setResult(res) });
  const retry = () => {
    setAnswers({});
    setResult(null);
  };

  if (result) {
    return (
      <Screen edges={['bottom']}>
        <Card style={{ alignItems: 'center', gap: space.sm }}>
          <Icon name={result.passed ? 'trophy' : 'refresh-circle'} size={44} color={result.passed ? colors.gold : colors.subtle} />
          <Text variant="h2" weight="bold" color={colors.ink}>
            {t('play.score', { percent: result.score_percent })}
          </Text>
          <Text muted style={{ textAlign: 'center' }}>
            {result.passed ? t('play.passed') : t('play.failed')}
          </Text>
          {result.points_awarded > 0 ? <Pill label={t('play.pointsEarned', { count: result.points_awarded })} icon="star" color={colors.gold} background={colors.goldSoft} /> : null}
        </Card>

        <View style={{ gap: space.sm }}>
          {q.questions.map((question, i) => {
            const r = result.results.find((x) => x.question_id === question.id);
            if (!r) return null;
            const correctText = question.options.find((o) => o.index === r.correct_index)?.text;
            return (
              <Card key={question.id} style={{ gap: 6 }}>
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.xs }}>
                  <Icon name={r.is_correct ? 'checkmark-circle' : 'close-circle'} size={20} color={r.is_correct ? colors.success : colors.danger} />
                  <Text variant="caption" weight="bold" color={r.is_correct ? colors.success : colors.danger}>
                    {r.is_correct ? t('play.correct') : t('play.incorrect')} · {i + 1}
                  </Text>
                </View>
                <Text weight="semibold" color={colors.ink}>
                  {question.prompt}
                </Text>
                {!r.is_correct && correctText ? <Text variant="small">{correctText}</Text> : null}
                {r.explanation ? (
                  <Text variant="small" muted>
                    {r.explanation}
                  </Text>
                ) : null}
              </Card>
            );
          })}
        </View>

        <View style={{ gap: space.sm }}>
          {!result.passed ? <Button title={t('play.tryAgain')} icon="refresh" onPress={retry} /> : null}
          <Button title={t('play.backToLesson')} variant="secondary" onPress={() => router.back()} />
        </View>
      </Screen>
    );
  }

  return (
    <Screen
      edges={['bottom']}
      footer={
        <View style={{ paddingHorizontal: 20, paddingVertical: space.md, backgroundColor: colors.bg, borderTopWidth: 1, borderTopColor: colors.line }}>
          <Button title={t('play.submit')} icon="checkmark" disabled={!allAnswered} loading={submit.isPending} onPress={onSubmit} />
        </View>
      }>
      <View style={{ gap: space.xs }}>
        <Text variant="h3" weight="bold" color={colors.ink}>
          {q.title}
        </Text>
        <View style={{ flexDirection: 'row', gap: space.xs, flexWrap: 'wrap' }}>
          <Pill label={t('play.passMark', { percent: q.pass_percent })} />
          {!q.passed && q.points_reward > 0 ? <Pill label={t('play.reward', { count: q.points_reward })} icon="star" color={colors.gold} background={colors.goldSoft} /> : null}
        </View>
        <ProgressBar value={(answered / q.questions.length) * 100} />
      </View>

      {submit.isError ? <ErrorState error={submit.error} onRetry={onSubmit} /> : null}

      {q.questions.map((question, i) => (
        <View key={question.id} style={{ gap: space.xs }}>
          <Text variant="caption" muted weight="semibold">
            {t('play.question', { current: i + 1, total: q.questions.length })}
          </Text>
          <Text weight="bold" color={colors.ink}>
            {question.prompt}
          </Text>
          {question.options.map((option) => {
            const selected = answers[question.id] === option.index;
            return (
              <Pressable
                key={option.index}
                accessibilityRole="radio"
                accessibilityState={{ selected }}
                onPress={() => setAnswers((prev) => ({ ...prev, [question.id]: option.index }))}
                style={{
                  padding: space.sm + 2,
                  borderRadius: radius.md,
                  borderWidth: 1.5,
                  borderColor: selected ? colors.btn : colors.line,
                  backgroundColor: selected ? colors.brandSoft : colors.surface,
                }}>
                <Text weight={selected ? 'bold' : 'medium'} color={colors.ink}>
                  {option.text}
                </Text>
              </Pressable>
            );
          })}
        </View>
      ))}
    </Screen>
  );
}
