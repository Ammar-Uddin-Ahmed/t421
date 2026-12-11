import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { LearnerAnalytics, Mission } from '@/api/types';
import { useAppAccent } from '@/theme';
import { Card, Meter, Text } from '@/ui';

/** F-115 one learner's analytics: KPIs, a lessons-per-week chart (with a text equivalent), exams, attendance, next steps. */
export function LearnerAnalyticsView({ a }: { a: LearnerAnalytics }) {
  const { t } = useTranslation();
  const kpis: [string, string, string][] = [
    ['learning_minutes', t('platform.learningTime'), t('platform.minutes', { n: a.learning_minutes })],
    ['lessons_completed', t('platform.lessonsCompleted'), String(a.lessons_completed)],
    ['active_days', t('platform.activeDays'), String(a.active_days)],
    ['quiz', t('platform.quizAverage'), a.quiz.average_percent === null ? '—' : `${a.quiz.average_percent}%`],
  ];
  const accent = useAppAccent();
  const maxWeek = Math.max(1, ...a.weekly_lessons.map((w) => w.lessons));

  return (
    <View style={{ gap: 12 }} testID="learner-analytics">
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
        {kpis.map(([key, label, value]) => (
          <Card key={key} padding={12} style={{ flexBasis: '47%', flexGrow: 1 }} accessibilityLabel={`${label}: ${value}`} testID={`stat-${key}`}>
            <Text variant="sm" tone="muted">{label}</Text>
            <Text variant="h2">{value}</Text>
          </Card>
        ))}
      </View>

      <Card style={{ gap: 8 }}>
        <Text variant="h3" accessibilityRole="header">{t('platform.lessonsPerWeek')}</Text>
        <View style={{ flexDirection: 'row', alignItems: 'flex-end', gap: 6, height: 90 }}>
          {a.weekly_lessons.map((w) => (
            <View key={w.week_start} style={{ flex: 1, alignItems: 'center', gap: 2 }} accessible accessibilityLabel={t('platform.weekBar', { week: w.week_start, n: w.lessons })}>
              <Text variant="cap" tone="muted">{String(w.lessons)}</Text>
              <View style={{ width: '100%', height: Math.max(2, Math.round((w.lessons * 64) / maxWeek)), borderTopLeftRadius: 4, borderTopRightRadius: 4, backgroundColor: accent }} />
            </View>
          ))}
        </View>
      </Card>

      <Card style={{ gap: 6 }}>
        <Text variant="h3" accessibilityRole="header">{t('platform.exams')}</Text>
        {a.exams.length === 0 ? <Text tone="muted">{t('platform.noExams')}</Text> : null}
        {a.exams.map((e) => (
          <Text key={e.title} testID="exam-result">{`${e.title}: ${e.best_percent}% · ${e.passed ? t('platform.passed') : t('platform.notPassed')}`}</Text>
        ))}
        <Text variant="h3" accessibilityRole="header">{t('platform.attendance')}</Text>
        <Text testID="attendance">
          {a.attendance.rate === null ? t('platform.noClasses') : t('platform.attendanceOf', { attended: a.attendance.attended, held: a.attendance.held, rate: a.attendance.rate })}
        </Text>
      </Card>

      <Card style={{ gap: 6 }}>
        <Text variant="h3" accessibilityRole="header">{t('platform.strengths')}</Text>
        <Text>{a.strengths.length ? a.strengths.join(' · ') : '—'}</Text>
        <Text variant="h3" accessibilityRole="header">{t('platform.toPractise')}</Text>
        <Text testID="weaknesses">{a.weaknesses.length ? a.weaknesses.join(' · ') : '—'}</Text>
      </Card>

      {a.recommendations.length > 0 ? (
        <Card style={{ gap: 6 }} testID="recommendations">
          <Text variant="h3" accessibilityRole="header">{t('platform.nextSteps')}</Text>
          {a.recommendations.map((r) => (
            <Text key={`${r.type}-${r.lesson_id ?? ''}`}>{`• ${r.label}`}</Text>
          ))}
        </Card>
      ) : null}
    </View>
  );
}

/** F-114 one mission: the shared total, team totals by team name, the learner's own part. Never member names. */
export function MissionCard({ m }: { m: Mission }) {
  const { t } = useTranslation();
  const scope = m.family ? t('platform.familyMission') : m.class ?? t('platform.classMission');
  const season = m.season ? ` · ${t(`platform.season.${m.season}`, { defaultValue: m.season })}` : '';

  return (
    <Card style={{ gap: 6 }} testID={`mission-${m.id}`}>
      <Text variant="cap" tone="gold">{`${scope}${season}${m.finished ? ` · ${t('platform.finished')}` : ''}`}</Text>
      <Text variant="h3">{m.title}</Text>
      <Text tone="muted">
        {m.metric === 'lessons'
          ? t('platform.lessonsTogether', { total: m.progress.total, goal: m.goal })
          : t('platform.daysTogether', { total: m.progress.total, goal: m.goal })}
      </Text>
      <Meter value={m.progress.percent} label={m.title} />
      {m.progress.teams.map((team) => (
        <Text key={team.id} weight={m.my_team?.id === team.id ? 'semibold' : undefined}>
          {`${team.name}: ${team.total}${m.my_team?.id === team.id ? ` (${t('platform.yourTeam')})` : ''}`}
        </Text>
      ))}
      {m.my_contribution !== null ? <Text variant="sm" tone="muted" testID="my-contribution">{t('platform.yourPart', { n: m.my_contribution })}</Text> : null}
    </Card>
  );
}
