import { Pressable, StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';
import Svg, { Defs, LinearGradient, Rect, Stop } from 'react-native-svg';
import type { ReactNode } from 'react';

import { radii, useTheme } from '@/theme';
import { StarPattern } from '@/components/StarPattern';

import { Icon, type IconName } from './Icon';
import { Text } from './Text';
import { toneColors, type Tone } from './tones';

/** White card: 1px border (depth comes from borders, not blur shadows), radius 20, padding 20. */
export function Card({
  children,
  onPress,
  accessibilityLabel,
  padding = 20,
  style,
  testID,
}: {
  children: ReactNode;
  onPress?: () => void;
  accessibilityLabel?: string;
  padding?: number;
  style?: StyleProp<ViewStyle>;
  testID?: string;
}) {
  const c = useTheme();
  const base: ViewStyle = { backgroundColor: c.card, borderRadius: radii.card, borderWidth: 1, borderColor: c.line, padding };
  if (!onPress) {
    return (
      <View testID={testID} style={[base, style]}>
        {children}
      </View>
    );
  }
  return (
    <Pressable
      testID={testID}
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel}
      style={({ pressed }) => [base, { opacity: pressed ? 0.9 : 1 }, style]}>
      {children}
    </Pressable>
  );
}

/** Recessed area (sunk): no border, radius 20, padding 20. */
export function SoftCard({ children, padding = 20, style }: { children: ReactNode; padding?: number; style?: StyleProp<ViewStyle> }) {
  const c = useTheme();
  return <View style={[{ backgroundColor: c.sunk, borderRadius: radii.card, padding }, style]}>{children}</View>;
}

export type HeroTone = 'teal' | 'em' | 'ink' | 'live';

/** Hero panel, radius 28, on teal, emerald or ink, with the eight-point star lattice behind the content. */
export function HeroPanel({
  tone = 'teal',
  children,
  padding = 20,
  gradient = false,
  style,
}: {
  tone?: HeroTone;
  children: ReactNode;
  padding?: number;
  /** V3: teal 160deg gradient with the lattice at 7%. Teal tone only. */
  gradient?: boolean;
  style?: StyleProp<ViewStyle>;
}) {
  const c = useTheme();
  const bg = tone === 'em' ? c.em : tone === 'ink' ? c.inkSurface : tone === 'live' ? c.live : c.teal;
  const grad = gradient && tone === 'teal';
  return (
    <View style={[{ backgroundColor: bg, borderRadius: radii.panel, overflow: 'hidden', padding }, style]}>
      {grad ? <GradientFill /> : null}
      <StarPattern opacity={grad ? 0.07 : undefined} />
      {children}
    </View>
  );
}

/** V3 teal 160deg gradient that fills its parent (parent needs overflow hidden). */
export function GradientFill({ id = 'heroGrad' }: { id?: string }) {
  const c = useTheme();
  return (
    <Svg style={StyleSheet.absoluteFill} pointerEvents="none">
      <Defs>
        <LinearGradient id={id} x1="0.3" y1="0" x2="0.7" y2="1">
          <Stop offset="0" stopColor={c.teal} />
          <Stop offset="1" stopColor={c.tealD} />
        </LinearGradient>
      </Defs>
      <Rect width="100%" height="100%" fill={`url(#${id})`} />
    </Svg>
  );
}

/** 40px rounded tile holding an icon, in a tone's tint. */
export function IconTile({ icon, tone = 'teal', size = 40, round = false }: { icon: IconName; tone?: Tone; size?: number; round?: boolean }) {
  const c = useTheme();
  const t = toneColors(c, tone);
  return (
    <View style={{ width: size, height: size, borderRadius: round ? size / 2 : 12, backgroundColor: t.bg, alignItems: 'center', justifyContent: 'center' }}>
      <Icon name={icon} size={Math.round(size / 2)} color={t.fg} />
    </View>
  );
}

/** Initials avatar. `me` is the gold variant that marks the signed-in learner. */
export function Avatar({ initials, size = 'm', me = false, label, ring }: { initials: string; size?: 's' | 'm' | 'l'; me?: boolean; label?: string; ring?: string }) {
  const c = useTheme();
  const dim = size === 's' ? 32 : size === 'l' ? 56 : 40;
  const font = size === 's' ? 12 : size === 'l' ? 19 : 14;
  return (
    <View
      accessible
      accessibilityRole="image"
      accessibilityLabel={label ?? initials}
      style={{
        width: dim,
        height: dim,
        borderRadius: dim / 2,
        backgroundColor: me ? c.goldT : c.tealT,
        alignItems: 'center',
        justifyContent: 'center',
        borderWidth: ring ? 3 : 0,
        borderColor: ring,
      }}>
      <Text weight="semibold" color={me ? c.goldX : c.tealX} style={{ fontSize: font, lineHeight: font * 1.2 }}>
        {initials}
      </Text>
    </View>
  );
}
