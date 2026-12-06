/**
 * Lisan design v2 tokens: the single source of colour, shape and type values for the app.
 * Light values are copied from docs/lisan-design-v2/reference/lisan2.css and must not be edited here
 * without changing the design. Nothing outside src/theme should contain a hex value.
 *
 * Every colour has exactly one job:
 *   teal   primary actions, selected state, hero panels      gold   points, rewards, the microphone
 *   flame  streaks only                                      em     Quran track only
 *   ind    AI and experts only                               ok/bad correct / incorrect
 * The -t colours are tints (backgrounds). The -x colours are text on those tints. -d is the 3px "press" base.
 */

export type V2Tokens = {
  /** V3: live-class green (white text 5.3:1; the design's #1f8a63 gave 4.3:1). New names only, v2 values unchanged. */
  live: string;
  liveD: string;
  liveT: string;
  ink: string; // text, dark surfaces
  ink2: string; // secondary text (lightest allowed text colour on paper or white)
  paper: string; // page background
  card: string; // cards
  sunk: string; // recessed areas, segmented control track
  line: string; // borders
  line2: string; // strong borders
  track: string; // progress track
  teal: string;
  tealD: string;
  tealT: string;
  tealT2: string;
  tealX: string;
  gold: string;
  goldD: string;
  goldT: string;
  goldX: string;
  flame: string;
  flameT: string;
  flameX: string;
  em: string;
  emD: string;
  emT: string;
  emX: string;
  ind: string;
  indT: string;
  indX: string;
  ok: string;
  okT: string;
  bad: string;
  badT: string;
  /** A dark surface for hero panels and the web sidebar: `ink` in light, a deeper surface in dark (where `ink` is the light text colour). */
  inkSurface: string;
  /** Border colours for correct / incorrect answer options. */
  okLine: string;
  badLine: string;
  /** Base block of the leaderboard podium (ranks 2 and 3 sit on tints, rank 1 on gold). */
  podium: string;
  /** Teal when used as text or an icon on `paper` / `card` (links, "See all"). Equals `teal` in light. */
  tealInk: string;
  /** Kids mode ground and chunky shadow. */
  kidsGround: string;
  kidsShadow: string;
  /** Quran reader ground. */
  quranGround: string;
  /** Scrim behind sheets and modals. */
  overlay: string;
  /** RGB triplet used for soft shadows. */
  shadowRgb: string;
};

export const lightTokens: V2Tokens = {
  live: '#187A56',
  liveD: '#0F5A3F',
  liveT: '#E0F2EA',
  ink: '#0E2A33',
  ink2: '#4B5B62',
  paper: '#F8F5EF',
  card: '#FFFFFF',
  sunk: '#F2EDE4',
  line: '#E7E0D4',
  line2: '#D6CCBA',
  track: '#ECE6DB',
  teal: '#0E5E6F',
  tealD: '#0A4552',
  tealT: '#E4F0F1',
  tealT2: '#C6E0E4',
  tealX: '#0B4E5C',
  gold: '#C8963E',
  goldD: '#9A6F24',
  goldT: '#F7EEDB',
  goldX: '#77510F',
  flame: '#C2410C',
  flameT: '#FCEBE1',
  flameX: '#9A3412',
  em: '#0F7B5F',
  emD: '#0B5E48',
  emT: '#E2F2EA',
  emX: '#0A5743',
  ind: '#3B4BB0',
  indT: '#E9ECFA',
  indX: '#2F3C93',
  ok: '#17794A',
  okT: '#E3F3E9',
  bad: '#B4361A',
  badT: '#FBE8E1',
  inkSurface: '#0E2A33',
  okLine: '#A9D8BC',
  badLine: '#EDB9A8',
  podium: '#E6DED0',
  tealInk: '#0E5E6F',
  kidsGround: '#FFF4DD',
  kidsShadow: '#EFD9A8',
  quranGround: '#FBF8EF',
  overlay: 'rgba(14, 42, 51, 0.45)',
  shadowRgb: '14, 42, 51',
};

/**
 * NOT IN DESIGN. The v2 design has no dark palette. These values are derived from the light tokens
 * (same hue per role, inverted lightness, text-on-fill pairs kept at WCAG AA) and are shown next to
 * the light values on the UI-kit screen for review. Change them freely once the design supplies dark values.
 */
export const darkTokens: V2Tokens = {
  live: '#187A56',
  liveD: '#0F5A3F',
  liveT: '#0E2F27',
  ink: '#E9F0F2',
  ink2: '#9FB0B7',
  paper: '#0B1A20',
  card: '#12262E',
  sunk: '#0E2027',
  line: '#24404A',
  line2: '#33525D',
  track: '#1D343D',
  teal: '#137487',
  tealD: '#0E5E6F',
  tealT: '#0F2F38',
  tealT2: '#14414C',
  tealX: '#8ED6E3',
  gold: '#D9A94E',
  goldD: '#A97420',
  goldT: '#33290F',
  goldX: '#F0D28F',
  flame: '#E8602C',
  flameT: '#3A1D10',
  flameX: '#FF9D6E',
  em: '#0F7B5F',
  emD: '#0A5743',
  emT: '#0E2F27',
  emX: '#63D6B0',
  ind: '#4457C4',
  indT: '#1A2150',
  indX: '#A9B3F6',
  ok: '#4CC57E',
  okT: '#10291C',
  bad: '#EF6A62',
  badT: '#3A1714',
  inkSurface: '#08141A',
  okLine: '#2C6B47',
  badLine: '#7A3A2A',
  podium: '#1D343D',
  tealInk: '#5CC4D6',
  kidsGround: '#2A2315',
  kidsShadow: '#3D3320',
  quranGround: '#0E1F1B',
  overlay: 'rgba(0, 0, 0, 0.6)',
  shadowRgb: '0, 0, 0',
};

/** White. Text on every filled colour above. */
export const onFill = '#FFFFFF';

/** Translucent whites used on dark and coloured panels (clear buttons, dark chips, dark meters, sidebar links). */
export const onDark = {
  border: 'rgba(255, 255, 255, 0.4)',
  chip: 'rgba(255, 255, 255, 0.14)',
  track: 'rgba(255, 255, 255, 0.2)',
  text2: '#BCCDD3',
  soft: '#E4F0F1',
} as const;

/** Radius: 12 small controls and inputs, 14 buttons (16 large), 20 cards, 24 to 28 hero panels, 26 to 32 kids tiles, 999 chips. */
export const radii = {
  input: 12,
  button: 14,
  buttonLg: 16,
  card: 20,
  panel: 28,
  kids: 28,
  pill: 9999,
} as const;

/** Spacing steps the design uses. */
export const spacingSteps = [4, 6, 8, 10, 12, 14, 16, 20, 24, 28, 32, 40, 48, 56, 64, 88] as const;

/** Layout constants. Use real safe-area insets for the top and bottom; these are the design's own sizes. */
export const layout = {
  sidePadding: 20,
  tabBarHeight: 88,
  micButton: 60,
  touchTarget: 44,
  press: 3, // px of solid "press" base under learner primary buttons
} as const;

/**
 * Type scale. size / lineHeight are in px. Arabic keeps the same sizes (Readex Pro was drawn for Latin and
 * Arabic together) and never takes letter-spacing.
 * Body is 15 on the web and 16 on mobile; the smallest text anywhere is 11 (tab bar labels).
 */
export const typeStyles = {
  display: { size: 60, line: 63, weight: 'semibold', tracking: -0.03 },
  h1: { size: 30, line: 34.5, weight: 'semibold', tracking: -0.02 },
  h2: { size: 22, line: 27.5, weight: 'semibold', tracking: -0.01 },
  h3: { size: 17, line: 22, weight: 'semibold', tracking: 0 },
  lead: { size: 19, line: 29.5, weight: 'regular', tracking: 0 },
  body: { size: 16, line: 25.6, weight: 'regular', tracking: 0 },
  sm: { size: 13.5, line: 19.5, weight: 'regular', tracking: 0 },
  cap: { size: 12, line: 16, weight: 'semibold', tracking: 0.06 },
  kpi: { size: 32, line: 35, weight: 'semibold', tracking: -0.02 },
  tab: { size: 11, line: 14, weight: 'medium', tracking: 0 },
} as const;

/** Payment-brand marks (checkout). These are the schemes' own colours, not Lisan tokens, so they live here and nowhere else. */
export const paymentBrands = {
  mada: '#1D9A5B',
  visa: '#1A1F71',
  mastercard: '#EB001B',
  applepay: '#000000',
} as const;
