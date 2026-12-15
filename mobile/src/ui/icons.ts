/**
 * Lisan v2 icon set. 24px grid, 1.75 stroke, round caps and joins.
 * The first group is copied from docs/lisan-design-v2/reference (all 24x24 icons used by the design);
 * the second group is extra icons for existing features, drawn in the same style. Web mirror: resources/views/components/ui/icon.blade.php.
 * Generated once from one list so the two platforms cannot drift; edit both files together.
 */
export type IconShape =
  | { t: 'path'; d: string; fill?: boolean }
  | { t: 'rect'; x: number; y: number; w: number; h: number; rx?: number }
  | { t: 'circle'; cx: number; cy: number; r: number; dash?: string; fill?: boolean };

export const ICONS = {
  flame: [{ t: 'path', d: 'M12 3c1 3 4 4.5 4 9a4 4 0 01-8 0c0-2 1-3 1-5 1 1 2 1.5 3-4z' }],
  star: [{ t: 'path', d: 'M12 3l2.4 5.6 6 .5-4.6 4 1.4 5.9L12 15l-5.2 3 1.4-5.9-4.6-4 6-.5z' }],
  check: [{ t: 'path', d: 'M5 12l4 4 10-10' }],
  home: [{ t: 'path', d: 'M3 11l9-8 9 8v9a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z' }],
  mic: [{ t: 'rect', x: 9, y: 3, w: 6, h: 11, rx: 3 }, { t: 'path', d: 'M5 11a7 7 0 0014 0M12 18v3' }],
  trophy: [{ t: 'path', d: 'M8 21h8M12 17v4M7 4h10v5a5 5 0 01-10 0zM7 6H4v2a3 3 0 003 3M17 6h3v2a3 3 0 01-3 3' }],
  group: [{ t: 'circle', cx: 9, cy: 8, r: 3.5 }, { t: 'path', d: 'M2.5 20a6.5 6.5 0 0113 0M16 4.6a3.5 3.5 0 010 6.8M18 14a6 6 0 013.5 6' }],
  language: [{ t: 'circle', cx: 12, cy: 12, r: 9 }, { t: 'path', d: 'M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18' }],
  building: [{ t: 'path', d: 'M4 20V8l8-5 8 5v12M9 20v-6h6v6' }],
  'circle-half': [{ t: 'circle', cx: 12, cy: 12, r: 8 }, { t: 'path', d: 'M12 4a8 8 0 010 16z', fill: true }],
  'circle-dashed': [{ t: 'circle', cx: 12, cy: 12, r: 8, dash: '3 3' }],
  back: [{ t: 'path', d: 'M15 6l-6 6 6 6' }],
  play: [{ t: 'path', d: 'M8 5v14l11-7z' }],
  chevron: [{ t: 'path', d: 'M9 6l6 6-6 6' }],
  cup: [{ t: 'path', d: 'M8 21h8M12 17v4M7 4h10v5a5 5 0 01-10 0z' }],
  lock: [{ t: 'rect', x: 5, y: 11, w: 14, h: 9, rx: 2 }, { t: 'path', d: 'M8 11V8a4 4 0 018 0v3' }],
  calendar: [{ t: 'rect', x: 3, y: 5, w: 18, h: 16, rx: 3 }, { t: 'path', d: 'M3 10h18M8 3v4M16 3v4' }],
  user: [{ t: 'circle', cx: 12, cy: 8, r: 4 }, { t: 'path', d: 'M4 21a8 8 0 0116 0' }],
  x: [{ t: 'path', d: 'M6 6l12 12M18 6L6 18' }],
  'shield-check': [{ t: 'path', d: 'M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z' }, { t: 'path', d: 'M8.5 12l2.5 2.5 4.5-5' }],
  speaker: [{ t: 'path', d: 'M5 9v6h4l5 4V5L9 9z' }, { t: 'path', d: 'M17 8c2 2 2 6 0 8' }],
  gauge: [{ t: 'path', d: 'M4 18a8 8 0 1116 0' }, { t: 'path', d: 'M12 18l-4-4' }],
  bulb: [{ t: 'path', d: 'M9 18h6M10 21h4M12 3a6 6 0 00-3.5 11c.7.6 1 1.3 1 2h5c0-.7.3-1.4 1-2A6 6 0 0012 3z' }],
  'chevron-down': [{ t: 'path', d: 'M6 9l6 6 6-6' }],
  minus: [{ t: 'path', d: 'M5 12h14' }],
  plus: [{ t: 'path', d: 'M12 5v14M5 12h14' }],
  eye: [{ t: 'path', d: 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z' }, { t: 'circle', cx: 12, cy: 12, r: 3 }],
  'eye-off': [{ t: 'path', d: 'M3 3l18 18M10 6.2A9 9 0 0121 12a9 9 0 01-2.4 3.4M6.5 7A9 9 0 003 12a9 9 0 009 6 9 9 0 003-.5' }],
  info: [{ t: 'circle', cx: 12, cy: 12, r: 9 }, { t: 'path', d: 'M12 8v5M12 16h.01' }],
  filter: [{ t: 'path', d: 'M3 5h18l-7 8v6l-4 2v-8z' }],
  'star-fill': [{ t: 'path', d: 'M12 3l2.4 5.6 6 .5-4.6 4 1.4 5.9L12 15l-5.2 3 1.4-5.9-4.6-4 6-.5z', fill: true }],
  'play-fill': [{ t: 'path', d: 'M8 5v14l11-7z', fill: true }],
  grid: [{ t: 'rect', x: 4, y: 4, w: 7, h: 7, rx: 2 }, { t: 'rect', x: 13, y: 4, w: 7, h: 7, rx: 2 }, { t: 'rect', x: 4, y: 13, w: 7, h: 7, rx: 2 }, { t: 'rect', x: 13, y: 13, w: 7, h: 7, rx: 2 }],
  bookmark: [{ t: 'path', d: 'M6 4h12v17l-6-4-6 4z' }],
  'bookmark-fill': [{ t: 'path', d: 'M6 4h12v17l-6-4-6 4z', fill: true }],
  quote: [{ t: 'path', d: 'M10 7H6.5A2.5 2.5 0 004 9.5V13h5v5H4M20 7h-3.5A2.5 2.5 0 0014 9.5V13h5v5h-5' }],
  external: [{ t: 'path', d: 'M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5' }],
  alert: [{ t: 'path', d: 'M12 3.5l9.5 16.5h-19z' }, { t: 'path', d: 'M12 10v4.5M12 17.5h.01' }],
  share: [{ t: 'circle', cx: 6, cy: 12, r: 2.5 }, { t: 'circle', cx: 18, cy: 6, r: 2.5 }, { t: 'circle', cx: 18, cy: 18, r: 2.5 }, { t: 'path', d: 'M8.2 10.9l7.6-3.8M8.2 13.1l7.6 3.8' }],
  sort: [{ t: 'path', d: 'M7 4v16M4 7l3-3 3 3M17 20V4M14 17l3 3 3-3' }],
  chat: [{ t: 'path', d: 'M5 5h14v12H9l-4 4z' }],
  download: [{ t: 'path', d: 'M12 3v12m0 0l-4-4m4 4l4-4M5 19h14' }],
  'chat-round': [{ t: 'path', d: 'M21 12a8 8 0 01-11.5 7.2L4 20l1.2-4.6A8 8 0 1121 12z' }],
  shield: [{ t: 'path', d: 'M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z' }],
  waveform: [{ t: 'path', d: 'M4 12h1M7 9v6M10 6v12M13 9v6M16 7v10M19 11v2' }],
  message: [{ t: 'path', d: 'M5 4h14v14H9l-4 3z' }],
  dashboard: [{ t: 'rect', x: 3, y: 3, w: 7, h: 9, rx: 2 }, { t: 'rect', x: 14, y: 3, w: 7, h: 5, rx: 2 }, { t: 'rect', x: 14, y: 12, w: 7, h: 9, rx: 2 }, { t: 'rect', x: 3, y: 16, w: 7, h: 5, rx: 2 }],
  clipboard: [{ t: 'path', d: 'M5 4h14v16H5zM9 9h6M9 13h6' }],
  person: [{ t: 'circle', cx: 9, cy: 8, r: 3.5 }, { t: 'path', d: 'M2.5 20a6.5 6.5 0 0113 0' }],
  chart: [{ t: 'path', d: 'M4 20V10M10 20V4M16 20v-8M22 20H2' }],
  award: [{ t: 'circle', cx: 12, cy: 9, r: 6 }, { t: 'path', d: 'M8.5 14L7 22l5-3 5 3-1.5-8' }],
  upload: [{ t: 'path', d: 'M12 15V3m0 0L8 7m4-4l4 4M5 13v6h14v-6' }],
  settings: [{ t: 'circle', cx: 12, cy: 12, r: 3 }, { t: 'path', d: 'M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2' }],
  // extras (not in the reference, same style)
  search: [{ t: 'circle', cx: 11, cy: 11, r: 6.5 }, { t: 'path', d: 'M20 20l-4.2-4.2' }],
  send: [{ t: 'path', d: 'M4 12l16-8-6 16-3-7z' }],
  menu: [{ t: 'path', d: 'M4 7h16M4 12h16M4 17h16' }],
  receipt: [{ t: 'path', d: 'M6 3h12v18l-3-2-3 2-3-2-3 2z' }, { t: 'path', d: 'M9 8h6M9 12h6' }],
  video: [{ t: 'rect', x: 3, y: 6, w: 12, h: 12, rx: 2 }, { t: 'path', d: 'M15 10l6-3v10l-6-3' }],
  file: [{ t: 'path', d: 'M7 3h7l5 5v13H7z' }, { t: 'path', d: 'M14 3v5h5' }],
  book: [{ t: 'path', d: 'M4 5c3-1 6-1 8 1 2-2 5-2 8-1v13c-3-1-6-1-8 1-2-2-5-2-8-1z' }, { t: 'path', d: 'M12 6v13' }],
  briefcase: [{ t: 'rect', x: 3, y: 7, w: 18, h: 13, rx: 2 }, { t: 'path', d: 'M9 7V5h6v2M3 13h18' }],
  card: [{ t: 'rect', x: 3, y: 6, w: 18, h: 12, rx: 2 }, { t: 'path', d: 'M3 10h18' }],
  refresh: [{ t: 'path', d: 'M20 11a8 8 0 00-14-4M4 4v4h4M4 13a8 8 0 0014 4M20 20v-4h-4' }],
  logout: [{ t: 'path', d: 'M10 5H5v14h5M15 8l4 4-4 4M9 12h10' }],
  moon: [{ t: 'path', d: 'M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z' }],
  sun: [{ t: 'circle', cx: 12, cy: 12, r: 4 }, { t: 'path', d: 'M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4' }],
  bell: [{ t: 'path', d: 'M6 16v-5a6 6 0 1112 0v5l2 2H4zM10 20h4' }],
  pause: [{ t: 'path', d: 'M8 5v14M16 5v14' }],
  'mic-off': [{ t: 'rect', x: 9, y: 3, w: 6, h: 11, rx: 3 }, { t: 'path', d: 'M5 11a7 7 0 0014 0M12 18v3M3 3l18 18' }],
} as const satisfies Record<string, readonly IconShape[]>;

export type IconName = keyof typeof ICONS;

/** Icons that point somewhere and flip in right-to-left layouts. Play, mic and search never flip. */
export const DIRECTIONAL_ICONS: readonly IconName[] = ['back', 'chevron', 'send', 'logout'];
