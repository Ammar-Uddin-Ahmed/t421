/**
 * Shared pieces for the Quran study screens: the flag gate, the honest "no approved source" state, the ayah text with
 * approved tajweed colours, and the self-grading buttons used by memorisation (F-019, F-021).
 */
import { Redirect } from 'expo-router';
import type { ReactNode } from 'react';
import { Text as RNText, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { V2Loading, V2Screen } from '@/components/V2Screen';
import { useQuranFlag, type HifzGrade, type LegendItem, type QuranFlag, type StudyVerse } from '@/lib/quranStudy';
import { useTheme } from '@/theme';
import { Button, Card, Icon, Text } from '@/ui';

/** Renders children only while the reader flag (and the tool's own flag) is on for this app. */
export function QuranGate({ flag = 'quran_reader', children }: { flag?: QuranFlag; children: ReactNode }) {
  const state = useQuranFlag(flag);
  if (state === 'loading') {
    return (
      <V2Screen edges={[]}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (state === 'off') return <Redirect href="/" />;
  return <>{children}</>;
}

export function NoSource({ what, testID }: { what: string; testID?: string }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <Card padding={16} testID={testID} style={{ borderStyle: 'dashed', borderWidth: 1, borderColor: c.line, gap: 4 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
        <Icon name="info" size={18} color={c.gold} />
        <Text weight="semibold">{t('quranStudy.noSource')}</Text>
      </View>
      <Text variant="sm" tone="muted">
        {t('quranStudy.noSourceBody', { what })}
      </Text>
    </Card>
  );
}

/** Quran text of one ayah. Approved tajweed pieces are coloured; joining the pieces gives back the exact text. */
export function AyahText({ verse, size = 26 }: { verse: Pick<StudyVerse, 'text' | 'tajweed'>; size?: number }) {
  return (
    <Text quran align="end" testID="ayah-text" style={{ fontSize: size, lineHeight: size * 1.9, writingDirection: 'rtl' }}>
      {verse.tajweed
        ? verse.tajweed.map((p, i) =>
            p.rule ? (
              <RNText key={i} style={{ color: TAJWEED_COLOURS[p.rule] }}>
                {p.text}
              </RNText>
            ) : (
              p.text
            ),
          )
        : verse.text}
    </Text>
  );
}

/** Mirrors App\Support\TajweedRules colours (contrast at least 4.5:1 on the Quran ground). */
export const TAJWEED_COLOURS: Record<string, string> = {
  ghunnah: '#B85C00',
  qalqalah: '#C0000A',
  madd: '#2F5BD8',
  madd_long: '#1A3399',
  idgham_ghunnah: '#0F7A5F',
  idgham: '#5E5E5E',
  ikhfa: '#8A0099',
  iqlab: '#00749E',
  ikhfa_shafawi: '#B0008F',
  idgham_shafawi: '#3F7F00',
};

export function Legend({ items }: { items: LegendItem[] }) {
  return (
    <View style={{ gap: 6 }}>
      {items.map((l) => (
        <View key={l.rule} style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
          <View accessibilityElementsHidden importantForAccessibility="no" style={{ width: 14, height: 14, borderRadius: 7, backgroundColor: l.colour }} />
          <Text variant="sm">{l.name}</Text>
        </View>
      ))}
    </View>
  );
}

export function GradeButtons({ onGrade, disabled }: { onGrade: (g: HifzGrade) => void; disabled?: boolean }) {
  const { t } = useTranslation();
  const grades: HifzGrade[] = ['again', 'hard', 'good', 'easy'];
  return (
    <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
      {grades.map((g) => (
        <Button key={g} label={t(`quranStudy.${g}`)} size="sm" variant={g === 'good' ? 'gold' : 'quiet'} disabled={disabled} onPress={() => onGrade(g)} testID={`grade-${g}`} />
      ))}
    </View>
  );
}
