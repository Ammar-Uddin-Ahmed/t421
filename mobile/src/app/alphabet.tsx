import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useAlphabet } from '@/api/hooks';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Card, Chip, Text } from '@/ui';

/** F-033 alphabet on-ramp: each letter with its name, sound and the four written forms. */
export default function AlphabetScreen() {
  const { t } = useTranslation();
  const q = useAlphabet();

  if (q.isLoading) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (!q.data) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      </V2Screen>
    );
  }

  const forms = ['isolated', 'initial', 'medial', 'final'] as const;

  return (
    <V2Screen edges={['bottom']}>
      <View style={{ gap: 14 }}>
        <TwoToneHeading title={t('alphabet.title')} size="h2" />
        <Text tone="muted">{t('alphabet.lead')}</Text>
        {q.data.map((l) => (
          <Card key={l.position} style={{ gap: 8 }} testID={`letter-${l.position}`}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 14 }}>
              <Text arabic style={{ fontSize: 48, lineHeight: 64 }} accessibilityElementsHidden importantForAccessibility="no-hide-descendants">{l.letter}</Text>
              <View style={{ flex: 1 }}>
                <Text weight="semibold">{`${l.name_en} · ${l.name_ar}`}</Text>
                <Text variant="sm" tone="muted">{t('alphabet.soundsLike', { hint: l.hint })}</Text>
                <Text variant="sm" tone="muted">{t('alphabet.writtenAs', { t: l.transliteration })}</Text>
              </View>
            </View>
            <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
              {forms.map((f) => (
                <View key={f} style={{ alignItems: 'center', flex: 1 }} accessible accessibilityLabel={`${t(`alphabet.${f}`)}: ${l.forms[f]}`}>
                  <Text variant="sm" tone="muted">{t(`alphabet.${f}`)}</Text>
                  <Text arabic style={{ fontSize: 26, lineHeight: 40 }}>{l.forms[f]}</Text>
                </View>
              ))}
            </View>
            {!l.joins_next ? <Chip tone="gold" label={t('alphabet.noJoin')} /> : null}
          </Card>
        ))}
      </View>
    </V2Screen>
  );
}
