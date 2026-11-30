import { Text as RNText, type TextProps, type TextStyle } from 'react-native';

import { useDirection } from '@/i18n';
import { colors, textStyle, type FontWeightName, type TypeVariant } from '@/theme';

export type AppTextProps = TextProps & {
  variant?: TypeVariant;
  weight?: FontWeightName;
  color?: string;
  align?: 'auto' | 'center';
  /** Force the Arabic face for Arabic strings shown inside the English UI (e.g. course title_ar). */
  arabic?: boolean;
  muted?: boolean;
};

export function Text({
  variant = 'body',
  weight = 'regular',
  color,
  align,
  arabic,
  muted,
  style,
  ...rest
}: AppTextProps) {
  const { isArabic } = useDirection();
  const base: TextStyle = {
    ...textStyle(variant, weight, arabic ?? isArabic),
    color: color ?? (muted ? colors.textMuted : colors.text),
    textAlign: align === 'center' ? 'center' : undefined,
    writingDirection: arabic ? 'rtl' : undefined,
  };
  return <RNText {...rest} style={[base, style]} />;
}

export function Heading(props: AppTextProps) {
  return <Text variant="h3" weight="bold" color={colors.brand900} accessibilityRole="header" {...props} />;
}
