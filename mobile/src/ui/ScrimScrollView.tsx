import { useEffect, useState } from 'react';
import { Animated, ScrollView, View, type NativeScrollEvent, type NativeSyntheticEvent, type ScrollViewProps } from 'react-native';

import { useReducedMotion } from '@/hooks/useReducedMotion';
import { useTopInset } from '@/hooks/useTopInset';
import { useRiwaq, useTheme } from '@/theme';

/**
 * Drop-in ScrollView for screens that draw their own header and let content scroll up under the system status bar.
 * Once the content has scrolled, a backing (paper in Lisan Quran, the dark hero band in Lisan Pro, whose screens use light status-bar icons) fades in behind the status bar so scrolled text never collides with the
 * clock and signal icons. At the top of the page there is no backing, so a coloured header still reaches the very top edge.
 */
export function ScrimScrollView({ onScroll, ...rest }: ScrollViewProps) {
  const c = useTheme();
  const r = useRiwaq();
  const topInset = useTopInset();
  const [scrolled, setScrolled] = useState(false);
  const [fade] = useState(() => new Animated.Value(0));
  const reduceMotion = useReducedMotion();

  useEffect(() => {
    if (reduceMotion) {
      fade.setValue(scrolled ? 1 : 0);
      return;
    }
    Animated.timing(fade, { toValue: scrolled ? 1 : 0, duration: 140, useNativeDriver: true }).start();
  }, [scrolled, fade, reduceMotion]);

  const handleScroll = (e: NativeSyntheticEvent<NativeScrollEvent>) => {
    const next = e.nativeEvent.contentOffset.y > 6;
    setScrolled((prev) => (prev === next ? prev : next));
    onScroll?.(e);
  };

  return (
    <View style={{ flex: 1 }}>
      <ScrollView {...rest} onScroll={handleScroll} scrollEventThrottle={16} />
      {topInset > 0 ? (
        <Animated.View
          pointerEvents="none"
          style={{ position: 'absolute', top: 0, start: 0, end: 0, height: topInset, backgroundColor: r.calm ? c.paper : r.band, opacity: Animated.multiply(fade, 0.96) }}
        />
      ) : null}
    </View>
  );
}
