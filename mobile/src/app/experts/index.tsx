/**
 * Expert sessions (F-110), both apps. Adults only and behind the expert_booking server flag (the server refuses both
 * too). The learner's own bookings first, then the experts with free times. Booking is free (no prices until F-098).
 */
import { Redirect, router, Stack } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useCancelExpertBooking, useExperts, useMyExpertBookings } from '@/api/hooks';
import type { ExpertBooking } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { ExpertCard, ExpertsEmpty } from '@/components/ExpertParts';
import { FeatureGate } from '@/components/FeatureGate';
import { SectionTitle, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { notify, openRoom } from '@/hooks/useOpenRoom';
import { dateTime, initials } from '@/lib/format';
import { Button, Card, Chip, Text, TopBar, type ChipTone } from '@/ui';

export default function GuardedExperts() {
  const { user } = useAuth();
  if (user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="expert_booking" fallback="/">
      <ExpertsScreen />
    </FeatureGate>
  );
}

const STATUS_TONE: Record<ExpertBooking['status'], ChipTone> = { requested: 'gold', confirmed: 'ok', declined: 'dim', cancelled: 'dim' };

function BookingRow({ booking }: { booking: ExpertBooking }) {
  const { t } = useTranslation();
  const cancel = useCancelExpertBooking();
  const [joining, setJoining] = useState(false);

  const join = async () => {
    setJoining(true);
    try {
      const { join_url } = await Api.joinExpertBooking(booking.id);
      await openRoom(join_url);
    } catch (e) {
      notify(t('experts.title'), e instanceof ApiError ? e.message : t('common.networkError'));
    } finally {
      setJoining(false);
    }
  };

  return (
    <Card padding={16} style={{ gap: 8 }} testID={`booking-${booking.id}`}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
        <Text weight="semibold" style={{ flex: 1 }}>
          {booking.expert.name}
        </Text>
        <Chip tone={STATUS_TONE[booking.status]} label={t(`experts.status.${booking.status}`)} testID={`booking-status-${booking.id}`} />
      </View>
      <Text variant="sm" tone="muted">
        {t('experts.when', { when: dateTime(booking.starts_at), minutes: booking.duration_minutes })}
      </Text>
      <Text variant="sm">{booking.topic}</Text>
      {booking.decline_reason ? (
        <Text variant="sm" tone="muted">
          {t('experts.reason', { reason: booking.decline_reason })}
        </Text>
      ) : null}
      {booking.is_joinable || booking.can_cancel ? (
        <View style={{ flexDirection: 'row', gap: 10, flexWrap: 'wrap' }}>
          {booking.is_joinable ? <Button label={t('experts.join')} icon="video" size="sm" variant="gold" loading={joining} onPress={() => void join()} /> : null}
          {booking.can_cancel ? (
            <Button label={t('experts.cancel')} size="sm" variant="quiet" loading={cancel.isPending} onPress={() => cancel.mutate(booking.id)} testID={`booking-cancel-${booking.id}`} />
          ) : null}
        </View>
      ) : null}
    </Card>
  );
}

function ExpertsScreen() {
  const { t } = useTranslation();
  const experts = useExperts();
  const bookings = useMyExpertBookings();

  return (
    <V2Screen edges={['top', 'bottom']} gap={14} refreshing={experts.isRefetching} onRefresh={() => void Promise.all([experts.refetch(), bookings.refetch()])}>
      <Stack.Screen options={{ headerShown: false }} />
      <TopBar title={t('experts.title')} onBack={() => (router.canGoBack() ? router.back() : router.replace('/'))} backLabel={t('common.back')} />
      <Text tone="muted">{t('experts.lead')}</Text>

      <SectionTitle title={t('experts.myBookings')} />
      {bookings.isLoading ? (
        <V2Loading />
      ) : bookings.data && bookings.data.length > 0 ? (
        bookings.data.map((b) => <BookingRow key={b.id} booking={b} />)
      ) : (
        <Text variant="sm" tone="muted" testID="no-bookings">
          {t('experts.noBookings')}
        </Text>
      )}

      <SectionTitle title={t('experts.withTimes')} />
      {experts.isLoading ? (
        <V2Loading />
      ) : experts.isError && !experts.data ? (
        <V2Error error={experts.error} onRetry={() => experts.refetch()} />
      ) : experts.data && experts.data.length > 0 ? (
        experts.data.map((e) => (
          <View key={e.id} testID={`expert-${e.id}`}>
            <ExpertCard
              initials={initials(e.name)}
              name={e.name}
              bio={e.headline ?? ''}
              languages={e.languages.join(', ') || undefined}
              priceLabel={t('experts.free')}
              priceUnit={t('experts.nextTime', { when: dateTime(e.next_slot_at) })}
              onSeeTimes={() => router.push({ pathname: '/experts/[id]', params: { id: String(e.id), name: e.name } })}
            />
          </View>
        ))
      ) : (
        <Card>
          <ExpertsEmpty />
        </Card>
      )}
    </V2Screen>
  );
}
