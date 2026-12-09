import { router } from 'expo-router';
import { Pressable, View } from 'react-native';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { useDirection } from '@/i18n';
import { useTopInset } from '@/hooks/useTopInset';
import { useTheme } from '@/theme';

import { Icon } from './Icon';
import { IconButton } from './IconButton';
import { Text } from './Text';

/**
 * Page header (Redesign v2 `.top`): drawn on the paper ground, no coloured block. An optional 48px back button on the start side, the
 * title (28px semibold, the boards' screen title) with an optional muted subtitle, and `right` on the end side. `children` render under
 * the title row. Pads the top by the real safe-area inset, so screens that use it hide the native stack header.
 * The name and the `radius`, `skyline` and `overlap` props are kept from the older curved header so callers keep compiling; the v2
 * header ignores them (nothing overlaps it any more).
 */
export function CurvedHeader({
  title,
  subtitle,
  back = false,
  right,
  children,
}: {
  title: string;
  subtitle?: string;
  back?: boolean;
  right?: ReactNode;
  children?: ReactNode;
  radius?: number;
  skyline?: boolean;
  overlap?: number;
}) {
  const { t } = useTranslation();
  const topInset = useTopInset();
  return (
    <View style={{ paddingTop: topInset + 12, paddingBottom: 4, paddingHorizontal: 20 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 48 }}>
        {back ? <IconButton icon="back" label={t('common.back')} onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} /> : null}
        <View style={{ flex: 1 }}>
          <Text weight="semibold" numberOfLines={2} accessibilityRole="header" style={{ fontSize: back ? 22 : 28, lineHeight: back ? 28 : 34, letterSpacing: -0.4 }}>
            {title}
          </Text>
          {subtitle ? (
            <Text variant="sm" tone="muted" numberOfLines={2}>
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
          done: { bg: c.ok, edge: c.live, fg: c.onBrand, icon: 'check' as const },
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
              style={{ width: 68, height: 68, borderRadius: 34, backgroundColor: look.bg, alignItems: 'center', justifyContent: 'center', borderBottomWidth: 6, borderBottomColor: look.edge, boxShadow: `inset 0px 2px 0px rgba(255, 255, 255, 0.35), 0px 12px 16px -8px rgba(${c.shadowRgb}, 0.45)` }}>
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
