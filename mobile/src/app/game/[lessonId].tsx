import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useGame, usePlayGame } from '@/api/hooks';
import type { GameResult, GameRound } from '@/api/types';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Button, Card, Chip, Text } from '@/ui';

/**
 * F-086 word match: pick the meaning of each reviewed phrase of a lesson. Graded on the server; practice only, so no points.
 * Each new round remounts the board (key), so no state has to be reset by hand.
 */
export default function GameScreen() {
  const { t } = useTranslation();
  const { lessonId } = useLocalSearchParams<{ lessonId: string }>();
  const id = Number(lessonId);
  const game = useGame(id);
  const [round, setRound] = useState(0);

  if (game.isLoading) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (!game.data) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Error error={game.error} onRetry={() => game.refetch()} />
      </V2Screen>
    );
  }

  return (
    <V2Screen edges={['bottom']}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('engage.wordMatch')} size="h2" />
        <Text tone="muted">{t('engage.wordMatchLead')}</Text>
        {game.data.best ? <Text tone="muted">{t('engage.best', game.data.best)}</Text> : null}
        <Board
          key={round}
          lessonId={id}
          round={game.data}
          onAgain={() => {
            void game.refetch();
            setRound((n) => n + 1);
          }}
        />
      </View>
    </V2Screen>
  );
}

function Board({ lessonId, round, onAgain }: { lessonId: number; round: GameRound; onAgain: () => void }) {
  const { t } = useTranslation();
  const play = usePlayGame(lessonId);
  const [answers, setAnswers] = useState<Record<number, string>>({});
  const [result, setResult] = useState<GameResult | null>(null);
  const checked = new Map((result?.results ?? []).map((r) => [r.id, r]));

  const submit = () => play.mutate(answers, { onSuccess: setResult });

  return (
    <View style={{ gap: 16 }}>
      {result ? (
        <Card style={{ gap: 6 }} testID="game-result">
          <Text variant="h3" accessibilityLiveRegion="polite">{t('engage.matched', { correct: result.correct, total: result.total })}</Text>
          <Text>{result.correct === result.total ? t('engage.allCorrect') : t('engage.tryAgain')}</Text>
        </Card>
      ) : null}

      {round.phrases.map((phrase, i) => {
        const check = checked.get(phrase.id);
        return (
          <Card key={phrase.id} style={{ gap: 10 }} testID={`game-phrase-${i}`}>
            <Text variant="h3" arabic style={{ writingDirection: 'rtl', textAlign: 'right' }}>{phrase.text_ar}</Text>
            {phrase.transliteration ? <Text tone="muted">{phrase.transliteration}</Text> : null}
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }} accessibilityRole="radiogroup" accessibilityLabel={t('engage.meaningOf', { n: i + 1 })}>
              {round.meanings.map((meaning) => (
                <Chip
                  key={meaning}
                  label={meaning}
                  selected={answers[phrase.id] === meaning}
                  onPress={result ? undefined : () => setAnswers((a) => ({ ...a, [phrase.id]: meaning }))}
                />
              ))}
            </View>
            {check ? (
              <Text tone={check.correct ? 'ok' : 'muted'}>{check.correct ? t('engage.correct') : t('engage.answer', { meaning: check.meaning })}</Text>
            ) : null}
          </Card>
        );
      })}

      {result ? (
        <Button label={t('engage.playAgain')} icon="refresh" variant="gold" press full onPress={onAgain} />
      ) : (
        <Button label={t('engage.check')} variant="gold" press full loading={play.isPending} onPress={submit} testID="game-check" />
      )}
    </View>
  );
}
