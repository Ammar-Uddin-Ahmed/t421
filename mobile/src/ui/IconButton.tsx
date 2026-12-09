import { Pressable } from 'react-native';

import { useTheme } from '@/theme';

import { useGlassStyle } from './glass';
import { Icon, type IconName } from './Icon';

/** 48x48 icon-only button (v2 `.ibtn`). `label` is required: every icon-only button has a spoken label. */
export function IconButton({
  icon,
  label,
  onPress,
  round = false,
  disabled = false,
  iconColor,
  testID,
}: {
  icon: IconName;
  label: string;
  onPress?: () => void;
  round?: boolean;
  disabled?: boolean;
  iconColor?: string;
  testID?: string;
}) {
  const c = useTheme();
  const size = 48; // brand touch target (doc 37)
  const glass = useGlassStyle({ strong: true });
  return (
    <Pressable
      testID={testID}
      onPress={disabled ? undefined : onPress}
      accessibilityRole="button"
      accessibilityLabel={label}
      accessibilityState={{ disabled }}
      style={({ pressed }) => ({
        width: size,
        height: size,
        borderRadius: round ? size / 2 : 14,
        alignItems: 'center',
        justifyContent: 'center',
        ...glass,
        opacity: disabled ? 0.5 : pressed ? 0.85 : 1,
      })}>
      <Icon name={icon} size={22} color={iconColor ?? c.ink} />
    </Pressable>
  );
}
