/**
 * Design v5 "Riwaq" primitives (mobile mirror of backend/resources/views/components/site/*). Each one reads the running app's look
 * from useRiwaq(): Lisan Pro is "corporate" (start-aligned, squarer, deep ink), Lisan Quran is "calm" (centred, round, emerald arch).
 * Decorative only: none of them carry text of their own, so no religious text can come from here.
 */
import { useId, type ReactNode } from 'react';
import { Platform, Pressable, View, type StyleProp, type ViewStyle } from 'react-native';
import Svg, { Circle, Defs, G, RadialGradient, Stop } from 'react-native-svg';

import { onDark, useRiwaq, useTheme } from '@/theme';
import { OrnamentArt } from '@/components/StarPattern';
import { Button, Card, Icon, StarPattern, Text, type IconName } from '@/ui';

/* --------------------------------------------------------------------------------------------- Ornament */

/** Gold hairline with a small diamond, the `.ornament` rule. */
function Rule({ flip = false }: { flip?: boolean }) {
  const r = useRiwaq();
  return (
    <View style={{ flexDirection: flip ? 'row-reverse' : 'row', alignItems: 'center', gap: 4 }} importantForAccessibility="no">
      <View style={{ width: 24, height: 1, backgroundColor: r.rule }} />
      <View style={{ width: 5, height: 5, transform: [{ rotate: '45deg' }], backgroundColor: r.rule }} />
    </View>
  );
}

/** Section eyebrow: a short uppercase label between thin gold rules (start-aligned in Pro, centred with rules on both sides in Quran). */
export function OrnamentEyebrow({ label, center, onDark: dark = false }: { label: string; center?: boolean; onDark?: boolean }) {
  const r = useRiwaq();
  const c = useTheme();
  const centred = center ?? r.calm;
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, alignSelf: centred ? 'center' : 'flex-start' }}>
      {centred ? <Rule /> : null}
      <Text variant="cap" color={dark ? r.highlightOnDark : c.goldX} style={{ letterSpacing: 1.4 }}>
        {label}
      </Text>
      <Rule flip />
    </View>
  );
}

/* --------------------------------------------------------------------------------------------- Heading */

const HEADING_SIZES = {
  display: { fontSize: 34, lineHeight: 39 },
  h1: { fontSize: 28, lineHeight: 33 },
  h2: { fontSize: 22, lineHeight: 27 },
  h3: { fontSize: 18, lineHeight: 23 },
} as const;

/**
 * Two-tone heading (`.riwaq-hl`): `title` in ink (or white on a dark band) and `highlight` in deep gold (gold on dark).
 * `stacked` puts the highlight on its own line (the hero form). Optional eyebrow above and lead below.
 */
export function TwoToneHeading({
  title,
  highlight,
  eyebrow,
  lead,
  center,
  size = 'h2',
  onDark: dark = false,
  stacked = false,
}: {
  title: string;
  highlight?: string;
  eyebrow?: string;
  lead?: string;
  center?: boolean;
  size?: keyof typeof HEADING_SIZES;
  onDark?: boolean;
  stacked?: boolean;
}) {
  const r = useRiwaq();
  const c = useTheme();
  const centred = center ?? r.calm;
  const fs = HEADING_SIZES[size];
  return (
    <View style={{ gap: 8, alignItems: centred ? 'center' : 'stretch' }}>
      {eyebrow ? <OrnamentEyebrow label={eyebrow} center={centred} onDark={dark} /> : null}
      <Text weight="semibold" role="heading" align={centred ? 'center' : undefined} color={dark ? c.onBrand : c.ink} style={{ ...fs, letterSpacing: -0.4 }}>
        {title}
        {highlight ? (stacked ? '\n' : ' ') : ''}
        {highlight ? (
          <Text weight="semibold" color={dark ? r.highlightOnDark : r.highlight} style={{ ...fs, letterSpacing: -0.4 }}>
            {highlight}
          </Text>
        ) : null}
      </Text>
      {lead ? (
        <Text align={centred ? 'center' : undefined} color={dark ? onDark.soft : c.ink2} style={{ fontSize: 15, lineHeight: 23 }}>
          {lead}
        </Text>
      ) : null}
    </View>
  );
}

/**
 * Smoked-glass panel for hero text drawn over the ornament (design option C): the art keeps its full strength around the panel,
 * while the words sit on a darkened, framed ground so they stay readable. No blur (no native module); the tint alone carries contrast.
 */
export function HeroGlass({ children, style }: { children: ReactNode; style?: StyleProp<ViewStyle> }) {
  const r = useRiwaq();
  return (
    <View style={[{ backgroundColor: onDark.panel, borderWidth: 1, borderColor: onDark.panelBorder, borderRadius: r.radius.card + 4, padding: 20 }, style]}>
      {children}
    </View>
  );
}

/** Section heading row: eyebrow and two-tone title, with an optional link-style action (under the title in Quran, beside it in Pro). */
export function SectionHeading({ eyebrow, title, highlight, action, onAction }: { eyebrow?: string; title: string; highlight?: string; action?: string; onAction?: () => void }) {
  const r = useRiwaq();
  const link = action ? <Button label={action} variant="link" size="sm" iconEnd="chevron" onPress={onAction} /> : null;
  if (r.calm) {
    return (
      <View style={{ gap: 2, alignItems: 'center' }}>
        <TwoToneHeading eyebrow={eyebrow} title={title} highlight={highlight} size="h3" />
        {link}
      </View>
    );
  }
  return (
    <View style={{ flexDirection: 'row', alignItems: 'flex-end', gap: 8 }}>
      <View style={{ flex: 1 }}>
        <TwoToneHeading eyebrow={eyebrow} title={title} highlight={highlight} size="h3" />
      </View>
      {link}
    </View>
  );
}

/* --------------------------------------------------------------------------------------------- Arch */

export type ArchTone = 'accent' | 'ink';

/**
 * Brand seal ("A · Seal", the web's <x-site.arch-art>): the gold medallion with a clean disc in its centre, framed by a double gold
 * ring with a soft glow. tone is the disc colour; `dark` draws the glowing medallion for dark bands (default: deep gold for ivory
 * and tinted grounds). Square: `size` is its width and height. Children are centred in the disc (58% of the size), so keep them
 * small: a logo, an icon, a short name. Decorative frame; the children are read.
 */
export function ArchFrame({
  size,
  tone = 'accent',
  dark = false,
  children,
  style,
}: {
  size: number;
  tone?: ArchTone;
  dark?: boolean;
  children?: ReactNode;
  style?: StyleProp<ViewStyle>;
}) {
  const r = useRiwaq();
  const c = useTheme();
  const id = useId().replace(/[^a-zA-Z0-9]/g, '');
  const disc = tone === 'ink' ? c.inkSurface : r.accent;
  const S = size;
  const R = (S * 0.584) / 2;
  const gap = S * 0.016;
  return (
    <View style={[{ width: S, height: S, alignItems: 'center', justifyContent: 'center' }, style]}>
      <Svg width={S} height={S} style={{ position: 'absolute' }} pointerEvents="none" {...decorative}>
        <OrnamentArt width={S} height={S} light={!dark} mode="seal" />
        <Defs>
          <RadialGradient id={`d${id}`} cx="50%" cy="38%" r="62%">
            <Stop offset={0} stopColor={mix(disc, '#ffffff', 0.09)} />
            <Stop offset={0.72} stopColor={disc} />
          </RadialGradient>
        </Defs>
        <G transform={`translate(${S / 2} ${S / 2})`}>
          <Circle r={R + S * 0.02} fill={r.goldTo} opacity={0.16} />
          <Circle r={R + S * 0.008} fill={r.goldTo} opacity={0.22} />
          <Circle r={R} fill={`url(#d${id})`} />
          <Circle r={R - 1} fill="none" stroke={r.goldFrom} strokeWidth={2} />
          <Circle r={R - gap - 0.5} fill="none" stroke={r.goldTo} strokeWidth={1} />
        </G>
      </Svg>
      <View style={{ width: R * 2, height: R * 2, alignItems: 'center', justifyContent: 'center', gap: S * 0.026, padding: S * 0.06 }}>{children}</View>
    </View>
  );
}

/** Mixes two #rrggbb colours: t = 0 gives a, 1 gives b. */
function mix(a: string, b: string, t: number): string {
  const n = (h: string, i: number) => parseInt(h.slice(1 + i * 2, 3 + i * 2), 16);
  return `#${[0, 1, 2].map((i) => Math.round(n(a, i) + (n(b, i) - n(a, i)) * t).toString(16).padStart(2, '0')).join('')}`;
}

const decorative: object = Platform.OS === 'web' ? { 'aria-hidden': true } : { accessibilityElementsHidden: true, importantForAccessibility: 'no-hide-descendants' };

/** Small seal holding an icon: the Quran app's page mark. */
export function ArchBadge({ icon, size = 52 }: { icon: IconName; size?: number }) {
  const c = useTheme();
  return (
    <ArchFrame size={Math.round(size * 1.35)}>
      <Icon name={icon} size={Math.round(size * 0.42)} color={c.onBrand} />
    </ArchFrame>
  );
}

/* --------------------------------------------------------------------------------------------- Buttons and cards */

/** Bronze-to-gold primary action with dark ink text (never white on gold). 48px or taller. */
export function GoldButton(props: Omit<Parameters<typeof Button>[0], 'variant'>) {
  return <Button {...props} variant="gold" />;
}

/** Elevated white card (`.card-lift`). `floating` uses the deeper shadow for a card that overlaps a hero band. */
export function LiftCard({
  children,
  floating = false,
  onPress,
  accessibilityLabel,
  padding = 18,
  style,
}: {
  children: ReactNode;
  floating?: boolean;
  onPress?: () => void;
  accessibilityLabel?: string;
  padding?: number;
  style?: StyleProp<ViewStyle>;
}) {
  const r = useRiwaq();
  return (
    <Card onPress={onPress} accessibilityLabel={accessibilityLabel} padding={padding} style={[floating ? { boxShadow: r.float } : null, style]}>
      {children}
    </Card>
  );
}

/* --------------------------------------------------------------------------------------------- Stats */

export type StatItem = { icon: IconName; value: string; label: string; onPress?: () => void };

/**
 * Floating stats strip (`x-site.stat-strip`): icon tile, value and label per item, divided by hairlines. Pro lays items out in a row
 * with the icon beside the value; Quran centres each item with the icon above. Only real figures belong here.
 */
export function StatStrip({ items, floating = true }: { items: StatItem[]; floating?: boolean }) {
  const r = useRiwaq();
  const c = useTheme();
  return (
    <LiftCard floating={floating} padding={r.calm ? 16 : 14} style={{ flexDirection: 'row' }}>
      {items.map((s, i) => {
        const body = (
          <View
            style={{
              flex: 1,
              minHeight: 44,
              flexDirection: r.calm ? 'column' : 'row',
              alignItems: 'center',
              gap: r.calm ? 6 : 10,
              paddingHorizontal: 6,
              borderStartWidth: i === 0 ? 0 : 1,
              borderStartColor: c.line,
            }}>
            <View
              style={{
                width: r.calm ? 40 : 36,
                height: r.calm ? 40 : 36,
                borderRadius: r.calm ? 20 : 10,
                backgroundColor: r.accentTint,
                alignItems: 'center',
                justifyContent: 'center',
              }}>
              <Icon name={s.icon} size={18} color={r.accentInk} />
            </View>
            <View style={{ flexShrink: 1, alignItems: r.calm ? 'center' : 'flex-start' }}>
              <Text weight="semibold" numberOfLines={1} style={{ fontSize: 17, lineHeight: 21, fontVariant: ['tabular-nums'] }}>
                {s.value}
              </Text>
              <Text variant="sm" tone="muted" numberOfLines={1} align={r.calm ? 'center' : undefined} style={{ fontSize: 12, lineHeight: 15 }}>
                {s.label}
              </Text>
            </View>
          </View>
        );
        return s.onPress ? (
          <Pressable key={i} onPress={s.onPress} role="button" style={{ flex: 1 }}>
            {body}
          </Pressable>
        ) : (
          <View key={i} accessible style={{ flex: 1 }}>
            {body}
          </View>
        );
      })}
    </LiftCard>
  );
}

/* --------------------------------------------------------------------------------------------- Steps */

export type StepItem = { key: string; icon: IconName; title: string; meta?: string; state: 'done' | 'now' | 'locked'; onPress?: () => void };

/**
 * Vertical learning path (`x-site.steps`, mobile form): round white medallions with the step icon and a gold number badge, joined by a
 * gold line. Used by Lisan Quran. The current step is lifted and ringed in the accent.
 */
export function StepPath({ steps, nowLabel }: { steps: StepItem[]; nowLabel: string }) {
  const r = useRiwaq();
  const c = useTheme();
  return (
    <View>
      {steps.map((s, i) => {
        const last = i === steps.length - 1;
        const now = s.state === 'now';
        const done = s.state === 'done';
        const row = (
          <View style={{ flexDirection: 'row', gap: 14 }}>
            <View style={{ width: 60, alignItems: 'center' }}>
              <View
                style={{
                  width: 60,
                  height: 60,
                  borderRadius: 30,
                  backgroundColor: now ? r.accent : c.card,
                  borderWidth: now ? 0 : 1,
                  borderColor: c.line,
                  alignItems: 'center',
                  justifyContent: 'center',
                  boxShadow: now ? r.float : r.lift,
                }}>
                <Icon name={done ? 'check' : s.state === 'locked' ? 'lock' : s.icon} size={24} color={now ? c.onBrand : done ? c.ok : c.ink2} />
                <View
                  style={{
                    position: 'absolute',
                    top: -4,
                    end: -4,
                    width: 24,
                    height: 24,
                    borderRadius: 12,
                    overflow: 'hidden',
                    alignItems: 'center',
                    justifyContent: 'center',
                    backgroundColor: r.goldTo,
                    borderWidth: 2,
                    borderColor: c.card,
                  }}>
                  <Text weight="bold" color={r.goldInk} style={{ fontSize: 11, lineHeight: 14, fontVariant: ['tabular-nums'] }}>
                    {String(i + 1)}
                  </Text>
                </View>
              </View>
              {last ? null : <View style={{ flex: 1, width: 1.5, minHeight: 18, marginVertical: 4, backgroundColor: r.rule }} />}
            </View>
            <View style={{ flex: 1, paddingTop: 8, paddingBottom: last ? 0 : 18, gap: 2 }}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                <Text weight="semibold" style={{ flexShrink: 1 }} tone={s.state === 'locked' ? 'muted' : 'ink'}>
                  {s.title}
                </Text>
                {now ? (
                  <View style={{ paddingHorizontal: 10, minHeight: 24, justifyContent: 'center', borderRadius: 999, backgroundColor: r.accentTint }}>
                    <Text variant="sm" weight="semibold" color={r.accentInk} style={{ fontSize: 12, lineHeight: 16 }}>
                      {nowLabel}
                    </Text>
                  </View>
                ) : null}
              </View>
              {s.meta ? (
                <Text variant="sm" tone="muted">
                  {s.meta}
                </Text>
              ) : null}
            </View>
          </View>
        );
        const label = s.meta ? `${i + 1}. ${s.title}, ${s.meta}` : `${i + 1}. ${s.title}`;
        return s.onPress && s.state !== 'locked' ? (
          <Pressable key={s.key} onPress={s.onPress} role="button" accessibilityLabel={label} style={{ minHeight: 44 }}>
            {row}
          </Pressable>
        ) : (
          <View key={s.key} accessible accessibilityLabel={label}>
            {row}
          </View>
        );
      })}
    </View>
  );
}

/**
 * "This week" timeline (Lisan Pro): a start-aligned list of dated rows on a thin accent rail, each a compact card. The current row is
 * marked with a gold dot and an accent edge.
 */
export function WeekTimeline({ rows }: { rows: { key: string; when: string; title: string; meta?: string; icon: IconName; active?: boolean; onPress?: () => void }[] }) {
  const r = useRiwaq();
  const c = useTheme();
  return (
    <View>
      {rows.map((row, i) => {
        const last = i === rows.length - 1;
        const body = (
          <View style={{ flexDirection: 'row', gap: 12 }}>
            <View style={{ width: 14, alignItems: 'center' }}>
              <View style={{ width: 2, height: 18, backgroundColor: i === 0 ? 'transparent' : c.line2 }} />
              <View style={{ width: 12, height: 12, borderRadius: 6, backgroundColor: row.active ? r.goldTo : c.card, borderWidth: 2, borderColor: row.active ? r.goldEdge : c.line2 }} />
              <View style={{ flex: 1, width: 2, backgroundColor: last ? 'transparent' : c.line2 }} />
            </View>
            <View style={{ flex: 1, paddingBottom: last ? 0 : 10 }}>
              <Card padding={12} style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 64, borderStartWidth: row.active ? 3 : 1, borderStartColor: row.active ? r.accent : c.line }}>
                <View style={{ width: 40, height: 40, borderRadius: 10, backgroundColor: r.accentTint, alignItems: 'center', justifyContent: 'center' }}>
                  <Icon name={row.icon} size={20} color={r.accentInk} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text variant="cap" tone="gold" style={{ fontSize: 11, lineHeight: 14 }}>
                    {row.when}
                  </Text>
                  <Text weight="semibold" numberOfLines={2}>
                    {row.title}
                  </Text>
                  {row.meta ? (
                    <Text variant="sm" tone="muted" numberOfLines={1}>
                      {row.meta}
                    </Text>
                  ) : null}
                </View>
                {row.onPress ? <Icon name="chevron" size={18} color={c.ink2} /> : null}
              </Card>
            </View>
          </View>
        );
        return row.onPress ? (
          <Pressable key={row.key} onPress={row.onPress} role="button" accessibilityLabel={`${row.when}, ${row.title}`}>
            {body}
          </Pressable>
        ) : (
          <View key={row.key} accessible accessibilityLabel={`${row.when}, ${row.title}`}>
            {body}
          </View>
        );
      })}
    </View>
  );
}

/* --------------------------------------------------------------------------------------------- Page hero */

/**
 * In-page hero for screens drawn on the paper ground (parent area, kids, practice results...). Lisan Pro: the deep ink panel with a
 * gold ornament eyebrow, a white title with an optional gold highlight, the lead and any extra content, start-aligned. Lisan Quran:
 * a small emerald arch with the icon, then the centred two-tone heading and the extra content centred.
 */
export function PageHero({ icon, eyebrow, title, highlight, lead, children }: { icon: IconName; eyebrow?: string; title: string; highlight?: string; lead?: string; children?: ReactNode }) {
  const r = useRiwaq();
  if (r.calm) {
    return (
      <View style={{ alignItems: 'center', gap: 14, paddingTop: 4 }}>
        <ArchBadge icon={icon} size={64} />
        <TwoToneHeading eyebrow={eyebrow} title={title} highlight={highlight} lead={lead} size="h1" center />
        {children ? <View style={{ alignItems: 'center', gap: 8 }}>{children}</View> : null}
      </View>
    );
  }
  return (
    <View style={{ backgroundColor: r.band, borderRadius: r.radius.hero, padding: 20, gap: 12, overflow: 'hidden' }}>
      <StarPattern />
      <View pointerEvents="none" style={{ position: 'absolute', top: 6, start: 6, end: 6, bottom: 6, borderRadius: r.radius.hero - 6, borderWidth: 1, borderColor: r.frame }} />
      <View style={{ flexDirection: 'row', alignItems: 'flex-start', gap: 12 }}>
        <View style={{ flex: 1 }}>
          <TwoToneHeading eyebrow={eyebrow} title={title} highlight={highlight} lead={lead} size="h1" onDark />
        </View>
        <View style={{ width: 48, height: 48, borderRadius: r.radius.tile, backgroundColor: onDark.chip, alignItems: 'center', justifyContent: 'center' }}>
          <Icon name={icon} size={24} color={r.highlightOnDark} />
        </View>
      </View>
      {children}
    </View>
  );
}
