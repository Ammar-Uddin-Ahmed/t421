import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useQuiz, useSubmitQuiz } from '@/api/hooks';
import type { QuizResult } from '@/api/types';
import { QuizQuestionsView, QuizResultView } from '@/components/QuizViews';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useTheme } from '@/theme';
import { Button } from '@/ui';

export default function QuizScreen() {
  const c = useTheme();
  const { t } = useTranslation();
  const { lessonId } = useLocalSearchParams<{ lessonId: string }>();
  const id = Number(lessonId);
  const quiz = useQuiz(id);
  const submit = useSubmitQuiz(id);
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const [result, setResult] = useState<QuizResult | null>(null);

  if (quiz.isLoading) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (!quiz.data) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Error error={quiz.error} onRetry={() => quiz.refetch()} />
      </V2Screen>
    );
  }

  const q = quiz.data;
  const allAnswered = Object.keys(answers).length === q.questions.length;
  const onSubmit = () => submit.mutate(answers, { onSuccess: (res) => setResult(res) });
  const retry = () => {
    setAnswers({});
    setResult(null);
  };

  if (result) {
    return (
      <V2Screen edges={['bottom']}>
        <QuizResultView quiz={q} result={result} onContinue={() => router.back()} onRetry={retry} />
      </V2Screen>
    );
  }

  return (
    <V2Screen
      edges={['bottom']}
      footer={
        <View style={{ paddingHorizontal: 20, paddingVertical: 12, backgroundColor: c.paper, borderTopWidth: 1, borderTopColor: c.line }}>
          <Button label={t('play.submit')} icon="check" variant="gold" size="lg" press full disabled={!allAnswered} loading={submit.isPending} onPress={onSubmit} />
        </View>
      }>
      {submit.isError ? <V2Error error={submit.error} onRetry={onSubmit} /> : null}
      <QuizQuestionsView quiz={q} answers={answers} onAnswer={(qid, index) => setAnswers((prev) => ({ ...prev, [qid]: index }))} />
    </V2Screen>
  );
}
