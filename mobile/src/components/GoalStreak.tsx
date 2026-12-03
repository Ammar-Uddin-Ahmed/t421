import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { DailyGoal, WeekDay } from '@/api/types';
import { useDirection } from '@/i18n';
import { Card, Chip, Icon, ProgressRing, StreakWeek, Text, type StreakDay } from '@/ui';
import { useTheme } from '@/theme';

/** Home "Daily goal" card (mobile-02): a ring with done/target and what is left. Quiet mode keeps the ring (it is progress) but drops the "goal reached" wording. */
export function DailyGoalCard({ goal, quiet = false, onPress }: { goal: DailyGoal; quiet?: boolean; onPress?: () => void }) {
  const { t } = useTranslation();
  const c = useTheme();
  const reached = goal.target > 0 && goal.done >= goal.target;
  const pct = goal.target > 0 ? (goal.done / goal.target) * 100 : 0;
  const line = reached && !quiet ? t('home.goalReached') : reached ? t('home.goalCount', { done: goal.done, target: goal.target }) : t('home.goalLeft', { count: goal.remaining });
  const spoken = `${t('home.dailyGoal')}, ${t('home.goalCount', { done: goal.done, target: goal.target })}, ${line}`;
  return (
    <Card onPress={onPress} accessibilityLabel={spoken} padding={14} style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
      <ProgressRing value={pct} size={52} stroke={6} tone="teal" label={t('home.dailyGoal')}>
        {reached ? (
          <Icon name="check" size={20} color={c.teal} />
        ) : (
          <Text weight="semibold" style={{ fontSize: 13, lineHeight: 16, fontVariant: ['tabular-nums'] }}>
            {`${goal.done}/${goal.target}`}
          </Text>
        )}
      </ProgressRing>
      <View style={{ flex: 1 }}>
        <Text weight="semibold">{t('home.dailyGoal')}</Text>
        <Text variant="sm" tone="muted">
          {line}
        </Text>
      </View>
    </Card>
  );
}

/** Maps the API week to the kit's days. `missed` is drawn as a quiet future-looking disc: never red, never shaming. */
export function weekToDays(week: WeekDay[], lang: string): StreakDay[] {
  const short = new Intl.DateTimeFormat(lang, { weekday: 'short' });
  const narrow = new Intl.DateTimeFormat(lang, { weekday: 'narrow' });
  return week.map((d) => {
    const date = new Date(`${d.date}T12:00:00`);
    return { label: short.format(date), initial: narrow.format(date), state: d.state === 'missed' ? 'future' : d.state };
  });
}

/** Home "Streak" card (web-2 dashboard): count chip, the seven days, and a note when a grace day was used. Not rendered in quiet mode. */
export function StreakCard({ week, streak }: { week: WeekDay[]; streak: number }) {
  const { t } = useTranslation();
  const { lang } = useDirection();
  if (week.length === 0) return null;
  const usedGrace = week.some((d) => d.state === 'grace');
  return (
    <Card padding={14} style={{ gap: 12 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
        <Text variant="h3" accessibilityRole="header">
          {t('home.streak')}
        </Text>
        {streak > 0 ? <Chip tone="flame" icon="flame" label={t('home.streakDays', { count: streak })} /> : null}
      </View>
      <StreakWeek days={weekToDays(week, lang)} graceLabel={t('home.graceLabel')} todayLabel={t('home.today')} />
      {streak === 0 ? (
        <Text variant="sm" tone="muted">
          {t('play.streakNone')}
        </Text>
      ) : usedGrace ? (
        <Text variant="sm" tone="muted">
          {t('home.graceNote')}
        </Text>
      ) : null}
    </Card>
  );
}
