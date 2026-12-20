/**
 * Lisan theme module. Values come from ./tokens (design v2). Legacy colour names (brand700, sand50, white ...)
 * are kept as aliases so screens that have not been migrated yet keep working; they are removed at the end of the
 * v2 work (see docs/design-v2/PROGRESS.md).
 */
import type { TextStyle } from 'react-native';

import { lightTokens, radii } from './tokens';
import { colors, shadow } from './palette';

export * from './tokens';

export * from './palette';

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


export type FontWeightName = 'regular' | 'medium' | 'semibold' | 'bold';

/** Inter for Latin interface text (design V4), IBM Plex Sans Arabic for Arabic interface text (Inter has no Arabic glyphs). Amiri for Quran text and fully vowelled examples only. */
const uiFamilies: Record<FontWeightName, string> = {
  regular: 'Inter_400Regular',
  medium: 'Inter_500Medium',
  semibold: 'Inter_600SemiBold',
  bold: 'Inter_700Bold',
};

const arabicUiFamilies: Record<FontWeightName, string> = {
  regular: 'IBMPlexSansArabic_400Regular',
  medium: 'IBMPlexSansArabic_500Medium',
  semibold: 'IBMPlexSansArabic_600SemiBold',
  bold: 'IBMPlexSansArabic_700Bold',
};

const quranFamilies = { regular: 'Amiri_400Regular', bold: 'Amiri_700Bold' } as const;

let fontsAvailable = true;
/** Called by the root layout when Google Fonts fail to load, so we fall back to the system font. */
export function setFontsAvailable(value: boolean) {
  fontsAvailable = value;
}

/** Pass `arabic` for Arabic interface text so it uses IBM Plex Sans Arabic. */
export function fontFamily(weight: FontWeightName, arabic?: boolean): string | undefined {
  if (!fontsAvailable) return undefined;
  return arabic ? arabicUiFamilies[weight] : uiFamilies[weight];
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
    fontSize: (scale.size + bump) * 0.88,
    lineHeight: (arabic ? scale.arLine : scale.line) * 0.88,
    fontFamily: fam,
    // Only needed when the system font is used; custom families encode weight.
    fontWeight: fam ? undefined : weight === 'bold' ? '700' : weight === 'semibold' ? '600' : weight === 'medium' ? '500' : '400',
    // Tight tracking for Latin headings only; never letter-space Arabic.
    letterSpacing: !arabic && (variant === 'h1' || variant === 'h2' || variant === 'h3') ? -0.4 : undefined,
  };
}

export const theme = { colors, space, radius, shadow, typeScale };
export default theme;

export { AppThemeProvider, useTheme, useTrackPalette, useShadow, useAppAccent } from './ThemeProvider';
export { getAppProfile, type AppProfile, type AppVariant } from './appProfile';
export { alpha, mix, riwaq, useRiwaq, type Riwaq, type RiwaqStyle } from './riwaq';
