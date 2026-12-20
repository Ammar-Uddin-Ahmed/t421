import Ionicons from '@expo/vector-icons/Ionicons';
import type { ComponentProps } from 'react';
import type { StyleProp, TextStyle } from 'react-native';

import { useDirection } from '@/i18n';
import { useTheme } from '@/theme';

export type IconName = ComponentProps<typeof Ionicons>['name'];

type Props = {
  name: IconName;
  size?: number;
  color?: string;
  /** Arrows, chevrons, "send": mirrored in RTL. Play, search, clock: not mirrored. */
  directional?: boolean;
  style?: StyleProp<TextStyle>;
};

export function Icon({ name, size = 20, color, directional, style }: Props) {
  const { isRTL } = useDirection();
  const colors = useTheme();
  return (
    <Ionicons
      name={name}
      size={size}
      color={color ?? colors.text}
      style={[directional && isRTL ? { transform: [{ scaleX: -1 }] } : null, style]}
    />
  );
}
