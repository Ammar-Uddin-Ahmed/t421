import { useEffect, useState } from 'react';
import { AccessibilityInfo, Platform } from 'react-native';

const QUERY = '(prefers-reduced-motion: reduce)';

/** The web build's answer, read straight from the browser so the first render is already right. */
function webPrefersReducedMotion(): boolean {
  if (Platform.OS !== 'web' || typeof window === 'undefined' || typeof window.matchMedia !== 'function') return false;
  return window.matchMedia(QUERY).matches;
}

/**
 * F-095: true when the person has asked the system for less motion (iOS "Reduce Motion", Android "Remove animations",
 * or prefers-reduced-motion in the browser for the web build). Animations should then be skipped or made instant.
 * Follows changes while the app is open.
 */
export function useReducedMotion(): boolean {
  const [reduce, setReduce] = useState<boolean>(webPrefersReducedMotion);

  useEffect(() => {
    if (Platform.OS === 'web') {
      if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return;
      const media = window.matchMedia(QUERY);
      const onChange = (event: MediaQueryListEvent) => setReduce(event.matches);
      setReduce(media.matches);
      media.addEventListener?.('change', onChange);
      return () => media.removeEventListener?.('change', onChange);
    }

    let active = true;
    AccessibilityInfo.isReduceMotionEnabled()
      .then((value) => {
        if (active) setReduce(value);
      })
      .catch(() => {});
    const sub = AccessibilityInfo.addEventListener('reduceMotionChanged', setReduce);
    return () => {
      active = false;
      sub.remove();
    };
  }, []);

  return reduce;
}
