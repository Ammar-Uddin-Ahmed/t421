import type { ReactNode } from 'react';
import { Pressable, View, type StyleProp, type ViewStyle } from 'react-native';
import { useTranslation } from 'react-i18next';

import { onFill, radius, space, useShadow, useTheme, useTrackPalette } from '@/theme';

import { Icon, type IconName } from './Icon';
import { Text } from './Text';

export function Card({
  children,
  style,
  onPress,
  padded = true,
  accessibilityLabel,
}: {
  children: ReactNode;
  style?: StyleProp<ViewStyle>;
  onPress?: () => void;
  padded?: boolean;
  accessibilityLabel?: string;
}) {
  const colors = useTheme();
  const shadow = useShadow();
  const base: ViewStyle = {
    backgroundColor: colors.surface,
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.line,
    padding: padded ? space.md : 0,
    ...shadow.card,
  };
  if (!onPress) return <View style={[base, style]}>{children}</View>;
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel}
      onPress={onPress}
      style={({ pressed }) => [base, { opacity: pressed ? 0.92 : 1, transform: [{ scale: pressed ? 0.995 : 1 }] }, style]}>
      {children}
    </Pressable>
  );
}

export function Pill({
  label,
  color,
  background,
  icon,
  style,
}: {
  label: string;
  color?: string;
  background?: string;
  icon?: IconName;
  style?: StyleProp<ViewStyle>;
}) {
  const colors = useTheme();
  const fg = color ?? colors.brand;
  return (
    <View
      style={[
        {
          flexDirection: 'row',
          alignItems: 'center',
          gap: 4,
          alignSelf: 'flex-start',
          backgroundColor: background ?? colors.brandSoft,
          borderRadius: radius.pill,
          paddingHorizontal: 10,
          paddingVertical: 3,
        },
        style,
      ]}>
      {icon ? <Icon name={icon} size={12} color={fg} /> : null}
      <Text variant="caption" weight="bold" color={fg}>
        {label}
      </Text>
    </View>
  );
}

/** Pill in the track colour with the ل mark, per the brand spec. */
export function TrackBadge({ code, inverted }: { code?: string | null; inverted?: boolean }) {
  const { t } = useTranslation();
  const p = useTrackPalette(code);
  const colors = useTheme();
  const label = code === 'quran' ? t('tracks.quran') : t('tracks.pro');
  return (
    <View
      style={{
        flexDirection: 'row',
        alignItems: 'center',
        gap: 6,
        alignSelf: 'flex-start',
        backgroundColor: inverted ? 'rgba(255,255,255,0.16)' : p.tint,
        borderRadius: radius.pill,
        paddingStart: 4,
        paddingEnd: 10,
        paddingVertical: 3,
      }}>
      <View
        style={{
          width: 16,
          height: 16,
          borderRadius: 5,
          backgroundColor: inverted ? colors.onBrand : p.main,
          alignItems: 'center',
          justifyContent: 'center',
          borderWidth: code === 'quran' ? 1 : 0,
          borderColor: p.accent,
        }}>
        <Text arabic variant="caption" weight="bold" color={inverted ? p.from : colors.onBrand} style={{ fontSize: 10, lineHeight: 14 }}>
          ل
        </Text>
      </View>
      <Text variant="caption" weight="bold" color={inverted ? colors.onBrand : p.text}>
        {label}
      </Text>
      {code === 'quran' ? null : (
        // Pro is teal like the rest of the Arabic app, so a small gold chip keeps it recognisable.
        <View
          style={{
            backgroundColor: inverted ? colors.gold : colors.goldT,
            borderRadius: radius.pill,
            paddingHorizontal: 6,
            paddingVertical: 1,
          }}>
          <Text variant="caption" weight="bold" color={inverted ? colors.ink : colors.goldX} style={{ fontSize: 10, lineHeight: 13 }}>
            PRO
          </Text>
        </View>
      )}
    </View>
  );
}

export function ProgressBar({ value, color, height = 6, track }: { value: number; color?: string; height?: number; track?: string }) {
  const colors = useTheme();
  const pct = Math.max(0, Math.min(100, value));
  return (
    <View
      accessibilityRole="progressbar"
      accessibilityValue={{ min: 0, max: 100, now: pct }}
      style={{ height, borderRadius: radius.pill, backgroundColor: track ?? colors.surface2, overflow: 'hidden' }}>
      <View style={{ width: `${pct}%`, height: '100%', borderRadius: radius.pill, backgroundColor: color ?? colors.btn }} />
    </View>
  );
}

export function Avatar({ label, size = 40, color, background }: { label: string; size?: number; color?: string; background?: string }) {
  const colors = useTheme();
  return (
    <View
      style={{
        width: size,
        height: size,
        borderRadius: size / 2,
        backgroundColor: background ?? colors.brandSoft,
        alignItems: 'center',
        justifyContent: 'center',
      }}>
      <Text variant={size >= 56 ? 'title' : 'small'} weight="bold" color={color ?? colors.brand}>
        {label}
      </Text>
    </View>
  );
}

export function SectionHeader({ title, action, onAction }: { title: string; action?: string; onAction?: () => void }) {
  const colors = useTheme();
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: space.sm }}>
      <Text variant="title" weight="bold" color={colors.ink}>
        {title}
      </Text>
      {action ? (
        <Pressable accessibilityRole="button" onPress={onAction} hitSlop={8} style={{ flexDirection: 'row', alignItems: 'center', gap: 2 }}>
          <Text variant="small" weight="bold" color={colors.brand}>
            {action}
          </Text>
          <Icon name="chevron-forward" size={14} color={colors.brand} directional />
        </Pressable>
      ) : null}
    </View>
  );
}

export function Divider({ style }: { style?: StyleProp<ViewStyle> }) {
  const colors = useTheme();
  return <View style={[{ height: 1, backgroundColor: colors.line }, style]} />;
}

export function MetaItem({ icon, label, color }: { icon: IconName; label: string; color?: string }) {
  const colors = useTheme();
  const c = color ?? colors.muted;
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
      <Icon name={icon} size={14} color={c} />
      <Text variant="small" color={c}>
        {label}
      </Text>
    </View>
  );
}

export function ListRow({
  icon,
  title,
  subtitle,
  trailing,
  onPress,
  chevron = !!onPress,
  iconColor,
  iconBg,
}: {
  icon?: IconName;
  title: string;
  subtitle?: string;
  trailing?: ReactNode;
  onPress?: () => void;
  chevron?: boolean;
  iconColor?: string;
  iconBg?: string;
}) {
  const colors = useTheme();
  return (
    <Pressable
      disabled={!onPress}
      onPress={onPress}
      accessibilityRole={onPress ? 'button' : undefined}
      style={({ pressed }) => ({
        flexDirection: 'row',
        alignItems: 'center',
        gap: space.sm,
        paddingVertical: space.sm,
        opacity: pressed ? 0.7 : 1,
      })}>
      {icon ? (
        <View style={{ width: 38, height: 38, borderRadius: 12, backgroundColor: iconBg ?? colors.brandSoft, alignItems: 'center', justifyContent: 'center' }}>
          <Icon name={icon} size={18} color={iconColor ?? colors.brand} />
        </View>
      ) : null}
      <View style={{ flex: 1 }}>
        <Text weight="semibold" numberOfLines={2}>
          {title}
        </Text>
        {subtitle ? (
          <Text variant="small" muted numberOfLines={2}>
            {subtitle}
          </Text>
        ) : null}
      </View>
      {trailing}
      {chevron ? <Icon name="chevron-forward" size={18} color={colors.subtle} directional /> : null}
    </Pressable>
  );
}

export function Chip({ label, selected, onPress, color }: { label: string; selected?: boolean; onPress?: () => void; color?: string }) {
  const colors = useTheme();
  const accent = color ?? colors.btn;
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected: !!selected }}
      onPress={onPress}
      style={{
        paddingHorizontal: space.sm + 2,
        paddingVertical: 7,
        borderRadius: radius.pill,
        borderWidth: 1,
        borderColor: selected ? accent : colors.line,
        backgroundColor: selected ? accent : colors.surface,
      }}>
      <Text variant="small" weight="semibold" color={selected ? colors.onBrand : colors.text}>
        {label}
      </Text>
    </Pressable>
  );
}

/** Decorative glow circles for gradient heroes (stand-in for the eight-point-star pattern). */
export function HeroGlow({ color = onFill }: { color?: string }) {
  return (
    <>
      <View pointerEvents="none" style={{ position: 'absolute', top: -50, end: -40, width: 170, height: 170, borderRadius: 85, backgroundColor: color, opacity: 0.12 }} />
      <View pointerEvents="none" style={{ position: 'absolute', bottom: -60, start: -30, width: 140, height: 140, borderRadius: 70, backgroundColor: color, opacity: 0.07 }} />
    </>
  );
}
