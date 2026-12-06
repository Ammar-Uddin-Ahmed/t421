import { router } from 'expo-router';
import { Pressable, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { StarPattern } from '@/components/StarPattern';
import { useDirection } from '@/i18n';
import { onDark, onFill, useTheme } from '@/theme';

import { Icon } from './Icon';
import { GradientFill } from './Surfaces';
import { Text } from './Text';

/**
 * V3 curved header: teal gradient with the lattice at 7%, bottom corners rounded 30. Title and subtitle on the start side, an optional
 * back button before them (shown when `back` is set) and `right` on the end side. `children` render under the title row (month chip, tabs).
 * Pads the top by the real safe-area inset, so screens that use it hide the native stack header.
 */
export function CurvedHeader({
  title,
  subtitle,
  back = false,
  right,
  children,
  radius = 30,
}: {
  title: string;
  subtitle?: string;
  back?: boolean;
  right?: ReactNode;
  children?: ReactNode;
  radius?: number;
}) {
  const { t } = useTranslation();
  const insets = useSafeAreaInsets();
  return (
    <View style={{ overflow: 'hidden', borderBottomLeftRadius: radius, borderBottomRightRadius: radius, paddingTop: insets.top + 12, paddingBottom: 24, paddingHorizontal: 20 }}>
      <GradientFill id="headGrad" />
      <StarPattern opacity={0.07} />
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 44 }}>
        {back ? (
          <Pressable
            onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))}
            accessibilityRole="button"
            accessibilityLabel={t('common.back')}
            style={{ width: 44, height: 44, borderRadius: 22, backgroundColor: onDark.chip, alignItems: 'center', justifyContent: 'center' }}>
            <Icon name="back" size={22} color={onFill} />
          </Pressable>
        ) : null}
        <View style={{ flex: 1 }}>
          <Text weight="bold" tone="onFill" numberOfLines={2} accessibilityRole="header" style={{ fontSize: 19, lineHeight: 25 }}>
            {title}
          </Text>
          {subtitle ? (
            <Text variant="sm" color={onDark.soft} numberOfLines={2}>
              {subtitle}
            </Text>
          ) : null}
        </View>
        {right}
      </View>
      {children}
    </View>
  );
}

export type JourneyNodeState = 'done' | 'now' | 'open' | 'locked';
export type JourneyNode = { key: string; title: string; state: JourneyNodeState; onPress?: () => void; a11y?: string };

const OFFSETS = [-60, 70, -50, 60];

/**
 * V3 learning-path journey: round 68px lesson nodes in a zig-zag. The current lesson is gold with a START bubble, finished lessons are green with
 * a check, unlocked ones teal, locked ones grey with a lock. The zig-zag mirrors in right-to-left layouts.
 */
export function Journey({ nodes, startLabel }: { nodes: JourneyNode[]; startLabel: string }) {
  const c = useTheme();
  const { isRTL } = useDirection();
  return (
    <View style={{ alignItems: 'center', gap: 26, paddingTop: 34, paddingBottom: 24 }}>
      {nodes.map((n, i) => {
        const look = {
          done: { bg: c.ok, edge: c.ok, fg: c.onBrand, icon: 'check' as const },
          now: { bg: c.gold, edge: c.goldD, fg: c.inkSurface, icon: 'play' as const },
          open: { bg: c.teal, edge: c.tealD, fg: c.onBrand, icon: 'play' as const },
          locked: { bg: c.sunk, edge: c.line2, fg: c.ink2, icon: 'lock' as const },
        }[n.state];
        const dx = OFFSETS[i % OFFSETS.length] * (isRTL ? -1 : 1);
        const disabled = n.state === 'locked' || !n.onPress;
        return (
          <View key={n.key} style={{ alignItems: 'center', transform: [{ translateX: dx }] }}>
            {n.state === 'now' ? (
              <View style={{ position: 'absolute', top: -30, zIndex: 1, backgroundColor: c.card, borderRadius: 12, paddingHorizontal: 12, paddingVertical: 6 }}>
                <Text variant="sm" weight="bold" tone="teal" style={{ fontSize: 12, lineHeight: 16 }}>
                  {startLabel}
                </Text>
              </View>
            ) : null}
            <Pressable
              disabled={disabled}
              onPress={n.onPress}
              accessibilityRole="button"
              accessibilityLabel={n.a11y ?? n.title}
              accessibilityState={{ disabled }}
              style={{ width: 68, height: 68, borderRadius: 34, backgroundColor: look.bg, alignItems: 'center', justifyContent: 'center', borderBottomWidth: 6, borderBottomColor: look.edge }}>
              <Icon name={look.icon} size={26} color={look.fg} />
            </Pressable>
            <Text variant="sm" tone={n.state === 'locked' ? 'muted' : 'ink'} align="center" numberOfLines={2} style={{ maxWidth: 140, marginTop: 8 }}>
              {n.title}
            </Text>
          </View>
        );
      })}
    </View>
  );
}
