/**
 * Design v5 "Riwaq" (mobile). Mirrors the v5 block at the end of backend/resources/css/app.css: warm ivory pages, a bronze-to-gold
 * action colour with dark ink text (never white on gold), two-tone headings, arch (mihrab) frames, thin gold ornament rules and
 * elevated white cards. No new brand hex values: every colour here is an existing token, the app accent from app.config.js, or a mix
 * of one of those with white or transparent.
 *
 * The two single-track apps get their own personality, not only their own accent:
 *   Lisan Pro (and the combined app)  "corporate": deep ink hero bands, start-aligned headings, squarer cards and buttons.
 *   Lisan Quran                       "calm": ivory hero with an emerald arch, centred headings, soft round cards and pill buttons.
 */
import { getAppProfile, type AppVariant } from './appProfile';
import { lightTokens as t, onFill } from './tokens';

export type RiwaqStyle = 'corporate' | 'calm';

function toRgb(hex: string): [number, number, number] {
  const h = hex.replace('#', '');
  const n = parseInt(h.length === 3 ? h.split('').map((x) => x + x).join('') : h, 16);
  return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

/** `a` mixed with `b`; `weight` is the share of `a` (0..1), like CSS color-mix(in srgb, a weight%, b). */
export function mix(a: string, b: string, weight: number): string {
  const x = toRgb(a);
  const y = toRgb(b);
  const out = x.map((v, i) => Math.round(v * weight + y[i] * (1 - weight)));
  return `#${out.map((v) => v.toString(16).padStart(2, '0')).join('')}`;
}

/** A token colour with transparency, as rgba(). */
export function alpha(hex: string, a: number): string {
  const [r, g, b] = toRgb(hex);
  return `rgba(${r}, ${g}, ${b}, ${a})`;
}

export type Riwaq = {
  variant: AppVariant;
  style: RiwaqStyle;
  calm: boolean;
  /** Heading and hero alignment. */
  align: 'start' | 'center';
  /** App accent (Lisan Pro #3A5A50, Lisan Quran #187A56) and its family. White text passes on accent and deep. */
  accent: string;
  accentDeep: string;
  accentTint: string;
  accentInk: string;
  /** Hero band behind the top of Home and page headers: ink for Lisan Pro, the accent arch colour for Lisan Quran. */
  band: string;
  /** Gold action gradient (top to bottom), its pressed base and the dark ink text on it. */
  goldFrom: string;
  goldTo: string;
  goldEdge: string;
  goldInk: string;
  /** Second part of a two-tone heading on light ground (deep gold) and on a dark band (gold). */
  highlight: string;
  highlightOnDark: string;
  /** Hairline ornament rule colour, and the inset gold frame used on arches and hero panels. */
  rule: string;
  frame: string;
  /** Soft section washes. */
  washAccent: string;
  washGold: string;
  /** Elevated card shadow (`.card-lift`) and a stronger one for floating cards that overlap a hero. */
  lift: string;
  float: string;
  radius: { card: number; hero: number; button: number; field: number; tile: number };
};

function build(): Riwaq {
  const profile = getAppProfile();
  const calm = profile.variant === 'quran';
  const ink = toRgb(t.ink).join(', ');
  const accent = profile.accent;
  return {
    variant: profile.variant,
    style: calm ? 'calm' : 'corporate',
    calm,
    align: calm ? 'center' : 'start',
    accent,
    accentDeep: calm ? t.liveD : t.inkSurface,
    accentTint: calm ? t.emT : t.tealT,
    accentInk: calm ? t.emX : t.tealX,
    band: calm ? accent : t.inkSurface,
    goldFrom: mix(t.gold, onFill, 0.62),
    goldTo: t.gold,
    goldEdge: t.goldD,
    goldInk: t.ink,
    highlight: t.goldD,
    highlightOnDark: t.gold,
    rule: alpha(t.gold, 0.7),
    frame: alpha(t.gold, 0.55),
    washAccent: mix(calm ? t.emT : t.tealT, t.paper, 0.7),
    washGold: mix(t.goldT, t.paper, 0.8),
    lift: `0px 1px 2px rgba(${ink}, 0.04), 0px 18px 40px -24px rgba(${ink}, 0.25)`,
    float: `0px 2px 4px rgba(${ink}, 0.06), 0px 24px 48px -20px rgba(${ink}, 0.35)`,
    radius: calm ? { card: 26, hero: 32, button: 999, field: 18, tile: 20 } : { card: 16, hero: 20, button: 12, field: 12, tile: 12 },
  };
}

const RIWAQ = build();

/** The v5 look of the running app (fixed per build: the variant comes from app.config.js). */
export function useRiwaq(): Riwaq {
  return RIWAQ;
}

/** Non-hook access for style helpers. */
export const riwaq = RIWAQ;
