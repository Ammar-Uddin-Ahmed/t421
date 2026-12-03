import { Text as RNText, View } from 'react-native';
import Svg, { Path } from 'react-native-svg';

import { fontFamily, useTheme } from '@/theme';

export type LogoMarkVariant = 'teal' | 'em' | 'gold' | 'light';

/**
 * Lisan logo mark (design v2): a filled eight-point star with a centred ل.
 * `teal` is the Arabic app, `em` the Quran track, `gold` is for rewards, `light` sits on dark or teal panels.
 */
export function LogoMark({ size = 38, variant = 'teal' }: { size?: number; variant?: LogoMarkVariant }) {
  const c = useTheme();
  const fill = variant === 'em' ? c.em : variant === 'gold' ? c.gold : variant === 'light' ? c.onBrand : c.teal;
  const glyph = variant === 'gold' ? c.ink : variant === 'light' ? c.teal : c.onBrand;

  return (
    <View
      accessible
      accessibilityRole="image"
      accessibilityLabel="Lisan"
      style={{ width: size, height: size, alignItems: 'center', justifyContent: 'center' }}>
      <Svg width={size} height={size} viewBox="0 0 40 40" style={{ position: 'absolute' }}>
        <Path d="M8 8h24v24H8z" fill={fill} />
        <Path d="M20 3l17 17-17 17L3 20z" fill={fill} />
      </Svg>
      <RNText
        // The glyph is a letter, not UI text: it stays out of the screen-reader tree and does not scale with the system font size.
        accessible={false}
        allowFontScaling={false}
        style={{
          color: glyph,
          fontFamily: fontFamily('semibold'),
          fontWeight: fontFamily('semibold') ? undefined : '600',
          fontSize: size * 0.5,
          lineHeight: size * 0.5 * 1.3,
          marginTop: -size * 0.05,
          includeFontPadding: false,
        }}>
        ل
      </RNText>
    </View>
  );
}
