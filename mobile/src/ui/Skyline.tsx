import Svg, { Path } from 'react-native-svg';

import { useTheme } from '@/theme';

import { Fill } from './Fill';

/**
 * Decorative mosque skyline (design V4) drawn along the bottom of a hero panel. Hidden from accessibility.
 * The parent needs `overflow: 'hidden'`. Path data is the `#mq` symbol of the V4 showcase (400 x 120 box).
 * The Svg gets measured pixel sizes (see Fill) because "100%" widths do not stretch reliably on every platform.
 */
export function Skyline({ opacity = 0.35, height = 96 }: { opacity?: number; height?: number }) {
  const c = useTheme();
  return (
    <Fill style={{ position: 'absolute', start: 0, end: 0, bottom: 0, height, opacity }}>
      {(w, h) => (
        <Svg width={w} height={h} viewBox="0 0 400 120" preserveAspectRatio="xMidYMax slice">
          <Path d="M0 120V96h400v24z" fill={c.skyline} />
          <Path d="M40 96a38 38 0 0 1 76 0z" fill={c.skyline} />
          <Path d="M142 96V28l8-22 8 22v68z" fill={c.skyline} />
          <Path d="M182 96a58 58 0 0 1 116 0z" fill={c.skyline} />
          <Path d="M238 40v-18" stroke={c.skyline} strokeWidth={3} fill="none" />
          <Path d="M318 96a26 26 0 0 1 52 0z" fill={c.skyline} />
          <Path d="M372 96V40l7-18 7 18v56z" fill={c.skyline} />
        </Svg>
      )}
    </Fill>
  );
}
