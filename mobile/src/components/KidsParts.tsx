/**
 * Kids mode parts (design v2, mobile-08). Warm ground, chunky shadows, rounder corners, all from tokens (kidsGround, kidsShadow, radii.kids).
 * Under-13 rule: social play (Team up) is always rendered disabled with the grown-up consent notice. No content or sample data lives here.
 */
import type { ReactNode } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useTheme } from '@/theme';
import { Button, HeroPanel, Icon, IconTile, Text, type IconName, type Tone } from '@/ui';

// The kids mascot colours come from the design reference (mobile-08) and are not part of the shared palette.
const MASCOT = '#F07A4A';
const MASCOT_BASE = '#C95A2E';

export type KidsAdventure = { title: string; arabic?: string; stars: number; totalStars?: number };

const chunky = (shadow: string, depth = 5) => ({ boxShadow: `0px ${depth}px 0px ${shadow}` }) as const;

function Mascot() {
  return (
    <View accessibilityElementsHidden importantForAccessibility="no-hide-descendants" style={{ width: 56, height: 56, borderRadius: 28, backgroundColor: MASCOT, ...chunky(MASCOT_BASE, 4) }}>
      <View style={{ position: 'absolute', start: 15, top: 20, width: 8, height: 9, borderRadius: 5, backgroundColor: '#fff' }} />
      <View style={{ position: 'absolute', end: 15, top: 20, width: 8, height: 9, borderRadius: 5, backgroundColor: '#fff' }} />
      <View style={{ position: 'absolute', start: 19, bottom: 13, width: 18, height: 9, borderBottomStartRadius: 10, borderBottomEndRadius: 10, backgroundColor: '#fff' }} />
    </View>
  );
}

/** Greeting row: mascot, hello, "Let's play" and the points chip (only when `points` is a real number). */
export function KidsHeader({ name, points }: { name?: string; points?: number }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', minHeight: 56 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, flex: 1 }}>
        <Mascot />
        <View style={{ flex: 1 }}>
          <Text weight="medium" style={{ fontSize: 15, lineHeight: 20 }}>
            {name ? t('kids.hiName', { name }) : t('kids.hi')}
          </Text>
          <Text weight="semibold" role="heading" style={{ fontSize: 22, lineHeight: 28 }}>
            {t('kids.letsPlay')}
          </Text>
        </View>
      </View>
      {points != null ? (
        <View accessible accessibilityLabel={t('kids.stars', { count: points })} style={{ flexDirection: 'row', alignItems: 'center', gap: 6, minHeight: 44, paddingHorizontal: 16, borderRadius: 999, backgroundColor: c.card, ...chunky(c.kidsShadow, 3) }}>
          <Icon name="star" size={18} color={c.goldX} />
          <Text weight="semibold" tone="gold" style={{ fontSize: 17, lineHeight: 22 }}>
            {points}
          </Text>
        </View>
      ) : null}
    </View>
  );
}

/** "Today's adventure" panel: teal hero at radius 32, big Arabic word, three star slots and a gold Play button. Data from the caller. */
export function AdventureCard({ adventure, onPlay }: { adventure: KidsAdventure; onPlay?: () => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  const total = adventure.totalStars ?? 3;
  return (
    <HeroPanel padding={22} style={{ borderRadius: 32, gap: 12 }}>
      <Text weight="semibold" color={c.tealT2} style={{ fontSize: 14, lineHeight: 20 }}>
        {t('kids.adventure')}
      </Text>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
        <Text weight="semibold" tone="onFill" style={{ flex: 1, fontSize: 27, lineHeight: 31 }}>
          {adventure.title}
        </Text>
        {adventure.arabic ? (
          <Text arabic weight="semibold" tone="onFill" style={{ fontSize: 46, lineHeight: 51 }}>
            {adventure.arabic}
          </Text>
        ) : null}
      </View>
      <View accessible role="img" accessibilityLabel={t('kids.starsOf', { count: adventure.stars, total })} style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
        {Array.from({ length: total }, (_, i) => {
          const on = i < adventure.stars;
          return (
            <View key={i} style={{ width: 32, height: 32, borderRadius: 16, backgroundColor: on ? c.gold : 'rgba(255,255,255,0.18)', alignItems: 'center', justifyContent: 'center' }}>
              <Icon name="star" size={18} color={on ? c.inkSurface : 'rgba(255,255,255,0.6)'} />
            </View>
          );
        })}
      </View>
      <View style={{ marginTop: 4, borderRadius: 20, boxShadow: `0px 5px 0px ${c.goldD}` }}>
        <Button label={t('kids.play')} variant="gold" size="lg" full onPress={onPlay} disabled={!onPlay} />
      </View>
    </HeroPanel>
  );
}

/** Square game tile (Match it, Say it). Disabled when there is no `onPress`. */
export function KidsTile({ icon, tone, title, sub, onPress }: { icon: IconName; tone: Tone; title: string; sub: string; onPress?: () => void }) {
  const c = useTheme();
  const off = !onPress;
  return (
    <Pressable
      onPress={onPress}
      disabled={off}
      role="button"
      accessibilityLabel={`${title}, ${sub}`}
      aria-disabled={off}
      style={{ flex: 1, minHeight: 150, borderRadius: 26, padding: 16, gap: 10, alignItems: 'flex-start', backgroundColor: c.card, opacity: off ? 0.6 : 1, ...chunky(c.kidsShadow) }}>
      <IconTile icon={icon} tone={tone} size={52} round />
      <Text weight="semibold" style={{ fontSize: 18, lineHeight: 24 }}>
        {title}
      </Text>
      <Text variant="sm" tone="muted">
        {sub}
      </Text>
    </Pressable>
  );
}

/** Team up: social play. Always disabled here (under-13 rule); says why, in words and with a lock icon. */
export function TeamUpTile() {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <Pressable
      disabled
      role="button"
      accessibilityLabel={`${t('kids.teamUp')}, ${t('kids.teamUpOff')}`}
      aria-disabled={true}
      style={{ minHeight: 76, borderRadius: 26, paddingVertical: 14, paddingHorizontal: 16, flexDirection: 'row', alignItems: 'center', gap: 14, backgroundColor: c.card, opacity: 0.75, ...chunky(c.kidsShadow) }}>
      <IconTile icon="group" tone="flame" size={48} round />
      <View style={{ flex: 1 }}>
        <Text weight="semibold" style={{ fontSize: 17, lineHeight: 22 }}>
          {t('kids.teamUp')}
        </Text>
        <Text variant="sm" tone="muted">
          {t('kids.teamUpOff')}
        </Text>
      </View>
      <Icon name="lock" size={20} color={c.ink2} />
    </Pressable>
  );
}

/** Consent notice with the parent-lock affordance. `onParent` is the parent gate; without it the button is shown disabled. */
export function ConsentBar({ onParent }: { onParent?: () => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, backgroundColor: c.card, borderRadius: 20, paddingVertical: 8, paddingStart: 14, paddingEnd: 8, ...chunky(c.kidsShadow, 4) }}>
      <Icon name="lock" size={20} color={c.ink} />
      <Text variant="sm" style={{ flex: 1 }}>
        {t('kids.consent')}
      </Text>
      <Button label={t('kids.parent')} variant="link" size="sm" onPress={onParent} disabled={!onParent} />
    </View>
  );
}

/** No lesson waiting. With `onAddCourse` (kids hand-over), a button sends the parent, through their password, to add one. */
export function KidsComingSoon({ onAddCourse }: { onAddCourse?: () => void } = {}) {
  const { t } = useTranslation();
  return (
    <View style={{ alignItems: 'center', gap: 10, paddingVertical: 24, paddingHorizontal: 8 }}>
      <IconTile icon="star" tone="gold" size={56} round />
      <Text weight="semibold" align="center">
        {t('kids.comingTitle')}
      </Text>
      <Text variant="sm" tone="muted" align="center">
        {t('kids.comingBody')}
      </Text>
      {onAddCourse ? <Button label={t('kids.addCourse')} icon="plus" variant="gold" onPress={onAddCourse} testID="kids-add-course" /> : null}
    </View>
  );
}

/** Kid home layout. No adventure means the honest coming-soon state and disabled tiles. */
export function KidsHome({
  name,
  points,
  adventure,
  onPlay,
  onMatch,
  onSay,
  onLetters,
  onRead,
  onQaida,
  onParent,
  onAddCourse,
  footerSlot,
}: {
  name?: string;
  points?: number;
  adventure?: KidsAdventure;
  onPlay?: () => void;
  onMatch?: () => void;
  onSay?: () => void;
  onLetters?: () => void;
  onRead?: () => void;
  onQaida?: () => void;
  onParent?: () => void;
  onAddCourse?: () => void;
  footerSlot?: ReactNode;
}) {
  const { t } = useTranslation();
  return (
    <View style={{ gap: 16 }}>
      <KidsHeader name={name} points={points} />
      {adventure ? <AdventureCard adventure={adventure} onPlay={onPlay} /> : <KidsComingSoon onAddCourse={onAddCourse} />}
      <View style={{ flexDirection: 'row', gap: 12 }}>
        <KidsTile icon="grid" tone="em" title={t('kids.matchIt')} sub={onMatch ? t('kids.matchItSub') : t('kids.notReady')} onPress={adventure ? onMatch : undefined} />
        <KidsTile icon="mic" tone="ind" title={t('kids.sayIt')} sub={onSay ? t('kids.sayItSub') : t('kids.notReady')} onPress={adventure ? onSay : undefined} />
      </View>
      {onLetters || onRead ? (
        <View style={{ flexDirection: 'row', gap: 12 }}>
          {onLetters ? <KidsTile icon="language" tone="gold" title={t('kids.letters')} sub={t('kids.lettersSub')} onPress={onLetters} /> : null}
          {onRead ? <KidsTile icon="book" tone="teal" title={t('kids.read')} sub={t('kids.readSub')} onPress={onRead} /> : null}
        </View>
      ) : null}
      {onQaida ? (
        <View style={{ flexDirection: 'row' }}>
          <KidsTile icon="play" tone="flame" title={t('kids.qaida')} sub={t('kids.qaidaSub')} onPress={onQaida} />
        </View>
      ) : null}
      <TeamUpTile />
      <ConsentBar onParent={onParent} />
      {footerSlot}
    </View>
  );
}
