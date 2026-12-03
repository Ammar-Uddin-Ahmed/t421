import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useTheme } from '@/theme';
import { Chip, Icon, Text, type IconName } from '@/ui';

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

/** Section title used on the detail screens (h3). */
export function SectionTitle({ title, hint }: { title: string; hint?: string }) {
  return (
    <View style={{ gap: 2, marginBottom: 12 }}>
      <Text variant="h3" accessibilityRole="header">
        {title}
      </Text>
      {hint ? (
        <Text variant="sm" tone="muted">
          {hint}
        </Text>
      ) : null}
    </View>
  );
}
