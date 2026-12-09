import { Pressable, View, type StyleProp, type ViewStyle } from 'react-native';
import Svg, { Defs, LinearGradient, Rect, Stop } from 'react-native-svg';
import { useId, type ReactNode } from 'react';

import { onFill, radii, useTheme } from '@/theme';
import { StarPattern } from '@/components/StarPattern';

import { Fill } from './Fill';
import { glassStyle, useReduceTransparency } from './glass';
import { Icon, type IconName } from './Icon';
import { Skyline } from './Skyline';
import { Text } from './Text';
import { toneColors, type Tone } from './tones';

/** Layered shadow with a lit top edge: the shared "slightly 3D" depth of design V4. */
export function raisedShadow(rgb: string, strength = 1): string {
  return `inset 0px 1px 0px rgba(255, 255, 255, 0.9), 0px 2px 4px rgba(${rgb}, ${0.06 * strength}), 0px 14px 24px -8px rgba(${rgb}, ${0.2 * strength})`;
}

/** White card (V4): 1px border, a lit top edge and a soft layered shadow for a slight raised look. Radius 20, padding 20. */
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
  const reduce = useReduceTransparency();
  // Glassmorphism: translucent fill, light border, hairline edge, lit top and soft shadow (opaque when the system reduces transparency).
  const base: ViewStyle = { ...glassStyle(c, reduce), borderRadius: radii.card, padding };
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
  const reduce = useReduceTransparency();
  return <View style={[{ ...glassStyle(c, reduce, { flat: true }), borderRadius: radii.card, padding }, style]}>{children}</View>;
}

export type HeroTone = 'teal' | 'em' | 'ink' | 'live';

/** Hero panel, radius 28, on teal, emerald or ink, with the eight-point star lattice behind the content. */
export function HeroPanel({
  tone = 'teal',
  children,
  padding = 20,
  gradient = true,
  skyline = false,
  style,
}: {
  tone?: HeroTone;
  children: ReactNode;
  padding?: number;
  /** V4: sage gradient behind the lattice. Teal tone only; on by default. */
  gradient?: boolean;
  /** V4: mosque skyline silhouette along the bottom edge. */
  skyline?: boolean;
  style?: StyleProp<ViewStyle>;
}) {
  const c = useTheme();
  const bg = tone === 'em' ? c.em : tone === 'ink' ? c.inkSurface : tone === 'live' ? c.live : c.teal;
  const grad = gradient && tone === 'teal';
  return (
    <View
      style={[
        { backgroundColor: bg, borderRadius: radii.panel, overflow: 'hidden', padding, boxShadow: `inset 0px 1px 0px rgba(255, 255, 255, 0.28), 0px 22px 34px -14px rgba(${c.shadowRgb}, 0.5)` },
        style,
      ]}>
      {grad ? <GradientFill /> : null}
      {grad ? <GlassSheen /> : null}
      <StarPattern opacity={grad ? 0.07 : undefined} />
      {skyline ? <Skyline /> : null}
      {children}
    </View>
  );
}

/** V4 sage 160deg gradient that fills its parent (parent needs overflow hidden). */
export function GradientFill({ id }: { id?: string }) {
  const c = useTheme();
  const uid = `grad-${useId().replace(/[^a-zA-Z0-9]/g, '')}`;
  const gid = id ? `${id}-${uid}` : uid;
  return (
    <Fill>
      {(w, h) => (
        <Svg width={w} height={h}>
          <Defs>
            <LinearGradient id={gid} x1="0.3" y1="0" x2="0.7" y2="1">
              <Stop offset="0" stopColor={c.heroFrom} />
              <Stop offset="1" stopColor={c.heroTo} />
            </LinearGradient>
          </Defs>
          <Rect width={w} height={h} fill={`url(#${gid})`} />
        </Svg>
      )}
    </Fill>
  );
}

/** Glass sheen for a hero panel: a soft white highlight fading out from the top edge (parent needs overflow hidden). */
export function GlassSheen({ strength = 0.2 }: { strength?: number }) {
  const uid = `sheen-${useId().replace(/[^a-zA-Z0-9]/g, '')}`;
  return (
    <Fill>
      {(w, h) => (
        <Svg width={w} height={h}>
          <Defs>
            <LinearGradient id={uid} x1="0" y1="0" x2="0" y2="1">
              <Stop offset="0" stopColor={onFill} stopOpacity={strength} />
              <Stop offset="0.45" stopColor={onFill} stopOpacity={0} />
            </LinearGradient>
          </Defs>
          <Rect width={w} height={h} fill={`url(#${uid})`} />
        </Svg>
      )}
    </Fill>
  );
}

/** 40px rounded tile holding an icon, in a tone's tint. */
export function IconTile({ icon, tone = 'teal', size = 40, round = false }: { icon: IconName; tone?: Tone; size?: number; round?: boolean }) {
  const c = useTheme();
  const t = toneColors(c, tone);
  return (
    <View style={{ width: size, height: size, borderRadius: round ? size / 2 : 12, backgroundColor: t.bg, alignItems: 'center', justifyContent: 'center', boxShadow: `inset 0px 1px 0px rgba(255, 255, 255, 0.7), inset 0px -2px 0px rgba(${c.shadowRgb}, 0.14), 0px 6px 10px -4px rgba(${c.shadowRgb}, 0.28)` }}>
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
