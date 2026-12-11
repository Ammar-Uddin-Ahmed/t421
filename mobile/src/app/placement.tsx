import { router } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { usePlacement, useSubmitPlacement } from '@/api/hooks';
import type { PlacementResult } from '@/api/types';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Button, Card, Chip, SettingsRow, Text } from '@/ui';

/** F-034 placement test: answers are graded on the server; the result suggests courses at the CEFR level (F-035). */
export default function PlacementScreen() {
  const { t } = useTranslation();
  const q = usePlacement();
  const submit = useSubmitPlacement();
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const [retake, setRetake] = useState(false);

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

  const { available, questions, latest } = q.data;
  const showPaper = available && (!latest || retake);

  return (
    <V2Screen edges={['bottom']}>
      <View style={{ gap: 14 }}>
        <TwoToneHeading title={t('placement.title')} size="h2" />
        <Text tone="muted">{t('placement.lead')}</Text>

        {latest && !retake ? <ResultCard result={latest} /> : null}
        {latest && !retake && available ? <Button label={t('placement.again')} variant="quiet" full onPress={() => { setAnswers({}); setRetake(true); }} /> : null}

        {!available ? (
          <Card testID="placement-unavailable">
            <Text>{t('placement.unavailable')}</Text>
          </Card>
        ) : null}

        {showPaper ? (
          <>
            {questions.map((question, i) => (
              <Card key={question.id} style={{ gap: 10 }}>
                <Text weight="semibold">{`${i + 1}. ${question.prompt}`}</Text>
                <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }} accessibilityRole="radiogroup">
                  {question.options.map((option, j) => (
                    <Chip key={j} label={option} selected={answers[question.id] === j} onPress={() => setAnswers((a) => ({ ...a, [question.id]: j }))} />
                  ))}
                </View>
              </Card>
            ))}
            <Button
              label={t('placement.submit')}
              variant="gold"
              press
              full
              loading={submit.isPending}
              testID="placement-submit"
              onPress={() => submit.mutate(answers, { onSuccess: () => setRetake(false) })}
            />
          </>
        ) : null}
      </View>
    </V2Screen>
  );
}

function ResultCard({ result }: { result: PlacementResult }) {
  const { t } = useTranslation();
  return (
    <Card style={{ gap: 8 }} testID="placement-result">
      <Text variant="h3" accessibilityLiveRegion="polite">{t('placement.yourLevel', { level: result.level_label })}</Text>
      <Text tone="muted">{t('placement.score', { correct: result.correct, total: result.total })}</Text>
      {result.courses.length === 0 ? (
        <Text>{t('placement.noCourses')}</Text>
      ) : (
        result.courses.map((c) => (
          <SettingsRow key={c.id} icon="book" tone="teal" label={c.title} onPress={() => router.push({ pathname: '/course/[slug]', params: { slug: c.slug } })} />
        ))
      )}
    </Card>
  );
}
