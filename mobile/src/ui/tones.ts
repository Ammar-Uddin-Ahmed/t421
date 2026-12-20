import type { ColorSet } from '@/theme';

/** The semantic tones a tinted component can take. Every colour has exactly one job (see theme/tokens.ts). */
export type Tone = 'teal' | 'gold' | 'flame' | 'em' | 'ind' | 'ok' | 'bad' | 'dim';

/** bg = tint, fg = text/icon on that tint (AA), fill = the saturated colour for meters and solid marks. */
export function toneColors(c: ColorSet, tone: Tone): { bg: string; fg: string; fill: string } {
  switch (tone) {
    case 'gold':
      return { bg: c.goldT, fg: c.goldX, fill: c.gold };
    case 'flame':
      return { bg: c.flameT, fg: c.flameX, fill: c.flame };
    case 'em':
      return { bg: c.emT, fg: c.emX, fill: c.em };
    case 'ind':
      return { bg: c.indT, fg: c.indX, fill: c.ind };
    case 'ok':
      return { bg: c.okT, fg: c.ok, fill: c.ok };
    case 'bad':
      return { bg: c.badT, fg: c.bad, fill: c.bad };
    case 'dim':
      return { bg: c.sunk, fg: c.ink2, fill: c.ink2 };
    case 'teal':
    default:
      return { bg: c.tealT, fg: c.tealX, fill: c.teal };
  }
}
