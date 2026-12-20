/**
 * Expert session parts (design v2, mobile-07 expert half; F-110). The expert card and the empty state are used by the
 * experts screens; the filter chips are kept for when experts carry accent and gender data (not collected yet).
 */
import type { ReactNode } from 'react';
import { ScrollView, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useTheme } from '@/theme';
import { Avatar, Button, Card, Chip, Icon, IconTile, Text } from '@/ui';

export type GenderPref = 'any' | 'women' | 'men';
export type FormatPref = 'any' | 'one_to_one' | 'group';
export type LengthPref = 'any' | 'under_30' | '30_60';
export type ExpertFilterState = { accent: string | null; gender: GenderPref; format: FormatPref; length: LengthPref };
export const NO_FILTERS: ExpertFilterState = { accent: null, gender: 'any', format: 'any', length: 'any' };

function FilterRow({ label, children }: { label: string; children: ReactNode }) {
  return (
    <View role="radiogroup" accessibilityLabel={label} style={{ gap: 6 }}>
      <Text variant="cap" tone="muted">
        {label}
      </Text>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingHorizontal: 20 }} style={{ marginHorizontal: -20 }}>
        {children}
      </ScrollView>
    </View>
  );
}

/** Filter chips: accent (options come from data), teacher gender, 1-to-1 or small group, length. Filter UI only. */
export function ExpertFilters({ value, onChange, accents = [] }: { value: ExpertFilterState; onChange: (v: ExpertFilterState) => void; accents?: string[] }) {
  const { t } = useTranslation();
  const set = <K extends keyof ExpertFilterState>(k: K, v: ExpertFilterState[K]) => onChange({ ...value, [k]: v });
  return (
    <View style={{ gap: 12 }}>
      <FilterRow label={t('experts.accent')}>
        <Chip label={t('experts.anyAccent')} selected={value.accent === null} onPress={() => set('accent', null)} />
        {accents.map((a) => (
          <Chip key={a} label={a} selected={value.accent === a} onPress={() => set('accent', a)} />
        ))}
      </FilterRow>
      <FilterRow label={t('experts.teacher')}>
        <Chip label={t('experts.anyGender')} selected={value.gender === 'any'} onPress={() => set('gender', 'any')} />
        <Chip label={t('experts.womenOnly')} selected={value.gender === 'women'} onPress={() => set('gender', 'women')} />
        <Chip label={t('experts.menOnly')} selected={value.gender === 'men'} onPress={() => set('gender', 'men')} />
      </FilterRow>
      <FilterRow label={t('experts.format')}>
        <Chip label={t('experts.anyFormat')} selected={value.format === 'any'} onPress={() => set('format', 'any')} />
        <Chip label={t('experts.oneToOne')} selected={value.format === 'one_to_one'} onPress={() => set('format', 'one_to_one')} />
        <Chip label={t('experts.smallGroup')} selected={value.format === 'group'} onPress={() => set('format', 'group')} />
      </FilterRow>
      <FilterRow label={t('experts.length')}>
        <Chip label={t('experts.anyLength')} selected={value.length === 'any'} onPress={() => set('length', 'any')} />
        <Chip label={t('experts.under30')} selected={value.length === 'under_30'} onPress={() => set('length', 'under_30')} />
        <Chip label={t('experts.from30to60')} selected={value.length === '30_60'} onPress={() => set('length', '30_60')} />
      </FilterRow>
    </View>
  );
}

export type ExpertCardProps = {
  initials: string;
  name: string;
  /** Shows the Verified mark. Pass it only when the expert's credentials were checked. */
  verified?: boolean;
  /** One line, for example "Native Gulf speaker, Riyadh". Comes from data. */
  bio: string;
  rating?: number;
  ratingCount?: number;
  gender?: 'women' | 'men';
  /** Languages or format, already worded: "English, Arabic". */
  languages?: string;
  slots?: string[];
  selectedSlot?: string;
  onSlot?: (slot: string) => void;
  /** Already formatted by the caller, for example "SAR 52". Never hardcode a price. */
  priceLabel?: string;
  /** Unit after the price, for example "30 min". */
  priceUnit?: string;
  /** Book is Later (payments): pass this only when booking exists. Without it no Book button is rendered. */
  onBook?: () => void;
  onSeeTimes?: () => void;
};

/** Expert card: avatar, name, Verified chip, bio, rating, language, time slots, price and Book. */
export function ExpertCard(p: ExpertCardProps) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <Card padding={16} style={{ gap: 10 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
        <Avatar initials={p.initials} size="l" label={p.name} />
        <View style={{ flex: 1 }}>
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
            <Text weight="semibold" style={{ fontSize: 17, lineHeight: 22 }}>
              {p.name}
            </Text>
            {p.verified ? (
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 3 }}>
                <Icon name="check" size={14} color={c.ok} />
                <Text weight="semibold" color={c.ok} style={{ fontSize: 12.5, lineHeight: 16 }}>
                  {t('experts.verified')}
                </Text>
              </View>
            ) : null}
          </View>
          {p.bio ? (
            <Text variant="sm" tone="muted">
              {p.bio}
            </Text>
          ) : null}
        </View>
      </View>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', columnGap: 12, rowGap: 4 }}>
        {p.rating != null && p.ratingCount != null ? (
          <Text variant="sm" tone="muted" accessibilityLabel={t('experts.rating', { rating: p.rating, count: p.ratingCount })}>
            <Text variant="sm" weight="semibold">
              {p.rating}
            </Text>
            {` (${p.ratingCount})`}
          </Text>
        ) : null}
        {p.gender ? (
          <Text variant="sm" tone="muted">
            {p.gender === 'women' ? t('experts.womenTeacher') : t('experts.menTeacher')}
          </Text>
        ) : null}
        {p.languages ? (
          <Text variant="sm" tone="muted">
            {p.languages}
          </Text>
        ) : null}
      </View>
      {p.slots?.length ? (
        <View role="radiogroup" accessibilityLabel={t('experts.availableTimes')}>
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 6, paddingHorizontal: 16 }} style={{ marginHorizontal: -16 }}>
            {p.slots.map((s) => (
              <Chip key={s} label={s} selected={p.selectedSlot === s} onPress={() => p.onSlot?.(s)} />
            ))}
          </ScrollView>
        </View>
      ) : null}
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
        {p.priceLabel ? (
          <Text weight="semibold" style={{ fontSize: 18, lineHeight: 24, flex: 1 }}>
            {p.priceLabel}
            {p.priceUnit ? (
              <Text variant="sm" tone="muted" weight="regular">
                {` / ${p.priceUnit}`}
              </Text>
            ) : null}
          </Text>
        ) : (
          <View style={{ flex: 1 }} />
        )}
        {p.onBook ? <Button label={t('experts.book')} size="sm" press onPress={p.onBook} /> : p.onSeeTimes ? <Button label={t('experts.seeTimes')} size="sm" variant="quiet" onPress={p.onSeeTimes} /> : null}
      </View>
    </Card>
  );
}

/** No expert has free times in this app right now. */
export function ExpertsEmpty() {
  const { t } = useTranslation();
  return (
    <View style={{ alignItems: 'center', gap: 10, paddingVertical: 28, paddingHorizontal: 8 }}>
      <IconTile icon="group" tone="ind" size={56} />
      <Text weight="semibold" align="center">
        {t('experts.emptyTitle')}
      </Text>
      <Text variant="sm" tone="muted" align="center">
        {t('experts.emptyBody')}
      </Text>
    </View>
  );
}
