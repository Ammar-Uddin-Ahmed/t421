import { View } from 'react-native';
import Svg, { Circle } from 'react-native-svg';
import type { ReactNode } from 'react';

import { useDirection } from '@/i18n';
import { onDark, useTheme } from '@/theme';

import { toneColors, type Tone } from './tones';

export type MeterTone = Exclude<Tone, 'ok' | 'bad' | 'dim'> | 'dark';

/** 8px progress bar. `dark` is for use on teal, emerald or ink panels; `onPanel` keeps the tone's fill on a translucent track (v2 `.meter.gold.dark`). */
export function Meter({ value, tone = 'teal', label, onPanel = false }: { value: number; tone?: MeterTone; label?: string; onPanel?: boolean }) {
  const c = useTheme();
  const pct = Math.max(0, Math.min(100, value));
  const fill = tone === 'dark' ? c.onBrand : toneColors(c, tone).fill;
  return (
    <View
      accessible
      accessibilityRole="progressbar"
      accessibilityLabel={label}
      accessibilityValue={{ min: 0, max: 100, now: Math.round(pct) }}
      style={{ height: 8, borderRadius: 99, backgroundColor: tone === 'dark' || onPanel ? onDark.track : c.track, overflow: 'hidden' }}>
      <View style={{ width: `${pct}%`, height: '100%', borderRadius: 99, backgroundColor: fill }} />
    </View>
  );
}

/**
 * Progress ring drawn with stroke-dasharray (React Native has no conic gradient). It starts at the top and fills clockwise,
 * and counter-clockwise in right-to-left layouts (mirrored). The centre takes any content.
 */
export function ProgressRing({
  value,
  size = 84,
  stroke = 8,
  tone = 'gold',
  onPanel = false,
  label,
  children,
}: {
  value: number;
  size?: number;
  stroke?: number;
  tone?: MeterTone;
  /** Track drawn translucent, for a ring sitting on a teal, emerald or ink hero panel. */
  onPanel?: boolean;
  label?: string;
  children?: ReactNode;
}) {
  const c = useTheme();
  const { isRTL } = useDirection();
  const pct = Math.max(0, Math.min(100, value));
  const r = (size - stroke) / 2;
  const circ = 2 * Math.PI * r;
  const fill = tone === 'dark' ? c.onBrand : toneColors(c, tone).fill;
  return (
    <View
      accessible
      accessibilityRole="progressbar"
      accessibilityLabel={label}
      accessibilityValue={{ min: 0, max: 100, now: Math.round(pct) }}
      style={{ width: size, height: size, alignItems: 'center', justifyContent: 'center' }}>
      <View style={{ position: 'absolute', width: size, height: size, transform: isRTL ? [{ scaleX: -1 }] : undefined }}>
      <Svg width={size} height={size} style={{ transform: [{ rotate: '-90deg' }] }}>
        <Circle cx={size / 2} cy={size / 2} r={r} stroke={tone === 'dark' || onPanel ? onDark.track : c.track} strokeWidth={stroke} fill="none" />
        <Circle
          cx={size / 2}
          cy={size / 2}
          r={r}
          stroke={fill}
          strokeWidth={stroke}
          strokeLinecap="round"
          strokeDasharray={`${(circ * pct) / 100} ${circ}`}
          fill="none"
        />
      </Svg>
      </View>
      {children}
    </View>
  );
}
