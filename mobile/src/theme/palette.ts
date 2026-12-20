/**
 * Colour sets and track palettes. Kept in their own file (not index.ts) so ThemeProvider can import them without a
 * circular import: index.ts re-exports ThemeProvider, and ThemeProvider needs these values at module load.
 */
import { getAppProfile } from './appProfile';
import { lightTokens, onFill, type V2Tokens } from './tokens';

type LegacyColors = {
  // legacy names (aliases)
  brand900: string;
  brand700: string;
  brand500: string;
  brand100: string;
  sand50: string;
  sand100: string;
  sand200: string;
  white: string;
  text: string;
  textMuted: string;
  textSubtle: string;
  success: string;
  successTint: string;
  warning: string;
  warningTint: string;
  danger: string;
  dangerTint: string;
  // semantic names
  bg: string;
  surface: string;
  surface2: string;
  muted: string;
  subtle: string;
  brand: string; // teal as text / icon on surfaces
  btn: string; // primary button background (white text)
  brandSoft: string;
  onBrand: string; // always white
  goldSoft: string;
  pro: string;
  proText: string;
  proSoft: string;
  quran: string;
  quranText: string;
  quranSoft: string;
  shadowColor: string;
};

export type ColorSet = V2Tokens & LegacyColors;

function buildColors(t: V2Tokens): ColorSet {
  return {
    ...t,
    // legacy aliases
    brand900: t.ink,
    brand700: t.tealInk,
    brand500: t.tealT2,
    brand100: t.tealT,
    sand50: t.paper,
    sand100: t.sunk,
    sand200: t.line,
    white: t.card,
    text: t.ink,
    textMuted: t.ink2,
    textSubtle: t.ink2,
    success: t.ok,
    successTint: t.okT,
    warning: t.goldD,
    warningTint: t.goldT,
    danger: t.bad,
    dangerTint: t.badT,
    // semantic names
    bg: t.paper,
    surface: t.card,
    surface2: t.sunk,
    muted: t.ink2,
    subtle: t.ink2,
    brand: t.tealInk,
    btn: t.teal,
    brandSoft: t.tealT,
    onBrand: onFill,
    goldSoft: t.goldT,
    // Lisan Pro is teal like the rest of the Arabic app; indigo (`ind`) is only for AI and experts.
    pro: t.teal,
    proText: t.tealX,
    proSoft: t.tealT,
    quran: t.em,
    quranText: t.emX,
    quranSoft: t.emT,
    shadowColor: t.shadowRgb,
  };
}

/**
 * Design v5: each single-track app carries its own accent through every "teal" use (primary buttons, selected states, links), the way
 * the web sites do with --accent. Only existing values are used: Lisan Pro takes its app accent (app.config.js), Lisan Quran the
 * emerald family. The combined app keeps the plain tokens.
 */
function variantTokens(t: V2Tokens): V2Tokens {
  const { variant, accent } = getAppProfile();
  if (variant === 'quran') {
    return { ...t, teal: accent, tealD: t.liveD, tealT: t.emT, tealX: t.emX, tealInk: accent, heroFrom: accent, heroTo: t.liveD, inkSurface: t.inkSurface };
  }
  if (variant === 'pro') {
    return { ...t, teal: accent, tealInk: accent, heroFrom: accent, heroTo: t.inkSurface };
  }
  return t;
}

export const lightColors: ColorSet = buildColors(variantTokens(lightTokens));

/** Default (light) set for non-React callers. Components should use `useTheme()`. */
export const colors = lightColors;

export type TrackCode = 'pro' | 'quran';

export type TrackPalette = {
  code: TrackCode;
  main: string; // accent fill (buttons, badges)
  text: string; // accent used as text/icon on surfaces
  tint: string; // background tint
  deep: string; // hero panel background
  from: string; // gradient start
  to: string; // gradient end
  accent: string; // secondary ornament
  onMain: string;
};

export function trackPalette(code?: string | null, c: ColorSet = lightColors): TrackPalette {
  if (code === 'quran') {
    return { code: 'quran', main: c.em, text: c.emX, tint: c.emT, deep: c.em, from: c.em, to: c.emD, accent: c.gold, onMain: onFill };
  }
  return { code: 'pro', main: c.teal, text: c.tealX, tint: c.tealT, deep: c.teal, from: c.teal, to: c.tealD, accent: c.tealT2, onMain: onFill };
}

/** Soft shadows. v2 prefers borders to blur shadows, so use sparingly. */
export function makeShadow() {
  const rgb = lightTokens.shadowRgb;
  return {
    card: { boxShadow: `0px 1px 2px rgba(${rgb}, 0.06), 0px 4px 14px rgba(${rgb}, 0.05)` },
    raised: { boxShadow: `0px 10px 28px rgba(${rgb}, 0.14)` },
  } as const;
}
export const shadow = makeShadow();
