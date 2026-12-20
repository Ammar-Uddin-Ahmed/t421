import { StyleSheet, Text as RNText, type TextProps, type TextStyle } from 'react-native';

import { useDirection } from '@/i18n';
import { fontFamily, quranFontFamily, typeStyles, useTheme, type FontWeightName } from '@/theme';

/** Global type shrink (Nusuk-style compact text). Also caps OS font scaling so large system fonts cannot blow layouts up. */
const TYPE_SCALE = 0.88;
const MAX_FONT_SCALE = 1.1;

export type TextTone = 'ink' | 'muted' | 'teal' | 'gold' | 'em' | 'ind' | 'ok' | 'bad' | 'onFill';

export type UiTextProps = TextProps & {
  /** display, h1, h2, h3, lead, body, sm, cap, kpi or tab (see typeStyles in the theme). */
  variant?: keyof typeof typeStyles;
  weight?: FontWeightName;
  /** Text colours that pass AA on paper, card and on their matching tint. `muted` (ink2) is the lightest allowed. */
  tone?: TextTone;
  /** Escape hatch for text on a coloured fill. Prefer `tone`. */
  color?: string;
  align?: 'start' | 'center' | 'end';
  /** Quran text or a fully vowelled example sentence: set in Amiri with extra line height. Never use for interface text. */
  quran?: boolean;
  /** Mark a string that is Arabic inside an English screen (disables letter-spacing and uppercase). */
  arabic?: boolean;
};

/** v2 text. Inter for Latin, IBM Plex Sans Arabic for Arabic; Arabic never takes letter-spacing or uppercase. */
export function Text({ variant = 'body', weight, tone = 'ink', color, align, quran, arabic, style, ...rest }: UiTextProps) {
  const c = useTheme();
  const { isRTL, arabicScript } = useDirection();
  const spec = typeStyles[variant];
  const w: FontWeightName = weight ?? spec.weight;
  const latin = !(arabic ?? arabicScript) && !quran;

  const tones: Record<TextTone, string> = {
    ink: c.ink,
    muted: c.ink2,
    teal: c.tealX,
    gold: c.goldX,
    em: c.emX,
    ind: c.indX,
    ok: c.ok,
    bad: c.bad,
    onFill: c.onBrand,
  };

  const family = quran ? quranFontFamily(w === 'bold' || w === 'semibold' ? 'bold' : 'regular') : fontFamily(w, !latin);
  const base: TextStyle = {
    color: color ?? tones[tone],
    fontFamily: family,
    // Only needed when the system font is used; custom families encode their own weight.
    fontWeight: family ? undefined : w === 'bold' ? '700' : w === 'semibold' ? '600' : w === 'medium' ? '500' : '400',
    fontSize: spec.size * TYPE_SCALE,
    lineHeight: (quran ? spec.size * 2.1 : spec.line) * TYPE_SCALE,
    letterSpacing: latin && spec.tracking !== 0 ? spec.tracking * spec.size * TYPE_SCALE : undefined,
    textTransform: variant === 'cap' && latin ? 'uppercase' : undefined,
    textAlign: align === 'center' ? 'center' : align === 'end' ? (isRTL ? 'left' : 'right') : undefined,
    writingDirection: quran ? 'rtl' : undefined,
    fontVariant: variant === 'kpi' ? ['tabular-nums'] : undefined,
  };
  const flat = StyleSheet.flatten(style) as TextStyle | undefined;
  const scaled: TextStyle | undefined =
    flat && (flat.fontSize || flat.lineHeight)
      ? { ...flat, fontSize: flat.fontSize ? flat.fontSize * TYPE_SCALE : undefined, lineHeight: flat.lineHeight ? flat.lineHeight * TYPE_SCALE : undefined }
      : flat;
  return <RNText maxFontSizeMultiplier={MAX_FONT_SCALE} {...rest} style={[base, scaled]} />;
}
