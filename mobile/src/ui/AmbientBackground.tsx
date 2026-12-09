import { useId } from 'react';
import Svg, { Circle, Defs, RadialGradient, Stop } from 'react-native-svg';

import { useTheme } from '@/theme';

import { Fill } from './Fill';

/**
 * Glassmorphism ambient layer: three large soft colour blobs (radial gradients) behind a screen, so translucent surfaces
 * have something to pick up. Put it as the FIRST child of a screen's root view; scroll content then sits above it.
 * Decorative: hidden from accessibility and ignores touches. Peak opacity comes from the `blobOpacity` token
 * (kept low in dark so text on glass stays at 4.5:1).
 */
export function AmbientBackground() {
  const c = useTheme();
  const uid = useId().replace(/[^a-zA-Z0-9]/g, '');
  const blobs = [
    { id: `ba${uid}`, color: c.blobA, cx: 0.1, cy: 0.06, r: 0.62 },
    { id: `bb${uid}`, color: c.blobB, cx: 0.98, cy: 0.42, r: 0.55 },
    { id: `bc${uid}`, color: c.blobC, cx: 0.2, cy: 0.92, r: 0.7 },
  ];
  return (
    <Fill>
      {(w, h) => {
        const base = Math.max(w, h * 0.6);
        return (
          <Svg width={w} height={h}>
            <Defs>
              {blobs.map((b) => (
                <RadialGradient key={b.id} id={b.id} cx="50%" cy="50%" r="50%">
                  <Stop offset="0" stopColor={b.color} stopOpacity={c.blobOpacity} />
                  <Stop offset="1" stopColor={b.color} stopOpacity={0} />
                </RadialGradient>
              ))}
            </Defs>
            {blobs.map((b) => (
              <Circle key={b.id} cx={b.cx * w} cy={b.cy * h} r={b.r * base} fill={`url(#${b.id})`} />
            ))}
          </Svg>
        );
      }}
    </Fill>
  );
}
