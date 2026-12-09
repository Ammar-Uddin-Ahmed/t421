import { router } from 'expo-router';
import { Pressable, View } from 'react-native';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { useDirection } from '@/i18n';
import { useTopInset } from '@/hooks/useTopInset';
import { getAppProfile, onDark, useRiwaq, useTheme } from '@/theme';
import { StarPattern } from '@/components/StarPattern';

import { Icon } from './Icon';
import { IconButton } from './IconButton';
import { LightStatusBar } from './LightStatusBar';
import { Text } from './Text';

/**
 * Page header (design v5). Pads the top by the real safe-area inset, so screens that use it hide the native stack header.
 *   Lisan Pro (corporate): a full-bleed deep ink band with the star lattice, a gold ornament eyebrow, a white title (an optional
 *     `highlight` second part in gold) and the subtitle; `children` float in a white card that overlaps the band's lower edge.
 *   Lisan Quran (calm): ivory ground, a centred ornament eyebrow, a centred two-tone title and subtitle; `children` follow below.
 * The `radius`, `skyline` and `overlap` props are kept from older headers so callers keep compiling; they are ignored.
 */
export function CurvedHeader({
  title,
  highlight,
  eyebrow,
  subtitle,
  back = false,
  right,
  children,
}: {
  title: string;
  highlight?: string;
  eyebrow?: string;
  subtitle?: string;
  back?: boolean;
  right?: ReactNode;
  children?: ReactNode;
  radius?: number;
  skyline?: boolean;
  overlap?: number;
}) {
  const { t } = useTranslation();
  const c = useTheme();
  const r = useRiwaq();
  const topInset = useTopInset();
  const brow = eyebrow ?? getAppProfile().name;
  const goBack = () => (router.canGoBack() ? router.back() : router.replace('/'));
  const size = back ? { fontSize: 23, lineHeight: 29 } : { fontSize: 28, lineHeight: 34 };

  if (r.calm) {
    return (
      <View style={{ paddingTop: topInset + 8, paddingBottom: 8, paddingHorizontal: 20, gap: 12 }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', minHeight: 48 }}>
          <View style={{ width: 48 }}>{back ? <IconButton icon="back" round label={t('common.back')} onPress={goBack} /> : null}</View>
          <View style={{ flex: 1, alignItems: 'center' }}>
            <Ornament label={brow} color={c.goldX} rule={r.rule} centred />
          </View>
          <View style={{ minWidth: 48, alignItems: 'flex-end' }}>{right}</View>
        </View>
        <View style={{ alignItems: 'center', gap: 4 }}>
          <Text weight="semibold" align="center" numberOfLines={3} accessibilityRole="header" style={{ ...size, letterSpacing: -0.4 }}>
            {title}
            {highlight ? ' ' : ''}
            {highlight ? (
              <Text weight="semibold" color={r.highlight} style={{ ...size, letterSpacing: -0.4 }}>
                {highlight}
              </Text>
            ) : null}
          </Text>
          {subtitle ? (
            <Text variant="sm" tone="muted" align="center" numberOfLines={3} style={{ maxWidth: 320 }}>
              {subtitle}
            </Text>
          ) : null}
        </View>
        {children}
      </View>
    );
  }

  return (
    <View style={{ paddingBottom: children ? 0 : 12 }}>
      <View style={{ backgroundColor: r.band, paddingTop: topInset + 8, paddingHorizontal: 20, paddingBottom: children ? 52 : 24, overflow: 'hidden' }}>
        <LightStatusBar />
        <StarPattern opacity={0.1} tile={52} />
        <View style={{ flexDirection: 'row', alignItems: 'flex-start', gap: 12, minHeight: 48 }}>
          {back ? <IconButton icon="back" label={t('common.back')} onPress={goBack} /> : null}
          <View style={{ flex: 1, gap: 6, paddingTop: back ? 2 : 4 }}>
            <Ornament label={brow} color={r.highlightOnDark} rule={r.rule} />
            <Text weight="semibold" numberOfLines={3} accessibilityRole="header" color={c.onBrand} style={{ ...size, letterSpacing: -0.4 }}>
              {title}
              {highlight ? ' ' : ''}
              {highlight ? (
                <Text weight="semibold" color={r.highlightOnDark} style={{ ...size, letterSpacing: -0.4 }}>
                  {highlight}
                </Text>
              ) : null}
            </Text>
            {subtitle ? (
              <Text variant="sm" color={onDark.soft} numberOfLines={3}>
                {subtitle}
              </Text>
            ) : null}
          </View>
          {right}
        </View>
      </View>
      {children ? (
        <View style={{ marginTop: -36, marginHorizontal: 20, padding: 16, backgroundColor: c.card, borderRadius: r.radius.card, borderWidth: 1, borderColor: c.line, boxShadow: r.float }}>
          {children}
        </View>
      ) : null}
    </View>
  );
}

/** Eyebrow with a thin gold rule and diamond (`.ornament`); centred form has a rule on both sides. */
function Ornament({ label, color, rule, centred = false }: { label: string; color: string; rule: string; centred?: boolean }) {
  const line = (flip: boolean) => (
    <View style={{ flexDirection: flip ? 'row-reverse' : 'row', alignItems: 'center', gap: 4 }}>
      <View style={{ width: 20, height: 1, backgroundColor: rule }} />
      <View style={{ width: 5, height: 5, transform: [{ rotate: '45deg' }], backgroundColor: rule }} />
    </View>
  );
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, alignSelf: centred ? 'center' : 'flex-start' }}>
      {centred ? line(false) : null}
      <Text variant="cap" color={color} numberOfLines={1} style={{ letterSpacing: 1.4 }}>
        {label}
      </Text>
      {line(true)}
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
