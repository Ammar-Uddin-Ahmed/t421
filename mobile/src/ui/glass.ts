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

/**
 * Surface style (Redesign v2 boards: flat, borders over blur). The name is kept so existing callers keep working; the look is now
 * the v2 kit's opaque surfaces, the same with or without "reduce transparency":
 *   default          white card, 1px line border (`.card`)
 *   flat             recessed sunk area, no border (`.soft`, segmented track)
 *   strong           white card with a hairline shadow (segmented thumb, icon buttons)
 *   strong + flat    white card, 1px strong border (fields)
 */
export function glassStyle(c: V2Tokens, _reduce: boolean, opts: { strong?: boolean; flat?: boolean } = {}): ViewStyle {
  const { strong = false, flat = false } = opts;
  if (flat && !strong) return { backgroundColor: c.sunk, borderWidth: 0 };
  if (strong && flat) return { backgroundColor: c.card, borderWidth: 1.5, borderColor: c.line2 };
  if (strong) return { backgroundColor: c.card, borderWidth: 1, borderColor: c.line, boxShadow: `0px 1px 2px rgba(${c.shadowRgb}, 0.12)` };
  return { backgroundColor: c.card, borderWidth: 1, borderColor: c.line };
}

/** Hook form of glassStyle: reads the theme and the reduce-transparency setting. */
export function useGlassStyle(opts: { strong?: boolean; flat?: boolean } = {}): ViewStyle {
  const c = useTheme();
  const reduce = useReduceTransparency();
  return glassStyle(c, reduce, opts);
}
