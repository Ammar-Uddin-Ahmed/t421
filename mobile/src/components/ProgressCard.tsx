import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useProgress } from '@/api/hooks';
import { useAuth } from '@/auth/AuthProvider';
import { Card, Chip, IconTile, Meter, Text } from '@/ui';

/** Level, points and streak (mobile-02 "Level" card). Tapping it opens Ranks. Real data from the existing progress hook. */
export function ProgressCard() {
  const { t } = useTranslation();
  const progress = useProgress();
  const quiet = useAuth().user?.profile?.quiet_mode === true;
  if (!progress.data) return null;
  const p = progress.data;

  return (
    <Card
      onPress={() => router.navigate('/ranks')}
      accessibilityLabel={`${t('play.level', { level: p.level })}, ${t('play.points', { count: p.points })}`}
      padding={14}
      style={{ gap: 10 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
        <IconTile icon="trophy" tone="gold" size={44} />
        <View style={{ flex: 1 }}>
          <Text weight="semibold">{t('play.level', { level: p.level })}</Text>
          <Text variant="sm" tone="muted">
            {t('home.toGo', { count: p.points_to_next_level })}
          </Text>
        </View>
        {quiet ? null : (
        <View style={{ alignItems: 'flex-end', gap: 6 }}>
          <Chip label={String(p.points)} icon="star-fill" tone="gold" accessibilityLabel={t('play.points', { count: p.points })} />
          {p.current_streak > 0 ? <Chip label={String(p.current_streak)} icon="flame" tone="flame" accessibilityLabel={t('play.streak', { count: p.current_streak })} /> : null}
        </View>
        )}
      </View>
      <Meter value={p.level_progress_percent} tone="gold" label={t('play.toNext', { count: p.points_to_next_level, level: p.level + 1 })} />
    </Card>
  );
}
