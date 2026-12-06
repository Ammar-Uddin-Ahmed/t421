import { Pressable, View, type StyleProp, type ViewStyle } from 'react-native';
import type { ReactNode } from 'react';

import { useTheme } from '@/theme';

import { Icon, type IconName } from './Icon';
import { Text } from './Text';

/** V3 stat chip: streak (flame) or points (gold) with a number, for headers. Pass `label` for the spoken form ("3-day streak"). */
export function StatChip({ kind, value, label, solid = false }: { kind: 'streak' | 'points'; value: number | string; label: string; solid?: boolean }) {
  const c = useTheme();
  const streak = kind === 'streak';
  const bg = solid ? c.gold : c.card;
  const fg = solid ? c.inkSurface : streak ? c.flameX : c.goldX;
  return (
    <View
      accessible
      accessibilityRole="text"
      accessibilityLabel={label}
      style={{ flexDirection: 'row', alignItems: 'center', gap: 6, minHeight: 40, paddingHorizontal: 12, borderRadius: 999, backgroundColor: bg }}>
      <Icon name={streak ? 'flame' : 'star'} size={18} color={fg} />
      <Text weight="bold" color={fg} style={{ fontVariant: ['tabular-nums'] }}>
        {String(value)}
      </Text>
    </View>
  );
}

/**
 * V3 raised feature tile: a rounded square with an icon and a label under it, and a 6px bottom edge for the raised look.
 * 4 per row on a phone. The whole tile (icon + label) is the 44px+ touch target.
 */
export function FeatureTile({ icon, label, tone = 'teal', onPress, badge }: { icon: IconName; label: string; tone?: 'teal' | 'gold' | 'em' | 'ind' | 'flame'; onPress: () => void; badge?: number }) {
  const c = useTheme();
  const map = {
    teal: { bg: c.teal, edge: c.tealD, fg: c.onBrand },
    gold: { bg: c.gold, edge: c.goldD, fg: c.inkSurface },
    em: { bg: c.em, edge: c.emD, fg: c.onBrand },
    ind: { bg: c.ind, edge: c.indX, fg: c.onBrand },
    flame: { bg: c.flame, edge: c.flameX, fg: c.onBrand },
  }[tone];
  return (
    <Pressable onPress={onPress} accessibilityRole="button" accessibilityLabel={badge ? `${label}, ${badge}` : label} style={{ flex: 1, alignItems: 'center', gap: 8, minHeight: 88 }}>
      <View style={{ width: 62, height: 62, borderRadius: 20, backgroundColor: map.bg, alignItems: 'center', justifyContent: 'center', borderBottomWidth: 6, borderBottomColor: map.edge }}>
        <Icon name={icon} size={28} color={map.fg} />
        {badge ? (
          <View style={{ position: 'absolute', top: -4, end: -4, minWidth: 18, height: 18, borderRadius: 9, paddingHorizontal: 4, backgroundColor: c.bad, alignItems: 'center', justifyContent: 'center' }}>
            <Text weight="semibold" tone="onFill" style={{ fontSize: 11, lineHeight: 14 }}>
              {badge > 99 ? '99+' : badge}
            </Text>
          </View>
        ) : null}
      </View>
      <Text variant="sm" weight="medium" align="center" numberOfLines={2}>
        {label}
      </Text>
    </Pressable>
  );
}

/** A row of feature tiles; pad short rows with empty cells so columns line up. */
export function FeatureGrid({ children, style }: { children: ReactNode[]; style?: StyleProp<ViewStyle> }) {
  const rows: ReactNode[][] = [];
  for (let i = 0; i < children.length; i += 4) rows.push(children.slice(i, i + 4));
  return (
    <View style={[{ gap: 14 }, style]}>
      {rows.map((row, i) => (
        <View key={i} style={{ flexDirection: 'row', gap: 8 }}>
          {row}
        </View>
      ))}
    </View>
  );
}
