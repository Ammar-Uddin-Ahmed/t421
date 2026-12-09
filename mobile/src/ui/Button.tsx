import { ActivityIndicator, Pressable, View } from 'react-native';

import { layout, onDark, useTheme } from '@/theme';

import { Icon, type IconName } from './Icon';
import { Text } from './Text';

export type ButtonVariant = 'primary' | 'gold' | 'quiet' | 'clear' | 'link' | 'em' | 'ind' | 'ink';
export type ButtonSize = 'sm' | 'md' | 'lg';

const SIZES: Record<ButtonSize, { height: number; paddingX: number; fontSize: number; radius: number }> = {
  sm: { height: 44, paddingX: 16, fontSize: 14, radius: 12 },
  md: { height: 48, paddingX: 20, fontSize: 15, radius: 14 },
  lg: { height: 56, paddingX: 26, fontSize: 16.5, radius: 16 },
};

/**
 * v2 button. `press` adds the 3px solid base under the button; use it on learner screens only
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
  const s = SIZES[size];
  const off = disabled || loading;

  const fill: Record<ButtonVariant, string> = {
    primary: c.teal,
    gold: c.gold,
    quiet: c.card,
    clear: 'transparent',
    link: 'transparent',
    em: c.em,
    ind: c.ind,
    ink: c.inkSurface,
  };
  const text: Record<ButtonVariant, string> = {
    primary: c.onBrand,
    gold: c.inkSurface,
    quiet: c.tealX,
    clear: c.onBrand,
    link: c.tealX,
    em: c.onBrand,
    ind: c.onBrand,
    ink: c.onBrand,
  };
  const base: Partial<Record<ButtonVariant, string>> = { primary: c.tealD, gold: c.goldD, em: c.emD, quiet: c.line2 };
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
        boxShadow: baseColor ? `0px 12px 16px -10px rgba(${c.shadowRgb}, 0.45)` : undefined,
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
            boxShadow: baseColor ? 'inset 0px 1px 0px rgba(255, 255, 255, 0.35)' : undefined,
            transform: [{ translateY: baseColor && pressed ? layout.press - 1 : 0 }],
          }}>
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
