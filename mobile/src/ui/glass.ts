import { useEffect, useState } from 'react';
import { AccessibilityInfo, Platform, type ViewStyle } from 'react-native';

import { useTheme, type V2Tokens } from '@/theme';

/**
 * True when the system asks apps to reduce transparency (iOS "Reduce Transparency"). Glass surfaces then fall back to the
 * opaque card colour. Android and web have no such setting in React Native, so this stays false there.
 */
export function useReduceTransparency(): boolean {
  const [reduce, setReduce] = useState(false);
  useEffect(() => {
    if (Platform.OS !== 'ios') return;
    let alive = true;
    void AccessibilityInfo.isReduceTransparencyEnabled().then((on) => {
      if (alive) setReduce(on);
    });
    const sub = AccessibilityInfo.addEventListener('reduceTransparencyChanged', setReduce);
    return () => {
      alive = false;
      sub.remove();
    };
  }, []);
  return reduce;
}

/** Adds `delta` to the alpha of an rgba() string (native has no blur, so its glass is a little more opaque). */
function bumpAlpha(rgba: string, delta: number): string {
  return rgba.replace(/rgba\(([^)]+),\s*([\d.]+)\)/, (_m, rgb: string, a: string) => `rgba(${rgb}, ${Math.min(1, Number(a) + delta).toFixed(2)})`);
}

/**
 * Glass surface style: translucent fill, 1px light border, an outer hairline edge and a layered soft shadow with a lit top edge.
 * Web adds a real backdrop blur. Native has no blur library in this app, so the fill alpha is raised a little and the ambient
 * blobs behind the screen carry the effect. With `reduce` it is the opaque card.
 */
export function glassStyle(c: V2Tokens, reduce: boolean, opts: { strong?: boolean; flat?: boolean } = {}): ViewStyle {
  const { strong = false, flat = false } = opts;
  if (reduce) {
    return {
      backgroundColor: c.card,
      borderWidth: 1,
      borderColor: c.line,
      boxShadow: flat ? undefined : `0px 2px 4px rgba(${c.shadowRgb}, 0.06), 0px 14px 24px -8px rgba(${c.shadowRgb}, 0.2)`,
    };
  }
  const web = Platform.OS === 'web';
  const fill = strong ? c.glassStrong : c.glass;
  const shadow = flat
    ? `0px 0px 0px 1px ${c.glassEdge}`
    : `0px 0px 0px 1px ${c.glassEdge}, inset 0px 1px 0px ${c.glassBorder}, 0px 2px 4px rgba(${c.shadowRgb}, 0.06), 0px 14px 24px -8px rgba(${c.shadowRgb}, 0.2)`;
  const style: ViewStyle = {
    backgroundColor: web ? fill : bumpAlpha(fill, 0.08),
    borderWidth: 1,
    borderColor: c.glassBorder,
    boxShadow: shadow,
  };
  if (web) (style as Record<string, unknown>).backdropFilter = 'blur(18px) saturate(1.4)';
  return style;
}

/** Hook form of glassStyle: reads the theme and the reduce-transparency setting. */
export function useGlassStyle(opts: { strong?: boolean; flat?: boolean } = {}): ViewStyle {
  const c = useTheme();
  const reduce = useReduceTransparency();
  return glassStyle(c, reduce, opts);
}
