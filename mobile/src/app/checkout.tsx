import { useMutation } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { Platform, Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useCourse } from '@/api/hooks';
import type { PaymentMethod } from '@/api/types';
import { FormError } from '@/components/AuthShell';
import { Button } from '@/components/Button';
import { Icon, type IconName } from '@/components/Icon';
import { Card, Divider, TrackBadge } from '@/components/primitives';
import { EmptyState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { longDate, money2 } from '@/lib/format';
import { runHostedCheckout } from '@/lib/payments';
import { colors, radius, shadow, space, trackPalette } from '@/theme';

type MethodOption = { value: PaymentMethod; icon: IconName; badge: string; badgeColor: string };

const METHODS: MethodOption[] = [
  { value: 'mada', icon: 'card-outline', badge: 'mada', badgeColor: '#1D9A5B' },
  { value: 'visa', icon: 'card-outline', badge: 'VISA', badgeColor: '#1A1F71' },
  { value: 'mastercard', icon: 'card-outline', badge: 'MC', badgeColor: '#EB001B' },
  { value: 'applepay', icon: 'logo-apple', badge: 'Pay', badgeColor: '#000000' },
];

export default function Checkout() {
  const { t } = useTranslation();
  const { cohortId, slug } = useLocalSearchParams<{ cohortId: string; slug?: string }>();
  const course = useCourse(slug);
  // Apple Pay only on iOS (it needs Safari / the system browser with a Merchant ID).
  const methods = METHODS.filter((m) => m.value !== 'applepay' || Platform.OS === 'ios');
  const [method, setMethod] = useState<PaymentMethod>(Platform.OS === 'ios' ? 'applepay' : 'mada');
  const [paying, setPaying] = useState(false);
  const [notice, setNotice] = useState<string | null>(null);
  const [payError, setPayError] = useState<string | null>(null);

  // POST /orders is idempotent for a pending order on the same cohort, so it's safe on every mount.
  const order = useMutation({ mutationFn: (id: number) => Api.createOrder(id) });
  useEffect(() => {
    if (cohortId) order.mutate(Number(cohortId));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [cohortId]);

  const o = order.data;
  const c = o?.course ?? course.data;
  const cohort = o?.cohort ?? course.data?.cohorts?.find((x) => String(x.id) === cohortId);
  const p = trackPalette(course.data?.track?.code ?? c?.track?.code);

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
        params: { paymentId: String(outcome.payment.id), order: o.number, cohortId: String(cohortId), slug: slug ?? '' },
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
        <EmptyState
          icon="alert-circle-outline"
          tint={colors.dangerTint}
          iconColor={colors.danger}
          title={t('common.errorTitle')}
          body={msg}
          action={t('common.retry')}
          onAction={() => order.mutate(Number(cohortId))}
        />
      </View>
    );
  }

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1, backgroundColor: colors.sand50 }}>
      <ScrollView contentContainerStyle={{ padding: space.md, gap: space.lg, paddingBottom: space.xxl }}>
        {/* Order summary */}
        <View>
          <Text variant="title" weight="bold" color={colors.brand900} style={{ marginBottom: space.sm }}>
            {t('checkout.summary')}
          </Text>
          <Card style={{ gap: space.md }}>
            <View style={{ gap: 6 }}>
              <TrackBadge code={course.data?.track?.code ?? c?.track?.code} />
              <Text variant="bodyLg" weight="semibold" color={colors.brand900}>
                {c?.title}
              </Text>
              <Text variant="caption" muted>
                {t('checkout.orderNumber', { number: o.number })}
              </Text>
            </View>
            {cohort ? (
              <View style={{ backgroundColor: p.tint, borderRadius: radius.sm, padding: space.sm, gap: 2 }}>
                <Text variant="small" weight="semibold" color={p.main}>
                  {t('checkout.cohort')}: {cohort.name}
                </Text>
                <Text variant="small" color={colors.text}>
                  {cohort.schedule_label}
                  {cohort.starts_on ? ` · ${longDate(cohort.starts_on)}` : ''}
                </Text>
              </View>
            ) : null}
            <Divider />
            <SummaryLine label={t('checkout.subtotal')} value={money2(o.subtotal)} />
            <SummaryLine label={t('checkout.vat', { rate: Number(o.vat_rate || 15).toString() })} value={money2(o.vat_amount)} />
            <Divider />
            <SummaryLine label={t('checkout.total')} value={money2(o.total)} strong color={p.main} />
          </Card>
        </View>

        {/* Method picker */}
        <View>
          <Text variant="title" weight="bold" color={colors.brand900} style={{ marginBottom: space.sm }}>
            {t('checkout.method')}
          </Text>
          <View style={{ gap: space.sm }}>
            {methods.map((m) => {
              const selected = m.value === method;
              return (
                <Pressable
                  key={m.value}
                  accessibilityRole="radio"
                  accessibilityState={{ checked: selected }}
                  onPress={() => setMethod(m.value)}
                  style={({ pressed }) => ({
                    flexDirection: 'row',
                    alignItems: 'center',
                    gap: space.sm,
                    padding: space.md,
                    borderRadius: radius.md,
                    borderWidth: selected ? 2 : 1,
                    borderColor: selected ? colors.brand700 : colors.sand200,
                    backgroundColor: colors.white,
                    opacity: pressed ? 0.9 : 1,
                  })}>
                  <View style={{ width: 52, height: 34, borderRadius: 6, backgroundColor: m.badgeColor, alignItems: 'center', justifyContent: 'center', flexDirection: 'row', gap: 2 }}>
                    {m.value === 'applepay' ? <Icon name="logo-apple" size={14} color={colors.white} /> : null}
                    <Text variant="caption" weight="bold" color={colors.white} style={{ letterSpacing: 0.3 }}>
                      {m.badge}
                    </Text>
                  </View>
                  <Text weight="medium" style={{ flex: 1 }}>
                    {t(`checkout.${m.value}`)}
                  </Text>
                  <Icon name={selected ? 'radio-button-on' : 'radio-button-off'} size={22} color={selected ? colors.brand700 : colors.textSubtle} />
                </Pressable>
              );
            })}
          </View>
        </View>

        <View style={{ flexDirection: 'row', gap: space.xs, alignItems: 'flex-start' }}>
          <Icon name="lock-closed-outline" size={16} color={colors.textMuted} />
          <Text variant="small" muted style={{ flex: 1 }}>
            {t('checkout.secure')}
          </Text>
        </View>
        {notice ? (
          <Card style={{ backgroundColor: colors.warningTint, borderColor: colors.warningTint }}>
            <Text variant="small">{notice}</Text>
          </Card>
        ) : null}
        <FormError message={payError} />
      </ScrollView>

      <View style={{ padding: space.md, backgroundColor: colors.white, borderTopWidth: 1, borderTopColor: colors.sand200, ...shadow.raised }}>
        <Button
          title={paying ? t('checkout.opening') : t('checkout.pay', { amount: money2(o.total) })}
          icon={method === 'applepay' ? 'logo-apple' : 'lock-closed-outline'}
          size="lg"
          full
          loading={paying}
          onPress={pay}
        />
      </View>
    </SafeAreaView>
  );
}

function SummaryLine({ label, value, strong, color }: { label: string; value: string; strong?: boolean; color?: string }) {
  return (
    <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
      <Text variant={strong ? 'body' : 'small'} weight={strong ? 'bold' : 'regular'} muted={!strong}>
        {label}
      </Text>
      <Text variant={strong ? 'title' : 'small'} weight={strong ? 'bold' : 'medium'} color={color}>
        {value}
      </Text>
    </View>
  );
}
