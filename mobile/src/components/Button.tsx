import { ActivityIndicator, Pressable, View, type StyleProp, type ViewStyle } from 'react-native';

import { colors, radius, space } from '@/theme';

import { Icon, type IconName } from './Icon';
import { Text } from './Text';

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'track';
type Size = 'sm' | 'md' | 'lg';

type Props = {
  title: string;
  onPress?: () => void;
  variant?: Variant;
  size?: Size;
  loading?: boolean;
  disabled?: boolean;
  icon?: IconName;
  iconDirectional?: boolean;
  iconPosition?: 'start' | 'end';
  /** Fill colour for the `track` variant (Pro indigo / Quran emerald). */
  color?: string;
  full?: boolean;
  style?: StyleProp<ViewStyle>;
  accessibilityLabel?: string;
};

const heights: Record<Size, number> = { sm: 36, md: 48, lg: 56 };

export function Button({
  title,
  onPress,
  variant = 'primary',
  size = 'md',
  loading,
  disabled,
  icon,
  iconDirectional,
  iconPosition = 'start',
  color,
  full,
  style,
  accessibilityLabel,
}: Props) {
  const inactive = disabled || loading;
  const fill =
    variant === 'primary' ? colors.brand700
    : variant === 'track' ? color ?? colors.brand700
    : variant === 'danger' ? colors.danger
    : variant === 'secondary' ? colors.white
    : 'transparent';
  const fg = variant === 'secondary' ? colors.brand900 : variant === 'ghost' ? colors.brand700 : colors.white;

  const iconEl = icon ? <Icon name={icon} size={size === 'sm' ? 16 : 18} color={fg} directional={iconDirectional} /> : null;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel ?? title}
      accessibilityState={{ disabled: !!inactive, busy: !!loading }}
      disabled={inactive}
      onPress={onPress}
      style={({ pressed }) => [
        {
          minHeight: Math.max(heights[size], size === 'sm' ? 36 : 44),
          paddingHorizontal: size === 'sm' ? space.sm : space.lg,
          borderRadius: radius.sm,
          backgroundColor: fill,
          borderWidth: variant === 'secondary' ? 1 : 0,
          borderColor: colors.sand200,
          alignItems: 'center',
          justifyContent: 'center',
          flexDirection: 'row',
          gap: space.xs,
          opacity: inactive ? 0.5 : pressed ? 0.85 : 1,
          transform: [{ scale: pressed && !inactive ? 0.985 : 1 }],
          alignSelf: full ? 'stretch' : 'auto',
        },
        style,
      ]}>
      {loading ? (
        <ActivityIndicator color={fg} />
      ) : (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.xs }}>
          {iconPosition === 'start' && iconEl}
          <Text variant={size === 'sm' ? 'small' : 'body'} weight="semibold" color={fg} numberOfLines={1}>
            {title}
          </Text>
          {iconPosition === 'end' && iconEl}
        </View>
      )}
    </Pressable>
  );
}
