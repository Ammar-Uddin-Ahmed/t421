import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useQuiz, useStartExam, useSubmitExam, useSubmitQuiz } from '@/api/hooks';
import type { ExamResult, QuizResult } from '@/api/types';
import { ExamIntro, ExamResultView, ExamTimer } from '@/components/ExamViews';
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
  const startExam = useStartExam(id);
  const submitExam = useSubmitExam(id);
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const [result, setResult] = useState<QuizResult | null>(null);
  const [examResult, setExamResult] = useState<ExamResult | null>(null);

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

  // F-073: exams run on the server's clock, may be handed in with blanks, and never show the correct answers.
  if (q.kind === 'exam') {
    if (examResult) {
      return (
        <V2Screen edges={['bottom']}>
          <ExamResultView result={examResult} onDone={() => router.back()} />
        </V2Screen>
      );
    }
    if (!q.exam_session) {
      return (
        <V2Screen edges={['bottom']}>
          {startExam.isError ? <V2Error error={startExam.error} /> : null}
          <ExamIntro quiz={q} starting={startExam.isPending} onStart={() => startExam.mutate()} />
        </V2Screen>
      );
    }
    const handIn = () => submitExam.mutate(answers, { onSuccess: (res) => { setAnswers({}); setExamResult(res); } });
    return (
      <V2Screen
        edges={['bottom']}
        footer={
          <View style={{ paddingHorizontal: 20, paddingVertical: 12, backgroundColor: c.paper, borderTopWidth: 1, borderTopColor: c.line }}>
            <Button testID="exam-hand-in" label={t('lms.handInExam')} icon="check" variant="gold" size="lg" press full loading={submitExam.isPending} onPress={handIn} />
          </View>
        }>
        {q.exam_session.seconds_left != null ? <ExamTimer key={q.exam_session.started_at} secondsLeft={q.exam_session.seconds_left} /> : null}
        {submitExam.isError ? <V2Error error={submitExam.error} onRetry={handIn} /> : null}
        <QuizQuestionsView quiz={q} answers={answers} onAnswer={(qid, index) => setAnswers((prev) => ({ ...prev, [qid]: index }))} />
      </V2Screen>
    );
  }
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
