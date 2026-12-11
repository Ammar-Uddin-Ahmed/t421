/**
 * One expert's free times (F-110): choose a time, say what you need help with, send the request. The expert confirms or
 * declines it; the result shows under My bookings. Adults only, behind the expert_booking server flag.
 */
import { Redirect, router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { useBookExpert, useExpertSlots } from '@/api/hooks';
import { useAuth } from '@/auth/AuthProvider';
import { FeatureGate } from '@/components/FeatureGate';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { notify } from '@/hooks/useOpenRoom';
import { dateTime } from '@/lib/format';
import { Button, Card, Chip, Text, TextField, TopBar } from '@/ui';

export default function GuardedExpert() {
  const { user } = useAuth();
  if (user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="expert_booking" fallback="/">
      <ExpertScreen />
    </FeatureGate>
  );
}

function ExpertScreen() {
  const { t } = useTranslation();
  const params = useLocalSearchParams<{ id: string; name?: string }>();
  const expertId = Number(params.id);
  const slots = useExpertSlots(expertId);
  const book = useBookExpert();
  const [slotId, setSlotId] = useState<number | null>(null);
  const [topic, setTopic] = useState('');
  const [error, setError] = useState<string | null>(null);
  const canSend = slotId !== null && topic.trim().length >= 5 && !book.isPending;

  const send = () => {
    if (slotId === null) return;
    setError(null);
    book.mutate(
      { slotId, topic: topic.trim() },
      {
        onSuccess: (res) => {
          notify(t('experts.title'), res.message);
          router.replace('/experts');
        },
        onError: (e) => {
          setError(e instanceof ApiError ? e.message : t('common.networkError'));
          void slots.refetch();
        },
      },
    );
  };

  return (
    <V2Screen edges={['top', 'bottom']} gap={14}>
      <Stack.Screen options={{ headerShown: false }} />
      <TopBar title={params.name ?? t('experts.title')} onBack={() => (router.canGoBack() ? router.back() : router.replace('/experts'))} backLabel={t('common.back')} />
      {slots.isLoading ? (
        <V2Loading />
      ) : slots.isError && !slots.data ? (
        <V2Error error={slots.error} onRetry={() => slots.refetch()} />
      ) : !slots.data || slots.data.length === 0 ? (
        <Card>
          <Text tone="muted" testID="no-slots">
            {t('experts.noTimes')}
          </Text>
        </Card>
      ) : (
        <Card style={{ gap: 14 }}>
          <Text variant="h3">{t('experts.chooseTime')}</Text>
          <View role="radiogroup" accessibilityLabel={t('experts.availableTimes')} style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
            {slots.data.map((s) => (
              <Chip
                key={s.id}
                label={t('experts.when', { when: dateTime(s.starts_at), minutes: s.duration_minutes })}
                selected={slotId === s.id}
                onPress={() => setSlotId(s.id)}
                testID={`slot-${s.id}`}
              />
            ))}
          </View>
          <TextField label={t('experts.topic')} helper={t('experts.topicHelp')} value={topic} onChangeText={setTopic} testID="booking-topic" />
          {error ? (
            <Text tone="bad" role="alert">
              {error}
            </Text>
          ) : null}
          <Button label={t('experts.sendRequest')} variant="gold" full disabled={!canSend} loading={book.isPending} onPress={send} testID="booking-send" />
        </Card>
      )}
    </V2Screen>
  );
}
