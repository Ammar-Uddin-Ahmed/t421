import { useMemo, type ReactNode } from 'react';

import { lightColors, makeShadow, trackPalette, type ColorSet, type TrackPalette } from './palette';
import { getAppProfile } from './appProfile';

/** The app is light-only: this provider exists so the root layout keeps one place to wrap the tree. */
export function AppThemeProvider({ children }: { children: ReactNode }) {
  return <>{children}</>;
}

/** The (light) colour set. */
export function useTheme(): ColorSet {
  return lightColors;
}

/** Accent colour of the active app variant (Lisan Pro, Lisan Quran or the combined app). */
export function useAppAccent(): string {
  return getAppProfile().accent;
}

/** Track palette; for a single-track build the track's main colour is that app's accent. */
export function useTrackPalette(code?: string | null): TrackPalette {
  const { variant, accent } = getAppProfile();
  return useMemo(() => {
    const p = trackPalette(code, lightColors);
    return variant !== 'combined' && p.code === variant ? { ...p, main: accent, from: accent, deep: accent } : p;
  }, [code, variant, accent]);
}

export function useShadow() {
  return useMemo(() => makeShadow(), []);
}
