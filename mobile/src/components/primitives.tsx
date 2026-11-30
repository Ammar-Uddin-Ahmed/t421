import type { ReactNode } from 'react';
import { Pressable, View, type StyleProp, type ViewStyle } from 'react-native';
import { useTranslation } from 'react-i18next';

import { colors, radius, shadow, space, trackPalette } from '@/theme';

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
  const base: ViewStyle = {
    backgroundColor: colors.white,
    borderRadius: radius.md,
    borderWidth: 1,
    borderColor: colors.sand200,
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
  color = colors.brand700,
  background = colors.brand100,
  icon,
  style,
}: {
  label: string;
  color?: string;
  background?: string;
  icon?: IconName;
  style?: StyleProp<ViewStyle>;
}) {
  return (
    <View
      style={[
        {
          flexDirection: 'row',
          alignItems: 'center',
          gap: 4,
          alignSelf: 'flex-start',
          backgroundColor: background,
          borderRadius: radius.pill,
          paddingHorizontal: 10,
          paddingVertical: 3,
        },
        style,
      ]}>
      {icon ? <Icon name={icon} size={12} color={color} /> : null}
      <Text variant="caption" weight="semibold" color={color}>
        {label}
      </Text>
    </View>
  );
}

/** Pill in the track colour with the ل mark, per the brand spec. */
export function TrackBadge({ code, inverted }: { code?: string | null; inverted?: boolean }) {
  const { t } = useTranslation();
  const p = trackPalette(code);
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
          backgroundColor: inverted ? colors.white : p.main,
          alignItems: 'center',
          justifyContent: 'center',
          borderWidth: code === 'quran' ? 1 : 0,
          borderColor: p.accent,
        }}>
        <Text arabic variant="caption" weight="bold" color={inverted ? p.main : colors.white} style={{ fontSize: 10, lineHeight: 14 }}>
          ل
        </Text>
      </View>
      <Text variant="caption" weight="semibold" color={inverted ? colors.white : p.main}>
        {label}
      </Text>
    </View>
  );
}

export function ProgressBar({ value, color = colors.brand700, height = 6 }: { value: number; color?: string; height?: number }) {
  const pct = Math.max(0, Math.min(100, value));
  return (
    <View
      accessibilityRole="progressbar"
      accessibilityValue={{ min: 0, max: 100, now: pct }}
      style={{ height, borderRadius: radius.pill, backgroundColor: colors.sand200, overflow: 'hidden' }}>
      <View style={{ width: `${pct}%`, height: '100%', borderRadius: radius.pill, backgroundColor: color }} />
    </View>
  );
}

export function Avatar({ label, size = 40, color = colors.brand700, background = colors.brand100 }: { label: string; size?: number; color?: string; background?: string }) {
  return (
    <View
      style={{
        width: size,
        height: size,
        borderRadius: size / 2,
        backgroundColor: background,
        alignItems: 'center',
        justifyContent: 'center',
      }}>
      <Text variant={size >= 56 ? 'title' : 'small'} weight="semibold" color={color}>
        {label}
      </Text>
    </View>
  );
}

export function SectionHeader({ title, action, onAction }: { title: string; action?: string; onAction?: () => void }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: space.sm }}>
      <Text variant="title" weight="bold" color={colors.brand900}>
        {title}
      </Text>
      {action ? (
        <Pressable accessibilityRole="button" onPress={onAction} hitSlop={8} style={{ flexDirection: 'row', alignItems: 'center', gap: 2 }}>
          <Text variant="small" weight="semibold" color={colors.brand700}>
            {action}
          </Text>
          <Icon name="chevron-forward" size={14} color={colors.brand700} directional />
        </Pressable>
      ) : null}
    </View>
  );
}

export function Divider({ style }: { style?: StyleProp<ViewStyle> }) {
  return <View style={[{ height: 1, backgroundColor: colors.sand200 }, style]} />;
}

export function MetaItem({ icon, label, color = colors.textMuted }: { icon: IconName; label: string; color?: string }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
      <Icon name={icon} size={14} color={color} />
      <Text variant="small" color={color}>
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
  iconColor = colors.brand700,
  iconBg = colors.brand100,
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
        <View style={{ width: 36, height: 36, borderRadius: radius.sm, backgroundColor: iconBg, alignItems: 'center', justifyContent: 'center' }}>
          <Icon name={icon} size={18} color={iconColor} />
        </View>
      ) : null}
      <View style={{ flex: 1 }}>
        <Text weight="medium" numberOfLines={2}>
          {title}
        </Text>
        {subtitle ? (
          <Text variant="small" muted numberOfLines={2}>
            {subtitle}
          </Text>
        ) : null}
      </View>
      {trailing}
      {chevron ? <Icon name="chevron-forward" size={18} color={colors.textSubtle} directional /> : null}
    </Pressable>
  );
}

export function Chip({ label, selected, onPress, color = colors.brand700 }: { label: string; selected?: boolean; onPress?: () => void; color?: string }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected: !!selected }}
      onPress={onPress}
      style={{
        paddingHorizontal: space.sm,
        paddingVertical: 6,
        borderRadius: radius.pill,
        borderWidth: 1,
        borderColor: selected ? color : colors.sand200,
        backgroundColor: selected ? color : colors.white,
      }}>
      <Text variant="small" weight="medium" color={selected ? colors.white : colors.text}>
        {label}
      </Text>
    </Pressable>
  );
}
