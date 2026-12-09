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
  /** V4 hero gradient stops (white text on both passes 4.65:1 in light) and the skyline silhouette colour drawn on a hero. */
  heroFrom: string;
  heroTo: string;
  skyline: string;
  /** Glassmorphism: translucent fills, light edge and outline for glass surfaces, plus three blob colours for the ambient layer behind screens (alpha is baked in). */
  glass: string;
  glassStrong: string;
  glassBorder: string;
  glassEdge: string;
  blobA: string;
  blobB: string;
  blobC: string;
  /** Peak opacity of the ambient blobs. Light 0.5 keeps secondary text at 5.0:1 on glass; dark must stay at or below 0.18 (ink2 4.5:1 on glass over the strongest blob). */
  blobOpacity: number;
};

export const lightTokens: V2Tokens = {
  live: '#187A56',
  liveD: '#0F5A3F',
  liveT: '#E0F2EA',
  ink: '#12302A',
  ink2: '#4F6660',
  paper: '#F6F3EB',
  card: '#FFFFFF',
  sunk: '#EFEBDF',
  line: '#E6E1D3',
  line2: '#D9D3C2',
  track: '#E6E1D3',
  teal: '#0B5D4B',
  tealD: '#063F33',
  tealT: '#E3F0EB',
  tealT2: '#CDE3DA',
  tealX: '#063F33',
  gold: '#C9A24B',
  goldD: '#8A6A1F',
  goldT: '#FBF4DF',
  goldX: '#6B4E10',
  flame: '#C2410C',
  flameT: '#FCEBE1',
  flameX: '#9A3412',
  em: '#0F5A44',
  emD: '#08382B',
  emT: '#E1F0E8',
  emX: '#08382B',
  ind: '#3B4BB0',
  indT: '#E9ECFA',
  indX: '#2F3C93',
  ok: '#17794A',
  okT: '#E3F3E9',
  bad: '#B4361A',
  badT: '#FBE8E1',
  inkSurface: '#063F33',
  okLine: '#A9D8BC',
  badLine: '#EDB9A8',
  podium: '#E6DED0',
  tealInk: '#0B5D4B',
  kidsGround: '#FFF4DD',
  kidsShadow: '#EFD9A8',
  quranGround: '#FBF4DF',
  overlay: 'rgba(6, 40, 32, 0.45)',
  shadowRgb: '6, 63, 51',
  heroFrom: '#0B5D4B',
  heroTo: '#063F33',
  skyline: '#052F26',
  glass: 'rgba(255, 255, 255, 0.68)',
  glassStrong: 'rgba(255, 255, 255, 0.84)',
  glassBorder: 'rgba(255, 255, 255, 0.85)',
  glassEdge: 'rgba(11, 93, 75, 0.14)',
  blobA: '#BFD8CD',
  blobB: '#EBD9A4',
  blobC: '#CFE3DC',
  blobOpacity: 0.5,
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
  ink: '#EEF4FA',
  ink2: '#9FB4C8',
  paper: '#08172B',
  card: '#10243F',
  sunk: '#0B1C33',
  line: '#23405F',
  line2: '#2F5073',
  track: '#1B3350',
  teal: '#25B9C9',
  tealD: '#128A9B',
  tealT: '#0E2F40',
  tealT2: '#14414C',
  tealX: '#7FDBE6',
  gold: '#E3B35A',
  goldD: '#B08630',
  goldT: '#3A2F12',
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
  inkSurface: '#050D18',
  okLine: '#2C6B47',
  badLine: '#7A3A2A',
  podium: '#1D343D',
  tealInk: '#5FD0DC',
  kidsGround: '#2A2315',
  kidsShadow: '#3D3320',
  quranGround: '#0E1F1B',
  overlay: 'rgba(0, 0, 0, 0.6)',
  shadowRgb: '0, 0, 0',
  heroFrom: '#12365E',
  heroTo: '#0A2140',
  skyline: '#0A1A30',
  glass: 'rgba(255, 255, 255, 0.07)',
  glassStrong: 'rgba(255, 255, 255, 0.12)',
  glassBorder: 'rgba(255, 255, 255, 0.14)',
  glassEdge: 'rgba(0, 0, 0, 0.35)',
  blobA: '#25B9C9',
  blobB: '#3B4BB0',
  blobC: '#E3B35A',
  blobOpacity: 0.18,
};

/** White. Text on every filled colour above. */
export const onFill = '#FFFFFF';

/** Translucent whites used on dark and coloured panels (clear buttons, dark chips, dark meters, sidebar links). */
export const onDark = {
  border: 'rgba(255, 255, 255, 0.4)',
  chip: 'rgba(255, 255, 255, 0.14)',
  track: 'rgba(255, 255, 255, 0.2)',
  /** Smoked glass for chips and controls drawn on the hero gradient (white text stays above 6:1; a white-tinted glass would not pass). */
  glass: 'rgba(10, 26, 22, 0.28)',
  glassBorder: 'rgba(255, 255, 255, 0.35)',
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
  press: 4, // px of solid "press" base under learner primary buttons (V4)
} as const;

/**
 * Type scale. size / lineHeight are in px. Arabic keeps the same sizes (Inter for Latin, IBM Plex Sans Arabic for Arabic)
 * and never takes letter-spacing.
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
