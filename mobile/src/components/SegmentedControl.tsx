import { Pressable, View } from 'react-native';

import { space, useTheme } from '@/theme';

import { Text } from './Text';

type Option<T extends string> = { value: T; label: string; color?: string };

export function SegmentedControl<T extends string>({
  options,
  value,
  onChange,
}: {
  options: Option<T>[];
  value: T;
  onChange: (value: T) => void;
}) {
  const colors = useTheme();
  return (
    <View
      accessibilityRole="tablist"
      style={{
        flexDirection: 'row',
        backgroundColor: colors.surface2,
        borderRadius: 14,
        padding: 4,
        gap: 4,
      }}>
      {options.map((opt) => {
        const selected = opt.value === value;
        const accent = opt.color ?? colors.btn;
        return (
          <Pressable
            key={opt.value}
            accessibilityRole="tab"
            accessibilityState={{ selected }}
            onPress={() => onChange(opt.value)}
            style={{
              flex: 1,
              minHeight: 40,
              borderRadius: 11,
              alignItems: 'center',
              justifyContent: 'center',
              flexDirection: 'row',
              gap: space.xs,
              backgroundColor: selected ? colors.surface : 'transparent',
              boxShadow: selected ? '0px 1px 3px rgba(11, 39, 51, 0.14)' : undefined,
            }}>
            {opt.color ? (
              <View style={{ width: 8, height: 8, borderRadius: 4, backgroundColor: selected ? accent : colors.subtle }} />
            ) : null}
            <Text variant="small" weight={selected ? 'semibold' : 'medium'} color={selected ? (opt.color ?? colors.ink) : colors.muted}>
              {opt.label}
            </Text>
          </Pressable>
        );
      })}
    </View>
  );
}
