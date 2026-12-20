import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Quiz, QuizResult } from '@/api/types';
import { onDark } from '@/theme';
import { Button, Card, Chip, HeroPanel, IconTile, Meter, ProgressRing, RadioOption, Text } from '@/ui';

import { OrnamentEyebrow, TwoToneHeading } from './Riwaq';

/** Presentational quiz questions (plain props; the screen owns the hooks). */
export function QuizQuestionsView({ quiz, answers, onAnswer }: { quiz: Quiz; answers: Record<number, number>; onAnswer: (questionId: number, index: number) => void }) {
  const { t } = useTranslation();
  const answered = Object.keys(answers).length;
  return (
    <View style={{ gap: 16 }}>
      <View style={{ gap: 8 }}>
        <TwoToneHeading eyebrow={t('play.quizTitle')} title={quiz.title} size="h2" />
        <View style={{ flexDirection: 'row', gap: 8, flexWrap: 'wrap' }}>
          <Chip label={t('play.passMark', { percent: quiz.pass_percent })} />
          {!quiz.passed && quiz.points_reward > 0 ? <Chip tone="gold" icon="star-fill" label={t('play.reward', { count: quiz.points_reward })} /> : null}
        </View>
        <Meter value={(answered / quiz.questions.length) * 100} tone="gold" label={t('play.question', { current: answered, total: quiz.questions.length })} />
      </View>
      {quiz.questions.map((question, i) => (
        <View key={question.id} role="radiogroup" style={{ gap: 8 }}>
          <OrnamentEyebrow label={t('play.question', { current: i + 1, total: quiz.questions.length })} />
          <Text variant="h3">{question.prompt}</Text>
          {question.options.map((option) => (
            <RadioOption key={option.index} label={option.text} selected={answers[question.id] === option.index} onPress={() => onAnswer(question.id, option.index)} />
          ))}
        </View>
      ))}
    </View>
  );
}

/** Presentational quiz result (mobile-04): score ring, points, level progress, answers, "free to see" line, Continue. */
export function QuizResultView({ quiz, result, onContinue, onRetry }: { quiz: Quiz; result: QuizResult; onContinue: () => void; onRetry: () => void }) {
  const { t } = useTranslation();
  const [showAll, setShowAll] = useState(false);
  const correct = result.results.filter((r) => r.is_correct).length;
  const g = result.gamification;
  const rows = quiz.questions.filter((question) => result.results.some((r) => r.question_id === question.id));
  const shown = showAll ? rows : rows.slice(0, 3);
  return (
    <View style={{ gap: 14 }}>
      <HeroPanel padding={20} style={{ alignItems: 'center', gap: 6, paddingTop: 22 }}>
        <ProgressRing value={result.score_percent} size={100} stroke={9} tone="gold" onPanel label={t('play.score', { percent: result.score_percent })}>
          <Text weight="semibold" tone="onFill" style={{ fontSize: 28, lineHeight: 32, fontVariant: ['tabular-nums'] }}>
            {result.score_percent}%
          </Text>
        </ProgressRing>
        <Text variant="h2" tone="onFill" align="center" style={{ fontSize: 25, lineHeight: 30, marginTop: 6 }}>
          {result.passed ? t('play.passedTitle') : t('play.failedTitle')}
        </Text>
        <Text color={onDark.soft} align="center">
          {t('play.correctCount', { correct, total: result.results.length, percent: result.pass_percent })}
        </Text>
        {!result.passed ? (
          <Text variant="sm" color={onDark.soft} align="center">
            {t('play.failed')}
          </Text>
        ) : null}
        {result.points_awarded > 0 ? (
          <View style={{ marginTop: 6 }}>
            <Chip tone="gold" icon="star-fill" label={t('play.pointsEarned', { count: result.points_awarded })} />
          </View>
        ) : null}
      </HeroPanel>

      <Card padding={14} style={{ flexDirection: 'row', alignItems: 'center', gap: 14 }}>
        <IconTile icon="trophy" tone="gold" size={44} />
        <View style={{ flex: 1, gap: 6 }}>
          <Text weight="semibold" style={{ fontVariant: ['tabular-nums'] }}>
            {t('play.level', { level: g.level })} · {t('play.points', { count: g.points })}
          </Text>
          <Meter value={g.level_progress_percent} tone="gold" label={t('play.toNext', { count: g.points_to_next_level, level: g.level + 1 })} />
          <Text variant="sm" tone="muted">
            {t('play.toNext', { count: g.points_to_next_level, level: g.level + 1 })}
          </Text>
        </View>
      </Card>

      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', minHeight: 44 }}>
        <Text variant="cap" tone="muted">
          {t('play.yourAnswers')}
        </Text>
        {rows.length > 3 && !showAll ? <Button label={t('play.seeAllCount', { count: rows.length })} variant="link" size="sm" onPress={() => setShowAll(true)} /> : null}
      </View>

      <View style={{ gap: 12 }}>
        {shown.map((question) => {
          const r = result.results.find((x) => x.question_id === question.id)!;
          const chosen = question.options.find((o) => o.index === r.chosen_index)?.text;
          const correctText = question.options.find((o) => o.index === r.correct_index)?.text;
          return (
            <View key={question.id} style={{ gap: 8 }}>
              <Text weight="semibold">{question.prompt}</Text>
              <RadioOption
                label={chosen ?? t('play.noAnswer')}
                sublabel={!r.is_correct ? t('play.yourAnswer') : undefined}
                selected
                state={r.is_correct ? 'good' : 'bad'}
                stateLabel={r.is_correct ? t('play.correct') : t('play.incorrect')}
              />
              {!r.is_correct && correctText ? <RadioOption label={correctText} sublabel={t('play.correctAnswer')} state="good" stateLabel={t('play.correct')} /> : null}
              {r.explanation ? (
                <Text variant="sm" tone="muted">
                  {r.explanation}
                </Text>
              ) : null}
            </View>
          );
        })}
      </View>

      <Text variant="sm" tone="muted">
        {t('play.resultsFree')}
      </Text>

      <View style={{ gap: 10 }}>
        <Button label={t('common.continue')} variant="gold" size="lg" press full onPress={onContinue} />
        {!result.passed ? <Button label={t('play.tryAgain')} icon="refresh" variant="quiet" full onPress={onRetry} /> : null}
      </View>
    </View>
  );
}
