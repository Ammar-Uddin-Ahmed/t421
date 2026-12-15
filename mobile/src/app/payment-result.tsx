import { useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import type { Order, Payment } from '@/api/types';
import { PaymentResultView, type PaymentPhase } from '@/components/PaymentParts';
import { isTerminal, paymentFlow } from '@/lib/payments';

type Phase = PaymentPhase;

const POLL_MS = 2000;
const MAX_ATTEMPTS = 30; // ~1 minute

export default function PaymentResult() {
  const { t } = useTranslation();
  const qc = useQueryClient();
  const params = useLocalSearchParams<{ paymentId?: string; order?: string; status?: string; cohortId?: string; slug?: string; childId?: string }>();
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
        void qc.invalidateQueries({ queryKey: ['child-courses'] });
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

  // A parent's order for their child: back to the child's page (the child opens the course in kids mode).
  const childId = order?.child?.id ?? (params.childId ? Number(params.childId) : undefined);

  const goToCourse = async () => {
    if (childId) return router.replace({ pathname: '/parent/[id]', params: { id: String(childId) } });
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
    if (cohortId) router.replace({ pathname: '/checkout', params: { cohortId, slug: params.slug || order?.course?.slug || '', childId: childId ? String(childId) : '' } });
    else router.replace('/courses');
  };

  return (
    <PaymentResultView
      phase={phase}
      order={order}
      payment={payment}
      onGoToCourse={goToCourse}
      goToLabel={childId ? t('payment.backToChild', { name: order?.child?.nickname ?? '' }) : undefined}
      onRetry={retry}
      onCheckAgain={checkAgain}
      onHome={() => router.replace('/')}
    />
  );
}
