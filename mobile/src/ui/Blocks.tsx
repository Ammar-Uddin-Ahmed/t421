import { Pressable, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { ReactNode } from 'react';

import { layout, useTheme } from '@/theme';

import { Chip } from './Chip';
import { useGlassStyle } from './glass';
import { Icon, type IconName } from './Icon';
import { Avatar, Card } from './Surfaces';
import { Text } from './Text';

/* ------------------------------------------------------------------------------------------------ Tab bar */

export type TabItem = { key: string; label: string; icon: IconName; badge?: number; mic?: boolean; /** V3: the raised round centre button (Home). Same look as mic but keeps its own icon and tab role. */ center?: boolean };

/**
 * Tab bar (presentational). Five tabs, the centre one a raised 60px gold microphone button that turns teal when active.
 * In right-to-left layouts the row mirrors. The bar grows by the real bottom safe-area inset.
 * Wire it to the navigator with a custom `tabBar` (done in Phase 3).
 */
export function TabBar({ items, activeKey, onPress }: { items: TabItem[]; activeKey: string; onPress: (key: string) => void }) {
  const c = useTheme();
  const insets = useSafeAreaInsets();
  const glass = useGlassStyle({ strong: true });
  // Glass: a floating pill over the screen (the raised centre button keeps its bump above the pill).
  return (
    <View style={{ paddingHorizontal: 14, paddingTop: 6, paddingBottom: Math.max(insets.bottom, 10) }}>
    <View
      accessibilityRole="tablist"
      style={{
        flexDirection: 'row',
        alignItems: 'flex-start',
        ...glass,
        borderRadius: 28,
        paddingTop: 8,
        paddingHorizontal: 6,
        paddingBottom: 8,
        minHeight: 64,
      }}>
      {items.map((t) => {
        const on = t.key === activeKey;
        const fg = on ? c.tealX : c.ink2;
        return (
          <Pressable
            key={t.key}
            onPress={() => onPress(t.key)}
            accessibilityRole={t.mic ? 'button' : 'tab'}
            accessibilityLabel={t.badge ? `${t.label}, ${t.badge}` : t.label}
            accessibilityState={{ selected: on }}
            style={{ flex: 1, minHeight: 48, alignItems: 'center', gap: 4, paddingTop: 4, marginTop: t.mic || t.center ? -28 : 0 }}>
            {t.mic || t.center ? (
              <View
                style={{
                  width: layout.micButton,
                  height: layout.micButton,
                  borderRadius: layout.micButton / 2,
                  backgroundColor: t.center || on ? c.teal : c.gold,
                  alignItems: 'center',
                  justifyContent: 'center',
                  borderWidth: 6,
                  borderColor: c.card,
                  boxShadow: `inset 0px 2px 0px rgba(255, 255, 255, 0.35), inset 0px -5px 0px rgba(0, 0, 0, 0.2), 0px 14px 20px -6px rgba(${c.shadowRgb}, 0.5)`,
                }}>
                <Icon name={t.center ? t.icon : 'mic'} size={28} color={t.center || on ? c.onBrand : c.inkSurface} />
              </View>
            ) : (
              <View>
                <Icon name={t.icon} size={24} color={fg} strokeWidth={on ? 2.1 : 1.75} />
                {t.badge ? (
                  <View
                    style={{
                      position: 'absolute',
                      top: -4,
                      end: -8,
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
      })}
    </View>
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
        // Compact podium: gold accents, shorter blocks. 1st solid gold; 2nd and 3rd soft gold.
        const block = first ? { h: 46, bg: c.gold, fs: 20, fg: c.inkSurface } : r === 2 ? { h: 34, bg: c.goldT, fs: 16, fg: c.goldX } : { h: 26, bg: c.goldT, fs: 16, fg: c.goldX };
        return (
          <View key={r} accessible accessibilityLabel={`${r}, ${e.me ? youLabel : e.name}`} style={{ flex: 1, alignItems: 'center', gap: 6 }}>
            {first ? <Chip label={topLabel} tone="gold" /> : null}
            <Avatar initials={e.initials} size="m" me={e.me} ring={first ? c.gold : e.me ? c.teal : undefined} label={e.name} />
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
