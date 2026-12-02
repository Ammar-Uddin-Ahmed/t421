/**
 * Lisan design tokens (docs/02-brand-and-design-system.md).
 * Web and mobile share the same token names so designers and engineers speak one language.
 */
import type { TextStyle } from 'react-native';

export type ColorSet = {
  // legacy names (semantic mapping)
  brand900: string; // ink: headlines
  brand700: string; // brand: text / icons / links
  brand500: string;
  brand100: string; // brandSoft
  sand50: string; // bg
  sand100: string; // surface2
  sand200: string; // line
  white: string; // surface
  text: string;
  textMuted: string;
  textSubtle: string;
  success: string;
  successTint: string;
  warning: string;
  warningTint: string;
  danger: string;
  dangerTint: string;
  overlay: string;
  // new semantic names
  bg: string;
  surface: string;
  surface2: string;
  line: string;
  ink: string;
  muted: string;
  subtle: string;
  brand: string;
  btn: string; // primary button background (white text)
  brandSoft: string;
  onBrand: string; // always white
  gold: string;
  goldSoft: string;
  pro: string;
  proText: string;
  proSoft: string;
  quran: string;
  quranText: string;
  quranSoft: string;
  shadowColor: string;
};

const common = { onBrand: '#FFFFFF', quran: '#0F7B5F' };

export const lightColors: ColorSet = {
  ...common,
  bg: '#F7F3EA',
  surface: '#FFFFFF',
  surface2: '#F1EBDF',
  line: '#E5DCCB',
  ink: '#0F1D26',
  text: '#0F1D26',
  muted: '#58656E',
  subtle: '#87929A',
  brand: '#0E5E6F',
  btn: '#0E5E6F',
  brandSoft: '#DCEFF2',
  pro: '#3346A8',
  proText: '#3346A8',
  proSoft: '#E4E8FB',
  quranText: '#0B604A',
  quranSoft: '#DDF3EA',
  gold: '#C8963E',
  goldSoft: '#F6ECD9',
  success: '#1E8E4E',
  successTint: '#E3F4EA',
  warning: '#B86F08',
  warningTint: '#FBF0DC',
  danger: '#C2362F',
  dangerTint: '#FBE6E4',
  overlay: 'rgba(11, 39, 51, 0.45)',
  shadowColor: '11, 39, 51',
  brand900: '#0F1D26',
  brand700: '#0E5E6F',
  brand500: '#1A8A9E',
  brand100: '#DCEFF2',
  sand50: '#F7F3EA',
  sand100: '#F1EBDF',
  sand200: '#E5DCCB',
  white: '#FFFFFF',
  textMuted: '#58656E',
  textSubtle: '#87929A',
};

export const darkColors: ColorSet = {
  ...common,
  bg: '#0B161D',
  surface: '#112029',
  surface2: '#182B36',
  line: '#233A47',
  ink: '#E9F0F2',
  text: '#E9F0F2',
  muted: '#9BACB4',
  subtle: '#71838D',
  brand: '#5CC4D6',
  btn: '#137487',
  brandSoft: '#0F2F38',
  pro: '#4457C4',
  proText: '#A9B3F6',
  proSoft: '#1A2150',
  quranText: '#63D6B0',
  quranSoft: '#0E2F27',
  gold: '#D9A94E',
  goldSoft: '#33290F',
  success: '#4CC57E',
  successTint: '#10291C',
  warning: '#E6A23C',
  warningTint: '#33250A',
  danger: '#EF6A62',
  dangerTint: '#3A1714',
  overlay: 'rgba(0, 0, 0, 0.6)',
  shadowColor: '0, 0, 0',
  brand900: '#E9F0F2',
  brand700: '#5CC4D6',
  brand500: '#5CC4D6',
  brand100: '#0F2F38',
  sand50: '#0B161D',
  sand100: '#182B36',
  sand200: '#233A47',
  white: '#112029',
  textMuted: '#9BACB4',
  textSubtle: '#71838D',
};

/** Default (light) set for non-React callers. Components should use `useTheme()`. */
export const colors = lightColors;

export type TrackCode = 'pro' | 'quran';

export type TrackPalette = {
  code: TrackCode;
  main: string; // accent fill (buttons, badges)
  text: string; // accent used as text/icon on surfaces
  tint: string; // background tint
  deep: string; // hero background (gradient mid)
  from: string; // gradient start
  to: string; // gradient end
  accent: string; // secondary ornament
  onMain: string;
};

export function trackPalette(code?: string | null, c: ColorSet = lightColors): TrackPalette {
  if (code === 'quran') {
    return { code: 'quran', main: c.quran, text: c.quranText, tint: c.quranSoft, deep: '#0A4F3E', from: '#0F7B5F', to: '#082B27', accent: c.gold, onMain: '#FFFFFF' };
  }
  return { code: 'pro', main: c.pro, text: c.proText, tint: c.proSoft, deep: '#1C2766', from: '#3346A8', to: '#0B2733', accent: '#8C9BE8', onMain: '#FFFFFF' };
}

export const gold = '#C8963E';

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
  sm: 12, // inputs, buttons
  md: 20, // cards
  lg: 26, // hero panels
  pill: 9999,
} as const;

/** Soft shadows; deeper in dark mode. */
export function makeShadow(isDark: boolean) {
  const rgb = isDark ? '0, 0, 0' : '11, 39, 51';
  return {
    card: { boxShadow: `0px 1px 2px rgba(${rgb}, ${isDark ? 0.3 : 0.06}), 0px 4px 14px rgba(${rgb}, ${isDark ? 0.25 : 0.05})` },
    raised: { boxShadow: `0px 10px 28px rgba(${rgb}, ${isDark ? 0.45 : 0.14})` },
  } as const;
}
export const shadow = makeShadow(false);

export type FontWeightName = 'regular' | 'medium' | 'semibold' | 'bold';

const latinFamilies: Record<FontWeightName, string> = {
  regular: 'Inter_400Regular',
  medium: 'Inter_500Medium',
  semibold: 'Inter_600SemiBold',
  bold: 'Inter_700Bold',
};

const arabicFamilies: Record<FontWeightName, string> = {
  regular: 'IBMPlexSansArabic_400Regular',
  medium: 'IBMPlexSansArabic_500Medium',
  semibold: 'IBMPlexSansArabic_600SemiBold',
  bold: 'IBMPlexSansArabic_700Bold',
};

let fontsAvailable = true;
/** Called by the root layout when Google Fonts fail to load, so we fall back to the system font. */
export function setFontsAvailable(value: boolean) {
  fontsAvailable = value;
}

export function fontFamily(weight: FontWeightName, arabic: boolean): string | undefined {
  if (!fontsAvailable) return undefined;
  return (arabic ? arabicFamilies : latinFamilies)[weight];
}

/** Type scale in px (0.75 … 3 rem). Arabic body is set one step larger with taller line-height. */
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
