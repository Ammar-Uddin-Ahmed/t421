import { Pressable, View, type StyleProp, type ViewStyle } from 'react-native';
import Svg, { Defs, LinearGradient, Rect, Stop } from 'react-native-svg';
import { useId, type ReactNode } from 'react';

import { onFill, useAppAccent, useRiwaq, useTheme } from '@/theme';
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
  const r = useRiwaq();
  // v5 `.card-lift`: white, 1px line border and a soft long shadow. Corner radius follows the app (Pro squarer, Quran rounder).
  const base: ViewStyle = { backgroundColor: c.card, borderWidth: 1, borderColor: c.line, boxShadow: r.lift, borderRadius: r.radius.card, padding };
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
  const r = useRiwaq();
  const reduce = useReduceTransparency();
  return <View style={[{ ...glassStyle(c, reduce, { flat: true }), backgroundColor: r.washAccent, borderRadius: r.radius.card, padding }, style]}>{children}</View>;
}

export type HeroTone = 'teal' | 'em' | 'ink' | 'live';

/**
 * Hero panel (v2 `.panel`), radius 28, a flat fill with the eight-point star lattice behind the content. The teal tone takes the
 * active app's accent from the app profile (Lisan Pro teal, Lisan Quran emerald, the teal token in the combined app).
 */
export function HeroPanel({
  tone = 'teal',
  children,
  padding = 20,
  gradient = false,
  skyline = false,
  style,
}: {
  tone?: HeroTone;
  children: ReactNode;
  padding?: number;
  /** Older V4 sage gradient behind the lattice. Teal tone only; off in the v2 boards. */
  gradient?: boolean;
  /** Older V4 mosque skyline silhouette along the bottom edge. */
  skyline?: boolean;
  style?: StyleProp<ViewStyle>;
}) {
  const c = useTheme();
  const r = useRiwaq();
  const accent = useAppAccent();
  // v5: Lisan Pro heroes sit on the deep ink band; Lisan Quran heroes on the emerald accent. Both carry a hairline gold inset frame.
  const bg = tone === 'em' ? c.em : tone === 'ink' ? c.inkSurface : tone === 'live' ? c.live : r.calm ? accent : r.band;
  const grad = gradient && tone === 'teal';
  return (
    <View style={[{ backgroundColor: bg, borderRadius: r.radius.hero, overflow: 'hidden', padding }, style]}>
      {grad ? <GradientFill /> : null}
      {grad ? <GlassSheen /> : null}
      <StarPattern opacity={r.calm ? 0.1 : 0.08} />
      {skyline ? <Skyline /> : null}
      <View pointerEvents="none" style={{ position: 'absolute', top: 6, start: 6, end: 6, bottom: 6, borderRadius: Math.max(0, r.radius.hero - 6), borderWidth: 1, borderColor: r.frame }} />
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
  const r = useRiwaq();
  const t = toneColors(c, tone);
  return (
    <View style={{ width: size, height: size, borderRadius: round || r.calm ? size / 2 : r.radius.tile, backgroundColor: t.bg, alignItems: 'center', justifyContent: 'center' }}>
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
