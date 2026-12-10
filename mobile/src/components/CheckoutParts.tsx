import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Cohort, Order, PaymentMethod } from '@/api/types';
import { longDate, money2 } from '@/lib/format';
import { paymentBrands, useTheme } from '@/theme';
import { Card, SoftCard, Text } from '@/ui';

import { TrackLabel } from './CourseParts';
import { TwoToneHeading } from './Riwaq';

export type MethodOption = { value: PaymentMethod; badge: string; brand: string };

export const METHODS: MethodOption[] = [
  { value: 'mada', badge: 'mada', brand: paymentBrands.mada },
  { value: 'visa', badge: 'VISA', brand: paymentBrands.visa },
  { value: 'mastercard', badge: 'MC', brand: paymentBrands.mastercard },
  { value: 'applepay', badge: 'Pay', brand: paymentBrands.applepay },
];

/** Order summary card: course, cohort, subtotal, VAT and total. Plain props, no data fetching. */
export function OrderSummary({ order, title, trackCode, cohort }: { order: Order; title?: string; trackCode?: string | null; cohort?: Cohort }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View style={{ gap: 12 }}>
      <TwoToneHeading eyebrow={t('checkout.title')} title={t('checkout.summary')} size="h2" />
      <Card style={{ gap: 14, borderTopWidth: 3, borderTopColor: c.gold }}>
        <View style={{ gap: 8 }}>
          <TrackLabel code={trackCode} />
          <Text variant="h3">{title}</Text>
          <Text variant="sm" tone="muted">
            {t('checkout.orderNumber', { number: order.number })}
          </Text>
        </View>
        {cohort ? (
          <SoftCard padding={14} style={{ gap: 2 }}>
            <Text variant="sm" weight="semibold">
              {t('checkout.cohort')}: {cohort.name}
            </Text>
            <Text variant="sm" tone="muted">
              {cohort.schedule_label}
              {cohort.starts_on ? ` · ${longDate(cohort.starts_on)}` : ''}
            </Text>
          </SoftCard>
        ) : null}
        <View style={{ height: 1, backgroundColor: c.line }} />
        {Number(order.discount_amount ?? 0) > 0 ? (
          <>
            <SummaryLine label={t('checkout.courseFee')} value={money2(order.list_price ?? order.subtotal)} />
            <SummaryLine label={t('checkout.scholarship', { percent: order.scholarship_percent ?? 0 })} value={`−${money2(order.discount_amount ?? '0')}`} />
          </>
        ) : null}
        <SummaryLine label={t('checkout.subtotal')} value={money2(order.subtotal)} />
        <SummaryLine label={t('checkout.vat', { rate: Number(order.vat_rate || 15).toString() })} value={money2(order.vat_amount)} />
        <View style={{ height: 1, backgroundColor: c.line }} />
        <SummaryLine label={t('checkout.total')} value={money2(order.total)} strong />
      </Card>
    </View>
  );
}

/** Payment method radio list. */
export function MethodList({ methods, value, onChange }: { methods: MethodOption[]; value: PaymentMethod; onChange: (m: PaymentMethod) => void }) {
  const { t } = useTranslation();
  return (
    <View style={{ gap: 12 }}>
      <Text variant="h2" role="heading">
        {t('checkout.method')}
      </Text>
      <View role="radiogroup" accessibilityLabel={t('checkout.method')} style={{ gap: 10 }}>
        {methods.map((m) => (
          <MethodRow key={m.value} method={m} label={t(`checkout.${m.value}`)} selected={m.value === value} onPress={() => onChange(m.value)} />
        ))}
      </View>
    </View>
  );
}

function MethodRow({ method, label, selected, onPress }: { method: MethodOption; label: string; selected: boolean; onPress: () => void }) {
  const c = useTheme();
  return (
    <Pressable
      role="radio"
      accessibilityLabel={label}
      aria-checked={selected}
      onPress={onPress}
      style={{
        minHeight: 60,
        paddingVertical: 10,
        paddingHorizontal: 14,
        borderRadius: 16,
        backgroundColor: selected ? c.tealT : c.card,
        borderWidth: selected ? 2 : 1.5,
        borderColor: selected ? c.teal : c.line,
        flexDirection: 'row',
        alignItems: 'center',
        gap: 12,
      }}>
      <View style={{ width: 22, height: 22, borderRadius: 11, backgroundColor: c.card, borderWidth: selected ? 7 : 2, borderColor: selected ? c.teal : c.line2 }} />
      <Text weight="medium" style={{ flex: 1 }}>
        {label}
      </Text>
      <View style={{ minWidth: 52, height: 32, paddingHorizontal: 8, borderRadius: 8, backgroundColor: method.brand, alignItems: 'center', justifyContent: 'center' }}>
        <Text weight="bold" color={c.onBrand} style={{ fontSize: 12, lineHeight: 16 }} arabic={false}>
          {method.badge}
        </Text>
      </View>
    </Pressable>
  );
}

function SummaryLine({ label, value, strong }: { label: string; value: string; strong?: boolean }) {
  return (
    <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 12 }}>
      <Text variant={strong ? 'h3' : 'sm'} tone={strong ? 'ink' : 'muted'}>
        {label}
      </Text>
      <Text variant={strong ? 'h2' : 'sm'} weight={strong ? 'semibold' : 'medium'} tone="ink">
        {value}
      </Text>
    </View>
  );
}
