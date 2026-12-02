import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import type { Order, Payment } from '@/api/types';
import { Button } from '@/components/Button';
import { Icon, type IconName } from '@/components/Icon';
import { Card, Divider } from '@/components/primitives';
import { Text } from '@/components/Text';
import { money2 } from '@/lib/format';
import { isTerminal, paymentFlow } from '@/lib/payments';
import { space, useTheme } from '@/theme';

type Phase = 'checking' | 'success' | 'failed' | 'pending';

const POLL_MS = 2000;
const MAX_ATTEMPTS = 30; // ~1 minute

export default function PaymentResult() {
  const colors = useTheme();
  const { t } = useTranslation();
  const qc = useQueryClient();
  const params = useLocalSearchParams<{ paymentId?: string; order?: string; status?: string; cohortId?: string; slug?: string }>();
  const orderNumber = params.order;
  const paymentId = params.paymentId ? Number(params.paymentId) : orderNumber ? paymentFlow.paymentsByOrder[orderNumber] : undefined;

  const [phase, setPhase] = useState<Phase>('checking');
  const [payment, setPayment] = useState<Payment | null>(null);
  const [order, setOrder] = useState<Order | null>(null);
  const [round, setRound] = useState(0);

  const finish = useCallback(
    (next: Phase) => {
      setPhase(next);
      if (next === 'success') {
        void qc.invalidateQueries({ queryKey: ['enrollments'] });
        void qc.invalidateQueries({ queryKey: ['orders'] });
        void qc.invalidateQueries({ queryKey: ['invoices'] });
        void qc.invalidateQueries({ queryKey: ['live'] });
        void qc.invalidateQueries({ queryKey: ['conversations'] });
        void qc.invalidateQueries({ queryKey: ['course'] });
      }
    },
    [qc],
  );

  // Poll until terminal or the attempt budget runs out. `round` restarts it ("Check again").
  useEffect(() => {
    let cancelled = false;
    let attempts = 0;
    let timer: ReturnType<typeof setTimeout> | undefined;
    const tick = async () => {
      attempts += 1;
      try {
        if (paymentId) {
          // GET /payments/{id} also syncs the status from the gateway.
          const p = await Api.payment(paymentId);
          if (cancelled) return;
          setPayment(p);
          if (p.status === 'captured') return finish('success');
          if (isTerminal(p.status)) return finish('failed');
        } else if (orderNumber) {
          const o = await Api.order(orderNumber);
          if (cancelled) return;
          setOrder(o);
          if (o.status === 'paid') return finish('success');
          if (o.status === 'failed' || o.status === 'cancelled') return finish('failed');
        } else {
          return finish('failed');
        }
      } catch {
        // transient: keep polling
      }
      if (cancelled) return;
      if (attempts >= MAX_ATTEMPTS) return finish('pending');
      timer = setTimeout(tick, POLL_MS);
    };
    void tick();
    return () => {
      cancelled = true;
      if (timer) clearTimeout(timer);
    };
  }, [paymentId, orderNumber, finish, round]);

  // Load the order for the summary / retry (cohort id).
  useEffect(() => {
    const num = orderNumber ?? payment?.order_number;
    if (num && !order) Api.order(num).then(setOrder).catch(() => {});
  }, [orderNumber, payment?.order_number, order]);

  const checkAgain = () => {
    setPhase('checking');
    setRound((r) => r + 1);
  };

  const goToCourse = async () => {
    const cohortId = order?.cohort?.id ?? (params.cohortId ? Number(params.cohortId) : undefined);
    try {
      const list = await Api.enrollments();
      const match = list.find((e) => e.cohort.id === cohortId) ?? list[0];
      if (match) return router.replace({ pathname: '/enrollment/[id]', params: { id: String(match.id) } });
    } catch {
      // fall through to home
    }
    router.replace('/');
  };

  const retry = () => {
    const cohortId = params.cohortId || (order?.cohort?.id ? String(order.cohort.id) : undefined);
    if (cohortId) router.replace({ pathname: '/checkout', params: { cohortId, slug: params.slug || order?.course?.slug || '' } });
    else router.replace('/courses');
  };

  const view: Record<Phase, { icon: IconName; color: string; tint: string; title: string; body: string }> = {
    checking: { icon: 'hourglass-outline', color: colors.brand, tint: colors.brandSoft, title: t('payment.checking'), body: t('payment.checkingBody') },
    success: { icon: 'checkmark-circle', color: colors.success, tint: colors.successTint, title: t('payment.successTitle'), body: t('payment.successBody') },
    failed: { icon: 'close-circle', color: colors.danger, tint: colors.dangerTint, title: t('payment.failedTitle'), body: t('payment.failedBody') },
    pending: { icon: 'time-outline', color: colors.warning, tint: colors.warningTint, title: t('payment.pendingTitle'), body: t('payment.pendingBody') },
  };
  const v = view[phase];
  const total = payment?.amount ?? order?.total;

  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: colors.bg }}>
      <View style={{ flex: 1, padding: space.lg, justifyContent: 'center', gap: space.lg }}>
        <View style={{ alignItems: 'center', gap: space.md }}>
          <View style={{ width: 84, height: 84, borderRadius: 42, backgroundColor: v.tint, alignItems: 'center', justifyContent: 'center' }}>
            {phase === 'checking' ? <ActivityIndicator size="large" color={v.color} /> : <Icon name={v.icon} size={48} color={v.color} />}
          </View>
          <Text variant="h2" weight="bold" color={colors.ink} align="center" accessibilityRole="header" style={{ letterSpacing: -0.6 }}>
            {v.title}
          </Text>
          <Text muted align="center" style={{ maxWidth: 360 }}>
            {v.body}
          </Text>
          {phase === 'failed' && payment?.failure_reason ? (
            <Text variant="small" color={colors.danger} align="center">
              {t('payment.reason', { reason: payment.failure_reason })}
            </Text>
          ) : null}
        </View>

        {(order || payment) && phase !== 'checking' ? (
          <Card style={{ gap: space.sm }}>
            {order?.course?.title ? (
              <Text weight="semibold" color={colors.ink}>
                {order.course.title}
              </Text>
            ) : null}
            <Divider />
            <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
              <Text variant="small" muted>
                {order?.number ?? payment?.order_number}
              </Text>
              {total ? (
                <Text variant="small" weight="semibold">
                  {money2(total)}
                </Text>
              ) : null}
            </View>
            {payment?.card_last4 ? (
              <Text variant="caption" muted>
                {(payment.card_brand ?? payment.method ?? '').toUpperCase()} •••• {payment.card_last4}
              </Text>
            ) : null}
          </Card>
        ) : null}

        <View style={{ gap: space.sm }}>
          {phase === 'success' ? (
            <>
              <Button title={t('payment.goToCourse')} size="lg" full icon="arrow-forward" iconDirectional iconPosition="end" onPress={goToCourse} />
              <Button title={t('payment.backHome')} variant="ghost" full onPress={() => router.replace('/')} />
            </>
          ) : phase === 'failed' ? (
            <>
              <Button title={t('payment.tryAgain')} size="lg" full onPress={retry} />
              <Button title={t('payment.backHome')} variant="ghost" full onPress={() => router.replace('/')} />
            </>
          ) : phase === 'pending' ? (
            <>
              <Button title={t('payment.checkAgain')} size="lg" full onPress={checkAgain} />
              <Button title={t('payment.backHome')} variant="ghost" full onPress={() => router.replace('/')} />
            </>
          ) : null}
        </View>
      </View>
    </SafeAreaView>
  );
}
