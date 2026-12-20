import { forwardRef, useState, type ComponentRef } from 'react';
import { TextInput, View, type TextInputProps } from 'react-native';

import { useDirection } from '@/i18n';
import { radius, space, textStyle, useTheme } from '@/theme';

import { Text } from './Text';

type Props = TextInputProps & {
  label: string;
  error?: string;
  hint?: string;
};

/** Label above, 8px radius, teal focus ring, inline error in danger (brand spec §4). */
export const TextField = forwardRef<ComponentRef<typeof TextInput>, Props>(function TextField({ label, error, hint, style, ...rest }, ref) {
  const colors = useTheme();
  const [focused, setFocused] = useState(false);
  const { arabicScript, isRTL } = useDirection();
  return (
    <View style={{ gap: 6 }}>
      <Text variant="small" weight="medium" color={colors.ink}>
        {label}
      </Text>
      <TextInput
        ref={ref}
        placeholderTextColor={colors.subtle}
        {...rest}
        onFocus={(e) => {
          setFocused(true);
          rest.onFocus?.(e);
        }}
        onBlur={(e) => {
          setFocused(false);
          rest.onBlur?.(e);
        }}
        style={[
          textStyle('body', 'regular', arabicScript),
          {
            minHeight: 48,
            paddingHorizontal: space.sm,
            paddingVertical: 10,
            borderRadius: radius.sm + 2,
            borderWidth: focused ? 2 : 1,
            borderColor: error ? colors.danger : focused ? colors.btn : colors.line,
            backgroundColor: colors.surface,
            color: colors.text,
            textAlign: isRTL ? 'right' : 'left',
          },
          style,
        ]}
      />
      {error ? (
        <Text variant="small" color={colors.danger}>
          {error}
        </Text>
      ) : hint ? (
        <Text variant="small" muted>
          {hint}
        </Text>
      ) : null}
    </View>
  );
});
