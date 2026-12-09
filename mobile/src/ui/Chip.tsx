import { Pressable, View } from 'react-native';

import { onDark, useTheme } from '@/theme';

import { useReduceTransparency } from './glass';
import { Icon, type IconName } from './Icon';
import { Text } from './Text';

export type ChipTone = 'neutral' | 'teal' | 'gold' | 'flame' | 'em' | 'ind' | 'ok' | 'bad' | 'dim' | 'on' | 'dark';

/**
 * Chip. 30px tall as a label; 44px tall when it is tappable (give it `onPress`). `selected` swaps a tappable chip to the
 * solid teal "on" look. Status chips (ok, bad) should carry an icon or a word, never colour alone.
 */
export function Chip({
  label,
  tone = 'neutral',
  icon,
  onPress,
  selected,
  accessibilityLabel,
  testID,
}: {
  label: string;
  tone?: ChipTone;
  icon?: IconName;
  onPress?: () => void;
  selected?: boolean;
  accessibilityLabel?: string;
  testID?: string;
}) {
  const c = useTheme();
  const reduce = useReduceTransparency();
  const tappable = !!onPress;
  const t: ChipTone = selected ? 'on' : tone;

  const map: Record<ChipTone, { bg: string; fg: string; border?: string }> = {
    neutral: reduce ? { bg: c.card, fg: c.ink, border: c.line } : { bg: c.glassStrong, fg: c.ink, border: c.glassBorder },
    teal: { bg: c.tealT, fg: c.tealX },
    gold: { bg: c.goldT, fg: c.goldX },
    flame: { bg: c.flameT, fg: c.flameX },
    em: { bg: c.emT, fg: c.emX },
    ind: { bg: c.indT, fg: c.indX },
    ok: { bg: c.okT, fg: c.ok },
    bad: { bg: c.badT, fg: c.bad },
    dim: { bg: c.sunk, fg: c.ink2 },
    on: { bg: c.teal, fg: c.onBrand },
    dark: { bg: onDark.glass, fg: c.onBrand, border: onDark.glassBorder },
  };
  const { bg, fg, border } = map[t];

  const body = (
    <View
      style={{
        alignSelf: 'flex-start',
        flexDirection: 'row',
        alignItems: 'center',
        gap: 6,
        minHeight: tappable ? 44 : 30,
        paddingHorizontal: tappable ? 16 : 12,
        borderRadius: 999,
        backgroundColor: bg,
        borderWidth: border ? 1 : 0,
        borderColor: border,
      }}>
      {icon ? <Icon name={icon} size={16} color={fg} /> : null}
      <Text weight="medium" color={fg} style={{ fontSize: tappable ? 14 : 13, lineHeight: 18 }}>
        {label}
      </Text>
    </View>
  );

  if (!tappable) return body;
  return (
    <Pressable
      testID={testID}
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel ?? label}
      accessibilityState={{ selected: !!selected }}
      style={({ pressed }) => ({ alignSelf: 'flex-start', opacity: pressed ? 0.85 : 1 })}>
      {body}
    </Pressable>
  );
}
