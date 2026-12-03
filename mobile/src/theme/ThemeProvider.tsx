import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useColorScheme } from 'react-native';

import { prefsStorage } from '@/lib/storage';

import { darkColors, lightColors, makeShadow, trackPalette, type ColorSet, type TrackPalette } from './palette';

export type ThemeMode = 'system' | 'light' | 'dark';

type ThemeValue = {
  colors: ColorSet;
  isDark: boolean;
  mode: ThemeMode;
  setMode: (mode: ThemeMode) => void;
};

const ThemeContext = createContext<ThemeValue>({ colors: lightColors, isDark: false, mode: 'system', setMode: () => {} });

/** Follows the system colour scheme unless the user picked Light/Dark (persisted in prefs). */
export function AppThemeProvider({ children }: { children: ReactNode }) {
  const system = useColorScheme();
  const [mode, setModeState] = useState<ThemeMode>('system');

  useEffect(() => {
    let alive = true;
    prefsStorage
      .get()
      .then((p) => {
        if (alive && p.theme) setModeState(p.theme);
      })
      .catch(() => {});
    return () => {
      alive = false;
    };
  }, []);

  const setMode = useCallback((next: ThemeMode) => {
    setModeState(next);
    prefsStorage.merge({ theme: next }).catch(() => {});
  }, []);

  const isDark = mode === 'system' ? system === 'dark' : mode === 'dark';
  const value = useMemo<ThemeValue>(() => ({ colors: isDark ? darkColors : lightColors, isDark, mode, setMode }), [isDark, mode, setMode]);
  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

/**
 * Forces light or dark for everything inside it, whatever the user's setting is. Used by the UI-kit screen to show
 * both themes side by side. Do not use it in product screens.
 */
export function ThemeScope({ mode, children }: { mode: 'light' | 'dark'; children: ReactNode }) {
  const isDark = mode === 'dark';
  const value = useMemo<ThemeValue>(
    () => ({ colors: isDark ? darkColors : lightColors, isDark, mode, setMode: () => {} }),
    [isDark, mode],
  );
  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

/** Active colour set. */
export function useTheme(): ColorSet {
  return useContext(ThemeContext).colors;
}

/** Colour set plus isDark and the user's mode override. */
export function useThemeContext(): ThemeValue {
  return useContext(ThemeContext);
}

export function useTrackPalette(code?: string | null): TrackPalette {
  const { colors } = useContext(ThemeContext);
  return useMemo(() => trackPalette(code, colors), [code, colors]);
}

export function useShadow() {
  const { isDark } = useContext(ThemeContext);
  return useMemo(() => makeShadow(isDark), [isDark]);
}
