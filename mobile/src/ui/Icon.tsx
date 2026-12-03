import { Platform } from 'react-native';
import Svg, { Circle, Path, Rect } from 'react-native-svg';

import { useDirection } from '@/i18n';
import { useTheme } from '@/theme';

import { DIRECTIONAL_ICONS, ICONS, type IconName, type IconShape } from './icons';

export type { IconName } from './icons';

/**
 * v2 icon: 24px grid, 1.75 stroke, round caps and joins. Back, chevron, send and logout flip in right-to-left layouts;
 * play, mic and search never do. Pass `label` for an icon that stands alone; otherwise it is hidden from screen readers.
 */
export function Icon({
  name,
  size = 24,
  color,
  strokeWidth = 1.75,
  label,
}: {
  name: IconName;
  size?: number;
  color?: string;
  strokeWidth?: number;
  label?: string;
}) {
  const c = useTheme();
  const { isRTL } = useDirection();
  const tint = color ?? c.ink;
  const flip = isRTL && DIRECTIONAL_ICONS.includes(name);
  const shapes: readonly IconShape[] = ICONS[name];
  // `importantForAccessibility` is native-only; on web the DOM needs aria-hidden instead (otherwise React warns).
  const hidden: object = Platform.OS === 'web' ? { 'aria-hidden': true } : { accessibilityElementsHidden: true, importantForAccessibility: 'no-hide-descendants' };
  const a11y: object = label ? { accessible: true, accessibilityRole: 'image', accessibilityLabel: label } : hidden;

  return (
    <Svg
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      stroke={tint}
      strokeWidth={strokeWidth}
      strokeLinecap="round"
      strokeLinejoin="round"
      style={flip ? { transform: [{ scaleX: -1 }] } : undefined}
      {...a11y}>
      {shapes.map((s, i) => {
        if (s.t === 'path') return <Path key={i} d={s.d} fill={s.fill ? tint : 'none'} />;
        if (s.t === 'rect') return <Rect key={i} x={s.x} y={s.y} width={s.w} height={s.h} rx={s.rx} />;
        return <Circle key={i} cx={s.cx} cy={s.cy} r={s.r} strokeDasharray={s.dash} fill={s.fill ? tint : 'none'} />;
      })}
    </Svg>
  );
}
