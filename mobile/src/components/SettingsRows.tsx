import { Children } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { TeacherPreference } from '@/api/types';
import { useTheme } from '@/theme';
import { Card, IconButton, SegmentedControl, SettingsRow, Switch, Text } from '@/ui';

export const GOAL_MIN = 1;
export const GOAL_MAX = 20;

/** v2 settings group: one white card, rows separated by a 1px line (flag-hidden rows leave no gap or stray line). */
export function Group({ children }: { children: React.ReactNode }) {
  const c = useTheme();
  const rows = Children.toArray(children);
  return (
    <Card padding={0} style={{ paddingHorizontal: 14, paddingVertical: 2 }}>
      {rows.map((row, i) => (
        <View key={i} style={{ borderTopWidth: i === 0 ? 0 : 1, borderTopColor: c.line }}>
          {row}
        </View>
      ))}
    </Card>
  );
}

/** Switch rows of "Calm and privacy". All controls are disabled while a save is in flight. */
export function QuietRow({ value, onChange, disabled }: { value: boolean; onChange: (v: boolean) => void; disabled?: boolean }) {
  const { t } = useTranslation();
  return <SettingsRow label={t('profile.quietMode')} sublabel={t('profile.quietModeHint')} trailing={<Switch value={value} onValueChange={onChange} label={t('profile.quietMode')} disabled={disabled} />} />;
}

export function GraceRow({ value, onChange, disabled }: { value: boolean; onChange: (v: boolean) => void; disabled?: boolean }) {
  const { t } = useTranslation();
  return <SettingsRow label={t('profile.graceDays')} sublabel={t('profile.graceDaysHint')} trailing={<Switch value={value} onValueChange={onChange} label={t('profile.graceDays')} disabled={disabled} />} />;
}

/** Daily goal stepper, 1 to 20 phrases. */
export function GoalRow({ value, onChange, disabled }: { value: number; onChange: (v: number) => void; disabled?: boolean }) {
  const { t } = useTranslation();
  return (
    <SettingsRow
      label={t('home.dailyGoal')}
      sublabel={t('profile.dailyGoalHint')}
      trailing={
        <View accessible={false} style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
          <IconButton icon="minus" round label={t('profile.goalLess')} disabled={disabled || value <= GOAL_MIN} onPress={() => onChange(value - 1)} />
          <Text weight="semibold" accessibilityLabel={`${t('home.dailyGoal')}: ${value}`} style={{ minWidth: 24, textAlign: 'center', fontVariant: ['tabular-nums'] }}>
            {value}
          </Text>
          <IconButton icon="plus" round label={t('profile.goalMore')} disabled={disabled || value >= GOAL_MAX} onPress={() => onChange(value + 1)} />
        </View>
      }
    />
  );
}

/** "Live sessions" teacher preference. Private: only the learner sees it. */
export function TeacherPrefRow({ value, onChange, disabled }: { value: TeacherPreference; onChange: (v: TeacherPreference) => void; disabled?: boolean }) {
  const { t } = useTranslation();
  return (
    <View style={{ paddingVertical: 12, gap: 8, opacity: disabled ? 0.6 : 1 }} pointerEvents={disabled ? 'none' : 'auto'}>
      <Text weight="medium">{t('profile.teacherPref')}</Text>
      <SegmentedControl
        label={t('profile.teacherPref')}
        value={value}
        onChange={onChange}
        options={[
          { value: 'any', label: t('profile.teacherAny') },
          { value: 'women', label: t('profile.teacherWomen') },
          { value: 'men', label: t('profile.teacherMen') },
        ]}
      />
      <Text variant="sm" tone="muted">
        {t('profile.teacherPrivate')}
      </Text>
    </View>
  );
}
