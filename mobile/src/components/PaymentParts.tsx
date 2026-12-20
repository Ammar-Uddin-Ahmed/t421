import { ActivityIndicator, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import type { Order, Payment } from '@/api/types';
import { money2 } from '@/lib/format';
import { space, useRiwaq, useTheme } from '@/theme';
import { Button, Card, Icon, Text, type IconName } from '@/ui';

import { OrnamentEyebrow } from './Riwaq';

export type PaymentPhase = 'checking' | 'success' | 'failed' | 'pending';

/** Payment result view. Plain props: the screen polls and passes the state in. */
export function PaymentResultView({
  phase,
  order,
  payment,
  onGoToCourse,
  goToLabel,
  onRetry,
  onCheckAgain,
  onHome,
}: {
  phase: PaymentPhase;
  order: Order | null;
  payment: Payment | null;
  onGoToCourse: () => void;
  /** Replaces "Go to course" (a parent's order for their child goes back to the child). */
  goToLabel?: string;
  onRetry: () => void;
  onCheckAgain: () => void;
  onHome: () => void;
}) {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();

  const view: Record<PaymentPhase, { icon: IconName; color: string; tint: string; title: string; body: string }> = {
    checking: { icon: 'refresh', color: c.tealX, tint: c.tealT, title: t('payment.checking'), body: t('payment.checkingBody') },
    success: { icon: 'check', color: c.ok, tint: c.okT, title: t('payment.successTitle'), body: t('payment.successBody') },
    failed: { icon: 'x', color: c.bad, tint: c.badT, title: t('payment.failedTitle'), body: t('payment.failedBody') },
    pending: { icon: 'info', color: c.goldX, tint: c.goldT, title: t('payment.pendingTitle'), body: t('payment.pendingBody') },
  };
  const v = view[phase];
  const total = payment?.amount ?? order?.total;

  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: c.paper }}>
      <View style={{ flex: 1, padding: 20, justifyContent: 'center', gap: 24 }}>
        <View style={{ alignItems: 'center', gap: 16 }}>
          {/* Design v5: the status sits in an arch (mihrab) frame in Lisan Quran and a gold-framed square medallion in Lisan Pro. */}
          <View
            style={{
              width: 112,
              height: r.calm ? 132 : 112,
              borderTopLeftRadius: r.calm ? 56 : r.radius.hero,
              borderTopRightRadius: r.calm ? 56 : r.radius.hero,
              borderBottomLeftRadius: r.radius.hero,
              borderBottomRightRadius: r.radius.hero,
              backgroundColor: v.tint,
              borderWidth: 1,
              borderColor: r.frame,
              alignItems: 'center',
              justifyContent: 'center',
              paddingTop: r.calm ? 16 : 0,
              boxShadow: r.lift,
            }}>
            {phase === 'checking' ? <ActivityIndicator size="large" color={v.color} /> : <Icon name={v.icon} size={44} color={v.color} />}
          </View>
          <OrnamentEyebrow label={t('checkout.title')} center />
          <Text variant="h1" align="center" role="heading">
            {v.title}
          </Text>
          <Text tone="muted" align="center" style={{ maxWidth: 360 }}>
            {v.body}
          </Text>
          {phase === 'failed' && payment?.failure_reason ? (
            <Text variant="sm" tone="bad" align="center">
              {t('payment.reason', { reason: payment.failure_reason })}
            </Text>
          ) : null}
        </View>

        {(order || payment) && phase !== 'checking' ? (
          <Card style={{ gap: 12 }}>
            {order?.course?.title ? <Text variant="h3">{order.course.title}</Text> : null}
            <View style={{ height: 1, backgroundColor: c.line }} />
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 12 }}>
              <Text variant="sm" tone="muted">
                {order?.number ?? payment?.order_number}
              </Text>
              {total ? (
                <Text variant="sm" weight="semibold">
                  {money2(total)}
                </Text>
              ) : null}
            </View>
            {payment?.card_last4 ? (
              <Text variant="sm" tone="muted">
                {(payment.card_brand ?? payment.method ?? '').toUpperCase()} ���� {payment.card_last4}
              </Text>
            ) : null}
          </Card>
        ) : null}

        <View style={{ gap: space.sm }}>
          {phase === 'success' ? (
            <>
              <Button label={goToLabel ?? t('payment.goToCourse')} variant="gold" size="lg" full iconEnd="chevron" onPress={onGoToCourse} testID="payment-go-to-course" />
              <Button label={t('payment.backHome')} variant="link" full onPress={onHome} />
            </>
          ) : phase === 'failed' ? (
            <>
              <Button label={t('payment.tryAgain')} variant="gold" size="lg" full onPress={onRetry} />
              <Button label={t('payment.backHome')} variant="link" full onPress={onHome} />
            </>
          ) : phase === 'pending' ? (
            <>
              <Button label={t('payment.checkAgain')} variant="gold" size="lg" full onPress={onCheckAgain} />
              <Button label={t('payment.backHome')} variant="link" full onPress={onHome} />
            </>
          ) : null}
        </View>
      </View>
    </SafeAreaView>
  );
}
