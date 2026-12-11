import { useLocalSearchParams } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { usePhrases } from '@/api/hooks';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Button, Card, Text } from '@/ui';

/**
 * How long each step stays on screen while playing hands-free: the Arabic (a phrase without a recording), the pause
 * after a recording to say it aloud, then the meaning.
 */
const ARABIC_MS = 3500;
const PAUSE_MS = 2000;
const MEANING_MS = 2500;

/**
 * F-041 listen mode: the lesson's reviewed phrases one after another, hands-free, as on the websites.
 * A phrase with a recording plays it, pauses to let the learner repeat, then shows the meaning; a phrase without one
 * stays on screen for a fixed time instead.
 */
export default function ListenScreen() {
  const { t } = useTranslation();
  const { lessonId } = useLocalSearchParams<{ lessonId: string }>();
  const q = usePhrases(Number(lessonId));
  const [index, setIndex] = useState(0);
  const [playing, setPlaying] = useState(false);
  const [showMeaning, setShowMeaning] = useState(false);
  /** The current phrase's recording has finished (or failed) during this pass. */
  const [heard, setHeard] = useState(false);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const phrases = q.data?.phrases ?? [];
  const { available: hasAudio, play: playAudio, stop: stopAudio } = usePhraseAudio(phrases[index]?.audio_url, () =>
    setHeard(true),
  );
  const waitingForAudio = playing && !showMeaning && hasAudio && !heard;

  useEffect(() => {
    if (waitingForAudio) playAudio().catch(() => setHeard(true));
  }, [waitingForAudio, playAudio]);

  useEffect(() => {
    if (timer.current) clearTimeout(timer.current);
    if (!playing || waitingForAudio) return;
    timer.current = setTimeout(() => {
      if (!showMeaning) {
        setShowMeaning(true);
      } else if (index + 1 < phrases.length) {
        setShowMeaning(false);
        setHeard(false);
        setIndex(index + 1);
      } else {
        setPlaying(false);
      }
    }, showMeaning ? MEANING_MS : hasAudio ? PAUSE_MS : ARABIC_MS);
    return () => {
      if (timer.current) clearTimeout(timer.current);
    };
  }, [playing, waitingForAudio, showMeaning, hasAudio, index, phrases.length]);

  const toggle = () => {
    if (playing) stopAudio();
    setHeard(false);
    setShowMeaning(false);
    setPlaying((p) => !p);
  };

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

  const current = phrases[index];
  const go = (step: number) => {
    stopAudio();
    setHeard(false);
    setShowMeaning(false);
    setIndex((i) => (i + step + phrases.length) % phrases.length);
  };

  return (
    <V2Screen edges={['bottom']}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('listen.title')} size="h2" />
        <Text tone="muted">{t('listen.lead')}</Text>
        {!current ? (
          <Card testID="listen-empty">
            <V2Empty icon="speaker" title={t('listen.none')} body={t('listen.noneBody')} />
          </Card>
        ) : (
          <>
            <Card style={{ gap: 10 }} testID="listen-player">
              <Text variant="sm" tone="muted">{t('listen.position', { n: index + 1, total: phrases.length })}</Text>
              <View accessibilityLiveRegion="polite" style={{ gap: 6 }}>
                <Text variant="h1" arabic style={{ writingDirection: 'rtl', textAlign: 'right' }} testID="listen-arabic">{current.text_ar}</Text>
                {current.transliteration ? <Text tone="muted">{current.transliteration}</Text> : null}
                {showMeaning ? <Text variant="h3" testID="listen-meaning">{current.meaning}</Text> : null}
              </View>
              <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
                <Button label={t('listen.previous')} variant="quiet" press onPress={() => go(-1)} />
                <Button
                  label={playing ? t('listen.pause') : t('listen.playAll')}
                  variant="gold"
                  icon={playing ? 'pause' : 'play-fill'}
                  press
                  testID="listen-toggle"
                  onPress={toggle}
                />
                <Button label={t('listen.next')} variant="quiet" press testID="listen-next" onPress={() => go(1)} />
              </View>
              {!hasAudio ? <Text variant="sm" tone="muted">{t('speaking.noAudio')}</Text> : null}
              <Text variant="sm" tone="muted" testID="listen-audio-note">{t('listen.audioNote')}</Text>
            </Card>
            <Card style={{ gap: 10 }} testID="listen-list">
              {phrases.map((p) => (
                <View key={p.id} accessible style={{ gap: 2 }}>
                  <Text variant="h3" arabic style={{ writingDirection: 'rtl', textAlign: 'right' }}>{p.text_ar}</Text>
                  <Text variant="sm" tone="muted">{p.meaning}</Text>
                </View>
              ))}
            </Card>
          </>
        )}
      </View>
    </V2Screen>
  );
}
