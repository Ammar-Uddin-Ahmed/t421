import { useMutation } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { Platform, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useCourse } from '@/api/hooks';
import type { PaymentMethod } from '@/api/types';
import { FormError } from '@/components/AuthShell';
import { MethodList, METHODS, OrderSummary } from '@/components/CheckoutParts';
import { EmptyState, LoadingState } from '@/components/States';
import { money2 } from '@/lib/format';
import { runHostedCheckout } from '@/lib/payments';
import { space, useRiwaq, useTheme } from '@/theme';
import { Button, Icon, Text } from '@/ui';

export default function Checkout() {
  const c0 = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  // childId: a parent paying for their child (the seat goes to the child).
  const { cohortId, slug, childId } = useLocalSearchParams<{ cohortId: string; slug?: string; childId?: string }>();
  const forChild = childId ? Number(childId) : undefined;
  const course = useCourse(slug);
  // Apple Pay only on iOS (it needs Safari / the system browser with a Merchant ID).
  const methods = METHODS.filter((m) => m.value !== 'applepay' || Platform.OS === 'ios');
  const [method, setMethod] = useState<PaymentMethod>(Platform.OS === 'ios' ? 'applepay' : 'mada');
  const [paying, setPaying] = useState(false);
  const [notice, setNotice] = useState<string | null>(null);
  const [payError, setPayError] = useState<string | null>(null);

  // POST /orders is idempotent for a pending order on the same cohort, so it's safe on every mount.
  const order = useMutation({ mutationFn: (id: number) => Api.createOrder(id, forChild) });
  useEffect(() => {
    if (cohortId) order.mutate(Number(cohortId));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [cohortId]);

  const o = order.data;
  const c = o?.course ?? course.data;
  const cohort = o?.cohort ?? course.data?.cohorts?.find((x) => String(x.id) === cohortId);
  const trackCode = course.data?.track?.code ?? c?.track?.code;

  const pay = async () => {
    if (!o) return;
    setPaying(true);
    setNotice(null);
    setPayError(null);
    try {
      const outcome = await runHostedCheckout(o.number, method);
      if (outcome.kind === 'dismissed') {
        // The user may still have paid (e.g. closed the tab after the bank page): check with the server.
        const latest = await Api.payment(outcome.payment.id).catch(() => outcome.payment);
        if (latest.status === 'initiated' || latest.status === 'cancelled') {
          setNotice(t('checkout.cancelled'));
          return;
        }
      }
      router.replace({
        pathname: '/payment-result',
        params: { paymentId: String(outcome.payment.id), order: o.number, cohortId: String(cohortId), slug: slug ?? '', childId: childId ?? '' },
      });
    } catch (e) {
      setPayError(e instanceof ApiError ? (e.isNetwork ? t('common.networkError') : e.message) : t('common.errorBody'));
    } finally {
      setPaying(false);
    }
  };

  if (order.isPending || (!o && !order.isError)) return <LoadingState label={t('checkout.creatingOrder')} style={{ flex: 1 }} />;

  if (order.isError || !o) {
    const err = order.error;
    const msg = err instanceof ApiError ? err.field('cohort_id') ?? (err.isNetwork ? t('common.networkError') : err.message) : t('common.errorBody');
    return (
      <View style={{ flex: 1, justifyContent: 'center', padding: space.md }}>
        <EmptyState icon="info" bad title={t('common.errorTitle')} body={msg} action={t('common.retry')} onAction={() => order.mutate(Number(cohortId))} />
      </View>
    );
  }

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1, backgroundColor: c0.paper }}>
      <ScrollView contentContainerStyle={{ padding: 20, gap: 24, paddingBottom: space.xxl }}>
        <OrderSummary order={o} title={c?.title} trackCode={trackCode} cohort={cohort} />
        {o.child ? (
          <View testID="order-for-child" style={{ flexDirection: 'row', gap: 8, alignItems: 'center', backgroundColor: c0.tealT, borderRadius: 16, padding: 14 }}>
            <Icon name="user" size={20} color={c0.teal} />
            <Text variant="sm" weight="semibold" style={{ flex: 1 }}>
              {t('checkout.forChild', { name: o.child.nickname })}
            </Text>
          </View>
        ) : null}
        <MethodList methods={methods} value={method} onChange={setMethod} />

        <View style={{ flexDirection: 'row', gap: 10, alignItems: 'flex-start' }}>
          <Icon name="shield-check" size={20} color={c0.ink2} />
          <Text variant="sm" tone="muted" style={{ flex: 1 }}>
            {t('checkout.secure')}
          </Text>
        </View>
        {notice ? (
          <View style={{ flexDirection: 'row', gap: 10, alignItems: 'flex-start', backgroundColor: c0.goldT, borderRadius: 16, padding: 14 }}>
            <Icon name="info" size={20} color={c0.goldX} />
            <Text variant="sm" color={c0.goldX} style={{ flex: 1 }}>
              {notice}
            </Text>
          </View>
        ) : null}
        <FormError message={payError} />
      </ScrollView>

      <View style={{ paddingHorizontal: 20, paddingVertical: 12, backgroundColor: c0.card, borderTopWidth: 1, borderTopColor: c0.line, boxShadow: r.lift }}>
        <Button
          label={paying ? t('checkout.opening') : t('checkout.pay', { amount: money2(o.total) })}
          icon="lock"
          size="lg"
          full
          variant="gold"
          loading={paying}
          onPress={pay}
        />
      </View>
    </SafeAreaView>
  );
}
