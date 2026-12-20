import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useRiwaq, useTheme } from '@/theme';
import { Chip, Icon, Text, type IconName } from '@/ui';

import { TwoToneHeading } from './Riwaq';

/**
 * Track name chip. Lisan Pro is teal with a small gold PRO chip next to it; Lisan Quran is emerald (the Quran track only).
 * `onPanel` is for use on a teal / emerald / ink hero panel.
 */
export function TrackLabel({ code, onPanel = false }: { code?: string | null; onPanel?: boolean }) {
  const { t } = useTranslation();
  const quran = code === 'quran';
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
      <Chip label={quran ? t('tracks.quran') : t('tracks.pro')} tone={onPanel ? 'dark' : quran ? 'em' : 'teal'} />
      {quran ? null : <Chip label="PRO" tone="gold" />}
    </View>
  );
}

/** Icon + short label, used for duration, lessons, dates. */
export function MetaLine({ icon, label, color }: { icon: IconName; label: string; color?: string }) {
  const c = useTheme();
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
      <Icon name={icon} size={16} color={color ?? c.ink2} />
      <Text variant="sm" color={color ?? c.ink2}>
        {label}
      </Text>
    </View>
  );
}

/** Section title used on the detail screens (design v5): two-tone heading with the gold ornament, centred in Lisan Quran. */
export function SectionTitle({ title, highlight, eyebrow, hint }: { title: string; highlight?: string; eyebrow?: string; hint?: string }) {
  const r = useRiwaq();
  return (
    <View style={{ gap: 4, marginBottom: 12 }}>
      <TwoToneHeading title={title} highlight={highlight} eyebrow={eyebrow} size="h3" />
      {hint ? (
        <Text variant="sm" tone="muted" align={r.calm ? 'center' : undefined}>
          {hint}
        </Text>
      ) : null}
    </View>
  );
}
