import { Pressable, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { ReactNode } from 'react';

import { layout, useAppAccent, useRiwaq, useTheme } from '@/theme';

import { GoldGradient } from './Button';

import { Chip } from './Chip';
import { Icon, type IconName } from './Icon';
import { Avatar, Card } from './Surfaces';
import { Text } from './Text';

/* ------------------------------------------------------------------------------------------------ Tab bar */

export type TabItem = { key: string; label: string; icon: IconName; badge?: number; mic?: boolean; /** V3: the raised round centre button (Home). Same look as mic but keeps its own icon and tab role. */ center?: boolean };

/**
 * Tab bar (presentational, design v5). Five equal tabs with 24px line icons and 11px labels; a `mic` or `center` item is the raised
 * gold action (bronze-to-gold gradient with dark ink; the app accent with white while its screen is active). Rows mirror in RTL.
 *   Lisan Pro: a white bar docked to the bottom edge, a hairline top border and a short accent indicator above the active tab; the
 *     raised action is a rounded square.
 *   Lisan Quran: a floating white pill with a soft shadow; the active tab sits in an accent-tint capsule; the raised action is round.
 */
export function TabBar({ items, activeKey, onPress }: { items: TabItem[]; activeKey: string; onPress: (key: string) => void }) {
  const c = useTheme();
  const r = useRiwaq();
  const accent = useAppAccent();
  const insets = useSafeAreaInsets();
  const calm = r.calm;
  const tabs = items.map((t) => {
    const on = t.key === activeKey;
    const fg = on ? r.accentInk : c.ink2;
    const raised = t.mic || t.center;
    return (
      <Pressable
        key={t.key}
        onPress={() => onPress(t.key)}
        accessibilityRole="tab"
        accessibilityLabel={t.badge ? `${t.label}, ${t.badge}` : t.label}
        accessibilityState={{ selected: on }}
        style={{ flex: 1, minHeight: 48, alignItems: 'center', gap: 4, paddingTop: calm ? 6 : 4, marginTop: raised ? (calm ? -30 : -24) : 0 }}>
        {!calm && on && !raised ? <View style={{ position: 'absolute', top: -9, width: 28, height: 3, borderRadius: 2, backgroundColor: accent }} /> : null}
        {raised ? (
          <View
            style={{
              width: layout.micButton,
              height: layout.micButton,
              borderRadius: calm ? layout.micButton / 2 : 18,
              backgroundColor: on ? accent : undefined,
              overflow: 'hidden',
              alignItems: 'center',
              justifyContent: 'center',
              boxShadow: `0px 0px 0px 5px ${c.card}, 0px 12px 22px -10px ${r.goldEdge}`,
            }}>
            {on ? null : <GoldGradient radius={calm ? layout.micButton / 2 : 18} />}
            <Icon name={t.mic ? 'mic' : t.icon} size={28} color={on ? c.onBrand : r.goldInk} />
          </View>
        ) : (
          <View
            style={{
              minWidth: calm ? 52 : 24,
              height: calm ? 30 : 24,
              borderRadius: 15,
              alignItems: 'center',
              justifyContent: 'center',
              backgroundColor: calm && on ? r.accentTint : 'transparent',
            }}>
            <Icon name={t.icon} size={24} color={fg} strokeWidth={on ? 2.1 : 1.75} />
            {t.badge ? (
              <View
                style={{
                  position: 'absolute',
                  top: -4,
                  end: calm ? 4 : -8,
                  minWidth: 16,
                  height: 16,
                  borderRadius: 8,
                  paddingHorizontal: 4,
                  backgroundColor: c.bad,
                  alignItems: 'center',
                  justifyContent: 'center',
                }}>
                <Text weight="semibold" tone="onFill" style={{ fontSize: 11, lineHeight: 14 }}>
                  {t.badge > 99 ? '99+' : t.badge}
                </Text>
              </View>
            ) : null}
          </View>
        )}
        <Text variant="tab" weight={on ? 'semibold' : 'medium'} color={fg}>
          {t.label}
        </Text>
      </Pressable>
    );
  });

  if (calm) {
    return (
      <View style={{ backgroundColor: c.paper, paddingHorizontal: 12, paddingBottom: Math.max(insets.bottom, 10), paddingTop: 4 }}>
        <View
          accessibilityRole="tablist"
          style={{
            flexDirection: 'row',
            alignItems: 'flex-start',
            backgroundColor: c.card,
            borderRadius: 30,
            borderWidth: 1,
            borderColor: c.line,
            paddingTop: 6,
            paddingBottom: 8,
            paddingHorizontal: 4,
            boxShadow: r.float,
          }}>
          {tabs}
        </View>
      </View>
    );
  }

  return (
    <View
      accessibilityRole="tablist"
      style={{
        flexDirection: 'row',
        alignItems: 'flex-start',
        backgroundColor: c.card,
        borderTopWidth: 1,
        borderTopColor: c.line,
        paddingTop: 8,
        paddingHorizontal: 6,
        paddingBottom: Math.max(insets.bottom, 10),
      }}>
      {tabs}
    </View>
  );
}

/* -------------------------------------------------------------------------------------------- Data blocks */

/** KPI card: uppercase caption, a 32px tabular number and an optional note. */
export function KpiCard({ label, value, note, noteTone = 'muted' }: { label: string; value: string; note?: string; noteTone?: 'muted' | 'ok' | 'bad' }) {
  return (
    <Card>
      <View style={{ gap: 8 }}>
        <Text variant="cap" tone="muted">
          {label}
        </Text>
        <Text variant="kpi">{value}</Text>
        {note ? (
          <Text variant="sm" tone={noteTone}>
            {note}
          </Text>
        ) : null}
      </View>
    </Card>
  );
}

export type StreakDay = { label: string; initial: string; state: 'done' | 'grace' | 'today' | 'future' };

/**
 * Seven-day streak row, matching the "Streak" card on web-2-learner-dashboard.html. Flame colours are for streaks only.
 *   done   = solid flame disc with a check
 *   grace  = card disc outlined in flame with a shield; its caption is `graceLabel` in flame-x
 *   today  = flame tint with the day letter, ringed (2px card gap, then 2px flame)
 *   future = sunk disc with the day letter
 * State is carried by the icon and the spoken label as well as colour.
 */
export function StreakWeek({ days, graceLabel, todayLabel }: { days: StreakDay[]; graceLabel: string; todayLabel: string }) {
  const c = useTheme();
  return (
    <View style={{ flexDirection: 'row', gap: 6 }}>
      {days.map((d, i) => {
        const done = d.state === 'done';
        const grace = d.state === 'grace';
        const today = d.state === 'today';
        const caption = grace ? graceLabel : today ? todayLabel : d.label;
        return (
          <View key={i} accessible accessibilityLabel={`${d.label}, ${caption}`} style={{ flex: 1, alignItems: 'center', gap: 6 }}>
            <View
              style={{
                width: 32,
                height: 32,
                borderRadius: 16,
                alignItems: 'center',
                justifyContent: 'center',
                backgroundColor: done ? c.flame : grace ? c.card : today ? c.tealT : c.sunk,
                borderWidth: grace ? 2 : 0,
                borderColor: grace ? c.flame : undefined,
              }}>
              {today ? (
                <>
                  <View pointerEvents="none" style={{ position: 'absolute', top: -2, start: -2, end: -2, bottom: -2, borderRadius: 18, borderWidth: 2, borderColor: c.card }} />
                  <View pointerEvents="none" style={{ position: 'absolute', top: -4, start: -4, end: -4, bottom: -4, borderRadius: 20, borderWidth: 2, borderColor: c.teal }} />
                </>
              ) : null}
              {done ? (
                <Icon name="check" size={16} color={c.onBrand} />
              ) : grace ? (
                <Icon name="shield" size={16} color={c.flameX} />
              ) : (
                <Text weight="semibold" color={today ? c.teal : c.ink2} style={{ fontSize: 12, lineHeight: 14 }}>
                  {d.initial}
                </Text>
              )}
            </View>
            <Text variant="cap" color={grace ? c.flameX : today ? c.ink : c.ink2} style={{ fontSize: 11, lineHeight: 14, letterSpacing: 0.2 }}>
              {caption}
            </Text>
          </View>
        );
      })}
    </View>
  );
}

export type PathNode = { key: string; title: string; meta: string; state: 'done' | 'now' | 'locked'; onPress?: () => void };

/** Vertical path timeline: complete, now and locked nodes joined by a line. */
export function PathTimeline({ nodes, nowLabel }: { nodes: PathNode[]; nowLabel: string }) {
  const c = useTheme();
  return (
    <View>
      {nodes.map((n, i) => {
        const last = i === nodes.length - 1;
        const bg = n.state === 'done' ? c.ok : n.state === 'now' ? c.teal : c.sunk;
        const icon: IconName = n.state === 'done' ? 'check' : n.state === 'now' ? 'play-fill' : 'lock';
        const fg = n.state === 'locked' ? c.ink2 : c.onBrand;
        const row = (
          <View style={{ flexDirection: 'row', gap: 14, minHeight: n.state === 'locked' ? 48 : 64 }}>
            <View style={{ width: 48, alignItems: 'center' }}>
              <View
                style={{
                  width: 48,
                  height: 48,
                  borderRadius: 24,
                  backgroundColor: bg,
                  alignItems: 'center',
                  justifyContent: 'center',
                  borderWidth: n.state === 'now' ? 5 : 0,
                  borderColor: c.tealT,
                }}>
                <Icon name={icon} size={n.state === 'now' ? 20 : 22} color={fg} />
              </View>
              {last ? null : <View style={{ flex: 1, width: 3, minHeight: 10, marginTop: n.state === 'now' ? 5 : 0, backgroundColor: n.state === 'done' ? c.ok : c.line2 }} />}
            </View>
            <View style={{ flex: 1, paddingBottom: 12 }}>
              <Text weight="semibold">{n.title}</Text>
              <Text variant="sm" tone="muted">
                {n.meta}
              </Text>
            </View>
            {n.state === 'now' ? <Chip label={nowLabel} tone="teal" /> : null}
          </View>
        );
        return n.onPress && n.state !== 'locked' ? (
          <Pressable key={n.key} onPress={n.onPress} accessibilityRole="button" accessibilityLabel={`${n.title}, ${n.meta}`}>
            {row}
          </Pressable>
        ) : (
          <View key={n.key} accessible accessibilityLabel={`${n.title}, ${n.meta}`}>
            {row}
          </View>
        );
      })}
    </View>
  );
}

/**
 * Chat bubble. Incoming bubbles are white, outgoing teal. Every AI message carries a small "AI" avatar in indigo
 * (AI is always labelled). `arabic` sets the main line at 21px for the learner's language practice.
 */
export function ChatBubble({
  side,
  text,
  translation,
  arabic = false,
  ai = false,
  aiLabel = 'AI',
  meta,
}: {
  side: 'in' | 'out';
  text: string;
  translation?: string;
  arabic?: boolean;
  ai?: boolean;
  aiLabel?: string;
  meta?: ReactNode;
}) {
  const c = useTheme();
  const out = side === 'out';
  return (
    <View style={{ alignSelf: out ? 'flex-end' : 'flex-start', flexDirection: 'row', alignItems: 'flex-end', gap: 8, maxWidth: '92%' }}>
      {ai && !out ? (
        <View accessible accessibilityLabel={aiLabel} style={{ width: 32, height: 32, borderRadius: 16, backgroundColor: c.indT, alignItems: 'center', justifyContent: 'center' }}>
          <Text weight="semibold" tone="ind" style={{ fontSize: 11, lineHeight: 14 }}>
            AI
          </Text>
        </View>
      ) : null}
      <View
        style={{
          maxWidth: 262,
          paddingVertical: 12,
          paddingHorizontal: 14,
          borderRadius: 20,
          borderBottomStartRadius: out ? 20 : 6,
          borderBottomEndRadius: out ? 6 : 20,
          backgroundColor: out ? c.teal : c.card,
          borderWidth: out ? 0 : 1,
          borderColor: c.line,
        }}>
        <Text
          arabic={arabic}
          weight={arabic ? 'medium' : 'regular'}
          color={out ? c.onBrand : c.ink}
          style={arabic ? { fontSize: 21, lineHeight: 32.5 } : undefined}>
          {text}
        </Text>
        {translation ? (
          <Text variant="sm" color={out ? c.tealT : c.ink2} style={{ marginTop: 2 }}>
            {translation}
          </Text>
        ) : null}
        {meta}
      </View>
    </View>
  );
}

export type PodiumEntry = { rank: 1 | 2 | 3; initials: string; name: string; me?: boolean };

/** Podium for the top three, drawn in the order 2, 1, 3. Names are already shortened ("Sara A."). */
export function Podium({ entries, topLabel, youLabel }: { entries: PodiumEntry[]; topLabel: string; youLabel: string }) {
  const c = useTheme();
  const byRank = (r: 1 | 2 | 3) => entries.find((e) => e.rank === r);
  const order: (1 | 2 | 3)[] = [2, 1, 3];
  return (
    <View style={{ flexDirection: 'row', alignItems: 'flex-end', gap: 10, paddingTop: 4 }}>
      {order.map((r) => {
        const e = byRank(r);
        if (!e) return <View key={r} style={{ flex: 1 }} />;
        const first = r === 1;
        // v2 podium: 1st on solid gold (dark ink), 2nd on the podium base, 3rd on the gold tint. Heights 60 / 44 / 32.
        const block = first ? { h: 60, bg: c.gold, fs: 24, fg: c.inkSurface } : r === 2 ? { h: 44, bg: c.podium, fs: 20, fg: c.ink } : { h: 32, bg: c.goldT, fs: 20, fg: c.goldX };
        return (
          <View key={r} accessible accessibilityLabel={`${r}, ${e.me ? youLabel : e.name}`} style={{ flex: 1, alignItems: 'center', gap: 6 }}>
            {first ? <Chip label={topLabel} tone="gold" /> : null}
            <Avatar initials={e.initials} size={first ? 'l' : 'm'} me={e.me} ring={first ? c.gold : e.me ? c.teal : undefined} label={e.name} />
            <Text variant="sm" weight="semibold" tone={e.me ? 'teal' : 'ink'}>
              {e.me ? youLabel : e.name}
            </Text>
            <View
              style={{
                width: '100%',
                height: block.h,
                borderTopStartRadius: 14,
                borderTopEndRadius: 14,
                backgroundColor: block.bg,
                alignItems: 'center',
                justifyContent: 'center',
              }}>
              <Text weight="semibold" color={block.fg} style={{ fontSize: block.fs, lineHeight: block.fs * 1.2, fontVariant: ['tabular-nums'] }}>
                {r}
              </Text>
            </View>
          </View>
        );
      })}
    </View>
  );
}
