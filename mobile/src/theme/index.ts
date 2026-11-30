/**
 * Lisan design tokens (docs/02-brand-and-design-system.md).
 * Web and mobile share the same token names so designers and engineers speak one language.
 */
import type { TextStyle } from 'react-native';

export const colors = {
  brand900: '#0B2733', // Ink: headlines, dark surfaces
  brand700: '#0E5E6F', // Lisan Teal: primary actions, links, focus
  brand500: '#1A8A9E', // hover / highlights
  brand100: '#DCEFF2', // tinted backgrounds, selected rows
  sand50: '#FAF7F2', // page background (Paper)
  sand100: '#F4EFE6',
  sand200: '#EDE6DA', // borders, dividers
  white: '#FFFFFF',
  text: '#14212B',
  textMuted: '#5B6770',
  textSubtle: '#8A949B',
  success: '#1E8E4E',
  successTint: '#E3F4EA',
  warning: '#C27C0E',
  warningTint: '#FBF0DC',
  danger: '#C2362F',
  dangerTint: '#FBE6E4',
  overlay: 'rgba(11, 39, 51, 0.45)',
} as const;

export type TrackCode = 'pro' | 'quran';

export type TrackPalette = {
  code: TrackCode;
  main: string; // accent (buttons, badges)
  tint: string; // background tint
  deep: string; // hero background
  accent: string; // secondary ornament
  onMain: string;
};

export const tracks: Record<TrackCode, TrackPalette> = {
  pro: {
    code: 'pro',
    main: '#3346A8', // pro-600
    tint: '#E4E8FB', // pro-100
    deep: '#1F2C73',
    accent: '#8C9BE8',
    onMain: '#FFFFFF',
  },
  quran: {
    code: 'quran',
    main: '#0F7B5F', // quran-600
    tint: '#DDF3EA', // quran-100
    deep: '#0A4F3E',
    accent: '#C8963E', // gold-500
    onMain: '#FFFFFF',
  },
};

export function trackPalette(code?: string | null): TrackPalette {
  return code === 'quran' ? tracks.quran : tracks.pro;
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
  sm: 8, // inputs, buttons
  md: 14, // cards
  lg: 24, // hero panels
  pill: 9999,
} as const;

/** Prefer borders to heavy shadows; `card` is the brand's shadow-sm. */
export const shadow = {
  card: { boxShadow: '0px 1px 2px rgba(11, 39, 51, 0.06), 0px 2px 8px rgba(11, 39, 51, 0.04)' },
  raised: { boxShadow: '0px 8px 24px rgba(11, 39, 51, 0.12)' },
} as const;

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

export const theme = { colors, tracks, space, radius, shadow, typeScale };
export default theme;
