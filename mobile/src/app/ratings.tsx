import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { usePendingRatings, useRate } from '@/api/hooks';
import type { PendingRating } from '@/api/types';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useTheme } from '@/theme';
import { Button, Card, Text, TextField } from '@/ui';

/**
 * F-111: rate a live class, a graded assignment or an expert session the learner took part in. Stars count at once; a
 * comment is shown to the teacher only after a moderator approves it. Child accounts give stars only (no comment field).
 */
export default function RatingsScreen() {
  const { t } = useTranslation();
  const q = usePendingRatings();
  const [message, setMessage] = useState<string | null>(null);

  return (
    <V2Screen edges={['bottom']} refreshing={q.isRefetching} onRefresh={() => q.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('platform.ratingsTitle')} size="h2" />
        {message ? <Text accessibilityLiveRegion="polite" testID="rating-message">{message}</Text> : null}
        {q.isLoading ? <V2Loading /> : !q.data ? <V2Error error={q.error} onRetry={() => q.refetch()} /> : null}
        {q.data && q.data.data.length === 0 ? <Text tone="muted" testID="nothing-to-rate">{t('platform.nothingToRate')}</Text> : null}
        {q.data?.data.map((item) => (
          <RateCard key={`${item.subject_type}-${item.subject_id}`} item={item} commentsAllowed={q.data.meta.comments_allowed} onDone={setMessage} />
        ))}
      </View>
    </V2Screen>
  );
}

function RateCard({ item, commentsAllowed, onDone }: { item: PendingRating; commentsAllowed: boolean; onDone: (m: string) => void }) {
  const { t } = useTranslation();
  const c = useTheme();
  const rate = useRate();
  const [stars, setStars] = useState(0);
  const [comment, setComment] = useState('');

  return (
    <Card style={{ gap: 8 }} testID={`rate-${item.subject_type}-${item.subject_id}`}>
      <Text weight="semibold">{item.title}</Text>
      <Text variant="sm" tone="muted">{`${t(`platform.subject.${item.subject_type}`)} · ${item.teacher}`}</Text>
      <View style={{ flexDirection: 'row', gap: 8 }} accessibilityRole="radiogroup">
        {[1, 2, 3, 4, 5].map((n) => (
          <Pressable
            key={n}
            onPress={() => setStars(n)}
            accessibilityRole="radio"
            accessibilityState={{ checked: stars === n }}
            accessibilityLabel={t('platform.starsLabel', { n })}
            style={{ minWidth: 44, minHeight: 44, alignItems: 'center', justifyContent: 'center', borderRadius: 22, borderWidth: 1, borderColor: stars >= n ? c.gold : c.line }}
            testID={`star-${n}`}
          >
            <Text tone={stars >= n ? 'gold' : 'muted'}>★</Text>
          </Pressable>
        ))}
      </View>
      {commentsAllowed ? <TextField label={t('platform.comment')} value={comment} onChangeText={setComment} /> : null}
      <Button
        label={t('platform.sendRating')}
        disabled={stars === 0}
        loading={rate.isPending}
        testID="send-rating"
        onPress={() =>
          rate.mutate(
            { subject_type: item.subject_type, subject_id: item.subject_id, stars, comment: comment.trim() || undefined },
            { onSuccess: (r) => onDone(r.status === 'pending' ? t('platform.ratingPending') : t('platform.ratingThanks')) },
          )
        }
      />
    </Card>
  );
}
