import { useId } from 'react';
import { ActivityIndicator, Pressable, View } from 'react-native';
import Svg, { Defs, LinearGradient, Rect, Stop } from 'react-native-svg';

import { layout, onDark, useRiwaq, useTheme } from '@/theme';

import { Fill } from './Fill';
import { Icon, type IconName } from './Icon';
import { Text } from './Text';

/** v5 bronze-to-gold action fill (`.btn-gold`): a vertical gradient from gold mixed with white down to gold, with a lit top edge. */
export function GoldGradient({ radius }: { radius: number }) {
  const r = useRiwaq();
  const uid = `gold-${useId().replace(/[^a-zA-Z0-9]/g, '')}`;
  return (
    <Fill>
      {(w, h) => (
        <Svg width={w} height={h}>
          <Defs>
            <LinearGradient id={uid} x1="0" y1="0" x2="0" y2="1">
              <Stop offset="0" stopColor={r.goldFrom} />
              <Stop offset="1" stopColor={r.goldTo} />
            </LinearGradient>
          </Defs>
          <Rect width={w} height={h} rx={Math.min(radius, h / 2)} ry={Math.min(radius, h / 2)} fill={`url(#${uid})`} />
        </Svg>
      )}
    </Fill>
  );
}

export type ButtonVariant = 'primary' | 'gold' | 'quiet' | 'clear' | 'link' | 'em' | 'ind' | 'ink';
export type ButtonSize = 'sm' | 'md' | 'lg';

const SIZES: Record<ButtonSize, { height: number; paddingX: number; fontSize: number }> = {
  sm: { height: 48, paddingX: 16, fontSize: 14 },
  md: { height: 48, paddingX: 20, fontSize: 15 },
  lg: { height: 56, paddingX: 26, fontSize: 16.5 },
};

/**
 * v2 button (all sizes at least 48px tall, the brand touch target). `press` adds the 3px solid base under the button; use it on learner screens only
 * (teacher and embassy portals use flat buttons). Only primary, gold, em and quiet have a base.
 */
export function Button({
  label,
  onPress,
  variant = 'primary',
  size = 'md',
  icon,
  iconEnd,
  press = false,
  full = false,
  disabled = false,
  loading = false,
  accessibilityLabel,
  testID,
}: {
  label: string;
  onPress?: () => void;
  variant?: ButtonVariant;
  size?: ButtonSize;
  icon?: IconName;
  iconEnd?: IconName;
  press?: boolean;
  full?: boolean;
  disabled?: boolean;
  loading?: boolean;
  accessibilityLabel?: string;
  testID?: string;
}) {
  const c = useTheme();
  const r = useRiwaq();
  const s = { ...SIZES[size], radius: r.radius.button };
  const off = disabled || loading;
  const gold = variant === 'gold';

  const fill: Record<ButtonVariant, string> = {
    primary: c.teal,
    gold: 'transparent', // drawn by GoldGradient
    quiet: c.card,
    clear: 'transparent',
    link: 'transparent',
    em: c.em,
    ind: c.ind,
    ink: c.inkSurface,
  };
  const text: Record<ButtonVariant, string> = {
    primary: c.onBrand,
    gold: r.goldInk,
    quiet: c.tealX,
    clear: c.onBrand,
    link: c.tealX,
    em: c.onBrand,
    ind: c.onBrand,
    ink: c.onBrand,
  };
  const base: Partial<Record<ButtonVariant, string>> = { primary: c.tealD, gold: r.goldEdge, em: c.emD, quiet: c.line2 };
  const baseColor = press ? base[variant] : undefined;
  const ink = text[variant];

  return (
    <Pressable
      testID={testID}
      onPress={off ? undefined : onPress}
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel ?? label}
      accessibilityState={{ disabled: off, busy: loading }}
      style={({ pressed }) => ({
        alignSelf: full ? 'stretch' : 'flex-start',
        borderRadius: s.radius,
        backgroundColor: baseColor,
        paddingBottom: baseColor ? layout.press : 0,
        opacity: disabled ? 0.5 : !baseColor && pressed ? 0.85 : 1,
      })}>
      {({ pressed }) => (
        <View
          style={{
            minHeight: s.height,
            paddingHorizontal: variant === 'link' ? 6 : s.paddingX,
            borderRadius: s.radius,
            backgroundColor: fill[variant],
            borderWidth: variant === 'quiet' ? 1.5 : variant === 'clear' ? 1.5 : 0,
            borderColor: variant === 'quiet' ? c.line2 : variant === 'clear' ? onDark.border : undefined,
            flexDirection: 'row',
            alignItems: 'center',
            justifyContent: 'center',
            gap: 8,
            overflow: gold ? 'hidden' : undefined,
            boxShadow: gold && !baseColor ? `inset 0px 1px 0px rgba(255, 255, 255, 0.55), 0px 10px 22px -12px ${r.goldEdge}` : undefined,
            transform: [{ translateY: baseColor && pressed ? layout.press - 1 : 0 }],
          }}>
          {gold ? <GoldGradient radius={s.radius} /> : null}
          {loading ? <ActivityIndicator color={ink} /> : icon ? <Icon name={icon} size={20} color={ink} /> : null}
          <Text weight="semibold" color={ink} style={{ fontSize: s.fontSize, lineHeight: s.fontSize * 1.25 }}>
            {label}
          </Text>
          {iconEnd && !loading ? <Icon name={iconEnd} size={20} color={ink} /> : null}
        </View>
      )}
    </Pressable>
  );
}
