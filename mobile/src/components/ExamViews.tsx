import { useEffect, useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { ExamResult, Quiz } from '@/api/types';
import { TwoToneHeading } from '@/components/Riwaq';
import { Button, Card, Chip, Text } from '@/ui';

/** F-073: what the learner sees before an exam starts. The clock only starts on the server when they press Start. */
export function ExamIntro({ quiz, onStart, starting }: { quiz: Quiz; onStart: () => void; starting: boolean }) {
  const { t } = useTranslation();
  const none = quiz.attempts_left === 0;
  return (
    <View style={{ gap: 16 }}>
      <TwoToneHeading eyebrow={t('lms.exam')} title={quiz.title} size="h2" />
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
        <Chip tone="dim" label={t('lms.passMark', { percent: quiz.pass_percent })} />
        {quiz.time_limit_minutes ? <Chip tone="dim" icon="calendar" label={t('lms.minutes', { count: quiz.time_limit_minutes })} /> : null}
        {quiz.attempts_left != null ? <Chip tone="gold" label={t('lms.attemptsLeft', { count: quiz.attempts_left })} /> : null}
      </View>
      <Card style={{ gap: 12 }}>
        <Text tone="muted">{none ? t('lms.noAttempts') : quiz.time_limit_minutes ? t('lms.clockNote') : t('lms.noTimeLimit')}</Text>
        {quiz.passed ? <Text tone="ok">{t('lms.alreadyPassed')}</Text> : null}
        {quiz.best_score_percent != null ? <Text tone="muted">{t('lms.bestScore', { percent: quiz.best_score_percent })}</Text> : null}
        {none ? null : <Button testID="exam-start" label={t('lms.startExam')} variant="gold" size="lg" press full loading={starting} onPress={onStart} />}
      </Card>
    </View>
  );
}

/** Counts down from the server's seconds_left. Display only: the server refuses late answers on its own clock. */
export function ExamTimer({ secondsLeft }: { secondsLeft: number }) {
  const { t } = useTranslation();
  // Fixed when the timer mounts; the parent remounts it (key) when the server sends a new value.
  const [deadline] = useState(() => Date.now() + secondsLeft * 1000);
  const [now, setNow] = useState(() => Date.now());
  useEffect(() => {
    const id = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(id);
  }, []);
  const left = Math.max(0, Math.round((deadline - now) / 1000));
  const mm = String(Math.floor(left / 60)).padStart(2, '0');
  const ss = String(left % 60).padStart(2, '0');
  return (
    <View accessibilityRole="timer" accessibilityLabel={t('lms.timeLeftA11y', { minutes: Math.ceil(left / 60) })} style={{ alignSelf: 'center' }}>
      <Chip tone={left < 60 ? 'bad' : 'gold'} icon="calendar" label={`${t('lms.timeLeft')} ${mm}:${ss}`} />
    </View>
  );
}

export function ExamResultView({ result, onDone }: { result: ExamResult; onDone: () => void }) {
  const { t } = useTranslation();
  return (
    <View style={{ gap: 16 }} testID="exam-result">
      <TwoToneHeading eyebrow={t('lms.exam')} title={t('lms.youScored', { percent: result.score_percent })} size="h2" />
      <Card style={{ gap: 10 }}>
        <Text>{result.passed ? t('lms.passedExam') : t('lms.notPassedExam')}</Text>
        {result.late ? <Text tone="bad">{t('lms.lateAnswers')}</Text> : null}
        {result.attempts_left != null ? <Text tone="muted">{t('lms.attemptsLeft', { count: result.attempts_left })}</Text> : null}
        <Button label={t('common.done')} variant="gold" press full onPress={onDone} />
      </Card>
    </View>
  );
}
