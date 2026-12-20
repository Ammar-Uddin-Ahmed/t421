import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { PracticeQuestion } from '@/lib/religiousContent';
import { Button, Card, RadioOption, Text } from '@/ui';

/** Practice questions of published religious content. Answers are checked on the phone: nothing is sent, scored or saved. */
export function PracticeQuiz({ questions }: { questions: PracticeQuestion[] }) {
  const { t } = useTranslation();
  const [picked, setPicked] = useState<Record<number, number>>({});
  const done = Object.keys(picked).length === questions.length;
  const right = questions.filter((q, i) => picked[i] === q.answer).length;

  return (
    <Card style={{ gap: 18 }} testID="content-quiz">
      <View style={{ gap: 2 }}>
        <Text role="heading" weight="semibold">{t('religiousContent.quiz')}</Text>
        <Text variant="sm" tone="muted">{t('religiousContent.quizNote')}</Text>
      </View>
      {questions.map((q, i) => {
        const choice = picked[i];
        const answered = choice !== undefined;
        return (
          <View key={i} style={{ gap: 8 }}>
            <Text weight="semibold">{i + 1}. {q.question}</Text>
            <View role="radiogroup" accessibilityLabel={q.question} style={{ gap: 8 }}>
              {q.options.map((option, o) => {
                const state = !answered ? undefined : o === q.answer ? 'good' : o === choice ? 'bad' : undefined;
                return (
                  <RadioOption
                    key={o}
                    label={option}
                    selected={choice === o}
                    state={state}
                    stateLabel={state === 'good' ? t('play.correct') : state === 'bad' ? t('play.incorrect') : undefined}
                    onPress={answered ? undefined : () => setPicked((p) => ({ ...p, [i]: o }))}
                  />
                );
              })}
            </View>
            {answered ? (
              <View aria-live="polite" style={{ gap: 2 }}>
                <Text weight="semibold" tone={choice === q.answer ? 'ok' : 'bad'}>{choice === q.answer ? t('play.correct') : t('play.incorrect')}</Text>
                {q.explanation ? <Text variant="sm" tone="muted">{q.explanation}</Text> : null}
              </View>
            ) : null}
          </View>
        );
      })}
      {done ? (
        <View style={{ gap: 10 }}>
          <Text role="status" weight="semibold">{t('religiousContent.quizScore', { right, total: questions.length })}</Text>
          <Button label={t('play.tryAgain')} icon="refresh" variant="quiet" onPress={() => setPicked({})} />
        </View>
      ) : null}
    </Card>
  );
}
