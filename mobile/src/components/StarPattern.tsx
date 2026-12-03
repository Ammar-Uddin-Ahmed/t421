import { useId } from 'react';
import { Platform, StyleSheet } from 'react-native';
import Svg, { Defs, G, Path, Pattern, Rect } from 'react-native-svg';

import { onFill } from '@/theme';

/**
 * Eight-point star lattice (design v2): the logo star, outlined, tiled every 48px on mobile.
 * White 1px stroke at 10 to 13% opacity. Use only on teal, emerald and ink hero panels.
 * Fill the parent with it: the parent needs `overflow: 'hidden'` and the pattern sits behind the content.
 */
export function StarPattern({ opacity = 0.12, tile = 48 }: { opacity?: number; tile?: number }) {
  const id = `star-${useId().replace(/[^a-zA-Z0-9]/g, '')}`;
  const scale = tile / 40;
  // Decorative. `importantForAccessibility` is native-only; web needs aria-hidden (otherwise React warns).
  const hidden: object = Platform.OS === 'web' ? { 'aria-hidden': true } : { accessibilityElementsHidden: true, importantForAccessibility: 'no-hide-descendants' };

  return (
    <Svg style={StyleSheet.absoluteFill} pointerEvents="none" {...hidden}>
      <Defs>
        <Pattern id={id} width={tile} height={tile} patternUnits="userSpaceOnUse">
          <G scale={scale} opacity={opacity}>
            <Path d="M8 8h24v24H8z" fill="none" stroke={onFill} strokeWidth={1 / scale} />
            <Path d="M20 3l17 17-17 17L3 20z" fill="none" stroke={onFill} strokeWidth={1 / scale} />
          </G>
        </Pattern>
      </Defs>
      <Rect width="100%" height="100%" fill={`url(#${id})`} />
    </Svg>
  );
}
