import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useBadges } from '@/api/hooks';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Card, Chip, SettingsRow, Text } from '@/ui';

/** F-080: badges for learning milestones. Never taken away; locked ones say what to do next, without pressure. */
export default function BadgesScreen() {
  const { t } = useTranslation();
  const q = useBadges();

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

  const earned = q.data.filter((b) => b.earned).length;

  return (
    <V2Screen edges={['bottom']} refreshing={q.isRefetching} onRefresh={() => q.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('engage.badges')} size="h2" />
        <Text tone="muted">{t('engage.badgesEarned', { earned, total: q.data.length })}</Text>
        <Card padding={16} style={{ gap: 4 }}>
          {q.data.map((b) => (
            <View key={b.code} testID={`badge-${b.code}`} style={{ gap: 4 }}>
              <SettingsRow
                icon="award"
                tone={b.earned ? 'gold' : 'ind'}
                label={t(`engage.badge.${b.code}.title`, { defaultValue: b.title })}
                sublabel={t(`engage.badge.${b.code}.description`, { defaultValue: b.description })}
                trailing={<Chip tone={b.earned ? 'gold' : 'dim'} label={b.earned ? t('engage.earned') : t('engage.notYet')} />}
              />
            </View>
          ))}
        </Card>
      </View>
    </V2Screen>
  );
}
