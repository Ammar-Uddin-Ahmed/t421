import { View } from 'react-native';

import { gold, useTheme } from '@/theme';

import { Text } from './Text';

/** Rounded square with a stylised ل (lām) that doubles as a speech-bubble tail. */
export function BrandMark({ size = 48, color: colorProp, ring }: { size?: number; color?: string; ring?: boolean }) {
  const colors = useTheme();
  const color = colorProp ?? colors.btn;
  return (
    <View
      style={{
        width: size,
        height: size,
        borderRadius: size * 0.3,
        backgroundColor: color,
        alignItems: 'center',
        justifyContent: 'center',
        borderWidth: ring ? 2 : 0,
        borderColor: gold,
      }}>
      <Text arabic weight="bold" color={colors.onBrand} style={{ fontSize: size * 0.55, lineHeight: size * 0.8, marginTop: -size * 0.04 }}>
        ل
      </Text>
      <View
        style={{
          position: 'absolute',
          bottom: -size * 0.08,
          start: size * 0.2,
          width: size * 0.22,
          height: size * 0.22,
          backgroundColor: color,
          transform: [{ rotate: '45deg' }],
          borderRadius: 2,
          zIndex: -1,
        }}
      />
    </View>
  );
}

export function Wordmark({ light }: { light?: boolean }) {
  const colors = useTheme();
  const c = light ? colors.onBrand : colors.ink;
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
      <BrandMark size={36} color={light ? colors.brand500 : colors.btn} />
      <Text variant="title" weight="bold" color={c}>
        Lisan
      </Text>
      <View style={{ width: 1, height: 18, backgroundColor: light ? 'rgba(255,255,255,0.3)' : colors.line }} />
      <Text arabic variant="title" weight="bold" color={c}>
        لسان
      </Text>
    </View>
  );
}
