import { Pressable, View, type StyleProp, type ViewStyle } from 'react-native';
import type { ReactNode } from 'react';

import { useTheme } from '@/theme';

import { Icon, type IconName } from './Icon';
import { GradientFill } from './Surfaces';
import { StarPattern } from '@/components/StarPattern';
import { glassStyle, useReduceTransparency } from './glass';
import { Text } from './Text';

/** v2 stat chip (`.chip.flame` / `.chip.gold`): streak or points with a number, for the top bar. Pass `label` for the spoken form ("3-day streak"). */
export function StatChip({ kind, value, label, solid = false }: { kind: 'streak' | 'points'; value: number | string; label: string; solid?: boolean }) {
  const c = useTheme();
  const streak = kind === 'streak';
  const bg = solid ? c.gold : streak ? c.flameT : c.goldT;
  const fg = solid ? c.inkSurface : streak ? c.flameX : c.goldX;
  return (
    <View
      accessible
      accessibilityRole="text"
      accessibilityLabel={label}
      style={{ flexDirection: 'row', alignItems: 'center', gap: 6, minHeight: 34, paddingHorizontal: 12, borderRadius: 999, backgroundColor: bg }}>
      <Icon name={streak ? 'flame' : 'star'} size={16} color={fg} />
      <Text weight="semibold" color={fg} style={{ fontVariant: ['tabular-nums'] }}>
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
      <View style={{ width: 62, height: 62, borderRadius: 20, backgroundColor: map.bg, alignItems: 'center', justifyContent: 'center', borderBottomWidth: 6, borderBottomColor: map.edge, boxShadow: `inset 0px 2px 0px rgba(255, 255, 255, 0.3), 0px 12px 16px -8px rgba(${c.shadowRgb}, 0.4)` }}>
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

/**
 * V4 learn card: a raised card with a raised icon tile, a title and a one-line subtitle. Two per row (use a wrapping row with gap 12).
 */
export function LearnCard({ icon, title, sub, tone = 'teal', onPress }: { icon: IconName; title: string; sub: string; tone?: 'teal' | 'gold' | 'em' | 'ind' | 'flame'; onPress: () => void }) {
  const c = useTheme();
  const reduce = useReduceTransparency();
  const map = {
    teal: { bg: c.tealT, fg: c.tealX },
    gold: { bg: c.goldT, fg: c.goldX },
    em: { bg: c.emT, fg: c.emX },
    ind: { bg: c.indT, fg: c.indX },
    flame: { bg: c.flameT, fg: c.flameX },
  }[tone];
  return (
    <Pressable
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={`${title}, ${sub}`}
      style={({ pressed }) => ({
        width: '48%',
        flexGrow: 1,
        minHeight: 112,
        padding: 14,
        gap: 12,
        ...glassStyle(c, reduce),
        borderRadius: 20,
        opacity: pressed ? 0.9 : 1,
      })}>
      <View
        style={{
          width: 40,
          height: 40,
          borderRadius: 13,
          backgroundColor: map.bg,
          alignItems: 'center',
          justifyContent: 'center',
          boxShadow: `inset 0px 1px 0px rgba(255, 255, 255, 0.7), inset 0px -3px 0px rgba(${c.shadowRgb}, 0.14), 0px 8px 12px -5px rgba(${c.shadowRgb}, 0.3)`,
        }}>
        <Icon name={icon} size={20} color={map.fg} />
      </View>
      <View>
        <Text weight="semibold" numberOfLines={1}>
          {title}
        </Text>
        <Text variant="sm" tone="muted" numberOfLines={1}>
          {sub}
        </Text>
      </View>
    </Pressable>
  );
}

/** Nusuk-inspired header: an emerald block with the star lattice and a rounded bottom edge. Children sit on top; `bottomPad` leaves room for the card that overlaps it. */
export function HomeHeader({ children, bottomPad = 56 }: { children: ReactNode; bottomPad?: number }) {
  // The rounded background is clipped by its own layer, so the header itself does not clip. Cards that overlap the bottom edge stay visible.
  return (
    <View style={{ paddingBottom: bottomPad }}>
      <View pointerEvents="none" style={{ position: 'absolute', top: 0, start: 0, end: 0, bottom: 0, overflow: 'hidden', borderBottomLeftRadius: 36, borderBottomRightRadius: 36 }}>
        <GradientFill id="home-header" />
        <StarPattern opacity={0.14} tile={52} />
      </View>
      {children}
    </View>
  );
}

/** Round service tile: a 60px white circle with an icon and a label under it. 4 per row. */
export function ServiceTile({ icon, label, tone = 'teal', onPress, badge }: { icon: IconName; label: string; tone?: 'teal' | 'gold'; onPress: () => void; badge?: number }) {
  const c = useTheme();
  const fg = tone === 'gold' ? c.goldD : c.teal;
  return (
    <Pressable onPress={onPress} accessibilityRole="button" accessibilityLabel={badge ? `${label}, ${badge}` : label} style={{ flex: 1, alignItems: 'center', gap: 8, minHeight: 92 }}>
      <View style={{ width: 60, height: 60, borderRadius: 18, backgroundColor: tone === 'gold' ? c.goldT : c.tealT, alignItems: 'center', justifyContent: 'center' }}>
        <Icon name={icon} size={26} color={fg} />
        {badge ? (
          <View style={{ position: 'absolute', top: -2, end: -2, minWidth: 18, height: 18, borderRadius: 9, paddingHorizontal: 4, backgroundColor: c.bad, alignItems: 'center', justifyContent: 'center' }}>
            <Text weight="semibold" tone="onFill" style={{ fontSize: 11, lineHeight: 14 }}>
              {badge > 99 ? '99+' : badge}
            </Text>
          </View>
        ) : null}
      </View>
      <Text variant="sm" weight="semibold" align="center" numberOfLines={2}>
        {label}
      </Text>
    </Pressable>
  );
}
