import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useGradeReview, useReviews } from '@/api/hooks';
import type { ReviewCard, ReviewGrade } from '@/api/types';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Button, Card, Text } from '@/ui';

const GRADES: ReviewGrade[] = ['again', 'hard', 'good', 'easy'];

/** F-040 spaced repetition: one card at a time; the server schedules the next review (SM-2). */
export default function ReviewScreen() {
  const { t } = useTranslation();
  const q = useReviews();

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

  const card = q.data.items[0];

  return (
    <V2Screen edges={['bottom']} refreshing={q.isRefetching} onRefresh={() => q.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('review.title')} size="h2" />
        <Text tone="muted" testID="review-due">{t('review.due', { count: q.data.due_count })}</Text>
        {card ? (
          <Flashcard key={card.id} card={card} />
        ) : (
          <Card testID="review-done">
            <V2Empty icon="refresh" title={t('review.none')} body={t('review.noneBody')} />
          </Card>
        )}
      </View>
    </V2Screen>
  );
}

/** Keyed by the card id, so revealing starts hidden for every new card. */
function Flashcard({ card }: { card: ReviewCard }) {
  const { t } = useTranslation();
  const grade = useGradeReview();
  const [revealed, setRevealed] = useState(false);

  return (
    <Card style={{ gap: 12 }} testID="review-card">
      <Text variant="sm" tone="muted">{card.lesson}</Text>
      <Text variant="h2" arabic style={{ writingDirection: 'rtl', textAlign: 'right' }}>{card.text_ar}</Text>
      {card.transliteration ? <Text tone="muted">{card.transliteration}</Text> : null}
      <Text tone="muted">{t('review.lead')}</Text>
      {revealed ? (
        <>
          <Text variant="h3" testID="review-meaning" accessibilityLiveRegion="polite">{card.meaning}</Text>
          <Text weight="semibold">{t('review.howWell')}</Text>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
            {GRADES.map((g) => (
              <Button
                key={g}
                label={t(`review.grade.${g}`)}
                variant={g === 'good' ? 'gold' : 'quiet'}
                press
                loading={grade.isPending && grade.variables?.grade === g}
                testID={`review-${g}`}
                onPress={() => grade.mutate({ itemId: card.id, grade: g })}
              />
            ))}
          </View>
        </>
      ) : (
        <Button label={t('review.show')} variant="gold" press full testID="review-show" onPress={() => setRevealed(true)} />
      )}
    </Card>
  );
}
