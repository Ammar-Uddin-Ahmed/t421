import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useProgress } from '@/api/hooks';
import { space, useTheme } from '@/theme';

import { Icon } from './Icon';
import { Card, ProgressBar } from './primitives';
import { Text } from './Text';

/** Points, level and streak. Tapping it opens the leaderboard. */
export function ProgressCard() {
  const colors = useTheme();
  const { t } = useTranslation();
  const progress = useProgress();

  if (!progress.data) return null;
  const p = progress.data;

  return (
    <Card onPress={() => router.push('/leaderboard')} accessibilityLabel={t('play.leaderboard')} style={{ gap: space.sm }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm }}>
        <View style={{ width: 44, height: 44, borderRadius: 14, backgroundColor: colors.goldSoft, alignItems: 'center', justifyContent: 'center' }}>
          <Icon name="star" size={22} color={colors.gold} />
        </View>
        <View style={{ flex: 1 }}>
          <Text weight="bold" color={colors.ink}>
            {t('play.level', { level: p.level })}
          </Text>
          <Text variant="small" muted>
            {t('play.points', { count: p.points })}
          </Text>
        </View>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
          <Icon name="flame" size={18} color={p.current_streak > 0 ? colors.gold : colors.subtle} />
          <Text variant="small" weight="bold" color={p.current_streak > 0 ? colors.ink : colors.subtle}>
            {p.current_streak > 0 ? t('play.streak', { count: p.current_streak }) : t('play.streakNone')}
          </Text>
        </View>
      </View>
      <ProgressBar value={p.level_progress_percent} color={colors.gold} />
      <Text variant="caption" muted>
        {t('play.toNext', { count: p.points_to_next_level, level: p.level + 1 })}
      </Text>
    </Card>
  );
}
