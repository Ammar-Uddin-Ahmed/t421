/**
 * Lisan theme module. Values come from ./tokens (design v2). Legacy colour names (brand700, sand50, white ...)
 * are kept as aliases so screens that have not been migrated yet keep working; they are removed at the end of the
 * v2 work (see docs/design-v2/PROGRESS.md).
 */
import type { TextStyle } from 'react-native';

import { darkTokens, lightTokens, onFill, radii, type V2Tokens } from './tokens';

export * from './tokens';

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

export const lightColors: ColorSet = buildColors(lightTokens);
/** Dark values are NOT IN DESIGN: derived in ./tokens, pending review. */
export const darkColors: ColorSet = buildColors(darkTokens);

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

export const gold = lightTokens.gold;

/** 4-pt grid: 4, 8, 12, 16, 24, 32, 48, 64 */
export const space = {
  xxs: 4,
  xs: 8,
  sm: 12,
  md: 16,
  lg: 24,
  xl: 32,
  xxl: 48,
  xxxl: 64,
} as const;

export const radius = {
  sm: radii.input, // inputs, small controls
  md: radii.card, // cards
  lg: radii.panel, // hero panels
  pill: radii.pill,
} as const;

/** Soft shadows; deeper in dark mode. v2 prefers borders to blur shadows, so use sparingly. */
export function makeShadow(isDark: boolean) {
  const rgb = isDark ? darkTokens.shadowRgb : lightTokens.shadowRgb;
  return {
    card: { boxShadow: `0px 1px 2px rgba(${rgb}, ${isDark ? 0.3 : 0.06}), 0px 4px 14px rgba(${rgb}, ${isDark ? 0.25 : 0.05})` },
    raised: { boxShadow: `0px 10px 28px rgba(${rgb}, ${isDark ? 0.45 : 0.14})` },
  } as const;
}
export const shadow = makeShadow(false);

export type FontWeightName = 'regular' | 'medium' | 'semibold' | 'bold';

/** Readex Pro for all interface text, Latin and Arabic. Amiri for Quran text and fully vowelled examples only. */
const uiFamilies: Record<FontWeightName, string> = {
  regular: 'ReadexPro_400Regular',
  medium: 'ReadexPro_500Medium',
  semibold: 'ReadexPro_600SemiBold',
  bold: 'ReadexPro_700Bold',
};

const quranFamilies = { regular: 'Amiri_400Regular', bold: 'Amiri_700Bold' } as const;

let fontsAvailable = true;
/** Called by the root layout when Google Fonts fail to load, so we fall back to the system font. */
export function setFontsAvailable(value: boolean) {
  fontsAvailable = value;
}

/** `arabic` is kept for existing callers; Readex Pro covers both scripts. */
export function fontFamily(weight: FontWeightName, _arabic?: boolean): string | undefined {
  if (!fontsAvailable) return undefined;
  return uiFamilies[weight];
}

/** Amiri, for Quran text and fully vowelled example sentences only. Never use it for interface text. */
export function quranFontFamily(weight: 'regular' | 'bold' = 'regular'): string | undefined {
  if (!fontsAvailable) return undefined;
  return quranFamilies[weight];
}

/** Legacy type scale (px) still used by screens that have not been migrated. v2 sizes are `typeStyles` in ./tokens. */
export const typeScale = {
  caption: { size: 12, line: 16, arLine: 20 },
  small: { size: 14, line: 20, arLine: 24 },
  body: { size: 16, line: 24, arLine: 28 },
  bodyLg: { size: 18, line: 28, arLine: 32 },
  title: { size: 20, line: 28, arLine: 34 },
  h3: { size: 24, line: 32, arLine: 38 },
  h2: { size: 30, line: 36, arLine: 44 },
  h1: { size: 36, line: 42, arLine: 52 },
} as const;

export type TypeVariant = keyof typeof typeScale;

export function textStyle(variant: TypeVariant, weight: FontWeightName, arabic: boolean): TextStyle {
  const scale = typeScale[variant];
  // Arabic body copy sits one step larger (brand rule); headings keep their size.
  const bump = arabic && (variant === 'body' || variant === 'small' || variant === 'caption') ? 1 : 0;
  const fam = fontFamily(weight, arabic);
  return {
    fontSize: scale.size + bump,
    lineHeight: arabic ? scale.arLine : scale.line,
    fontFamily: fam,
    // Only needed when the system font is used; custom families encode weight.
    fontWeight: fam ? undefined : weight === 'bold' ? '700' : weight === 'semibold' ? '600' : weight === 'medium' ? '500' : '400',
    // Tight tracking for Latin headings only; never letter-space Arabic.
    letterSpacing: !arabic && (variant === 'h1' || variant === 'h2' || variant === 'h3') ? -0.4 : undefined,
  };
}

export const theme = { colors, space, radius, shadow, typeScale };
export default theme;

export { AppThemeProvider, useTheme, useThemeContext, useTrackPalette, useShadow, type ThemeMode } from './ThemeProvider';
