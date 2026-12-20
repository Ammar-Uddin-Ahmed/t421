import { useState, type ReactNode } from 'react';
import { Platform, StyleSheet, View, type LayoutChangeEvent, type StyleProp, type ViewStyle } from 'react-native';

/**
 * Decorative layer that fills (or is anchored in) its parent and hands the measured pixel size to its child.
 * SVGs sized with "100%" do not stretch reliably on every platform (they stop short on Android and web), so decorative
 * Svgs (gradients, lattice, skyline) take explicit width and height from here. Hidden from accessibility.
 */
export function Fill({ children, style }: { children: (width: number, height: number) => ReactNode; style?: StyleProp<ViewStyle> }) {
  const [size, setSize] = useState({ w: 0, h: 0 });
  const onLayout = (e: LayoutChangeEvent) => {
    const { width, height } = e.nativeEvent.layout;
    setSize((s) => (s.w === width && s.h === height ? s : { w: width, h: height }));
  };
  const hidden: object = Platform.OS === 'web' ? { 'aria-hidden': true } : { accessibilityElementsHidden: true, importantForAccessibility: 'no-hide-descendants' };
  return (
    <View pointerEvents="none" onLayout={onLayout} style={style ?? StyleSheet.absoluteFill} {...hidden}>
      {size.w > 0 && size.h > 0 ? children(size.w, size.h) : null}
    </View>
  );
}
