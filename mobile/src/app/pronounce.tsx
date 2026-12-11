import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Platform, View } from 'react-native';

import { SpeechApi } from '@/api/speech';
import { FeatureGate } from '@/components/FeatureGate';
import { ConsentCard, errorText, RecordingCard, VOICE_KEYS, VoiceCommandButton } from '@/components/SpeechParts';
import { V2Loading, V2Screen } from '@/components/V2Screen';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { useVoiceRecorder } from '@/hooks/useVoiceRecorder';
import { canSpeak, speak } from '@/lib/tts';
import { Button, Card, Switch, Text } from '@/ui';

/**
 * Pronunciation practice (Lisan Pro app; F-036, F-116, F-020). Reviewed phrases from the learner's lessons: listen to
 * the reviewer's recording, read aloud with a device voice (web build only until expo-speech is added), repeat after
 * (hear the phrase, say it, hear yourself: never uploaded), and record for a word check or the teacher.
 */
export default function GuardedPronounce() {
  return (
    <FeatureGate name="voice_scoring" fallback="/">
      <Pronounce />
    </FeatureGate>
  );
}

const wait = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms));

function Pronounce() {
  const { t } = useTranslation();
  const qc = useQueryClient();
  const status = useQuery({ queryKey: VOICE_KEYS.status, queryFn: SpeechApi.status });
  const phrases = useQuery({ queryKey: ['voice-phrases'], queryFn: SpeechApi.phrases });
  const recordings = useQuery({ queryKey: VOICE_KEYS.recordings, queryFn: SpeechApi.recordings });
  const recorder = useVoiceRecorder();
  const [index, setIndex] = useState(0);
  const [young, setYoung] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [localUri, setLocalUri] = useState<string | null>(null);
  const list = phrases.data ?? [];
  const phrase = list.length ? list[index % list.length] : null;
  const model = usePhraseAudio(phrase?.audio_url ?? null);
  const local = usePhraseAudio(localUri);
  const tts = Platform.OS === 'web' && canSpeak('ar');

  if (status.isLoading || phrases.isLoading || !status.data) {
    return (
      <V2Screen edges={[]}>
        <V2Loading />
      </V2Screen>
    );
  }
  const s = status.data;

  const move = (step: number) => {
    setIndex((i) => (i + step + list.length) % list.length);
    setLocalUri(null);
    setMessage('');
  };
  const readAloud = () => (phrase ? speak(phrase.text_ar, 'ar', { pitch: young ? 1.6 : 1, rate: 0.85 }) : Promise.resolve(false));
  const listen = async () => {
    if (phrase?.audio_url && !young) {
      await model.play();
      await wait(2500);
    } else {
      await readAloud();
    }
  };

  const repeatAfter = async () => {
    setError(null);
    await listen();
    const ok = await recorder.start();
    if (!ok) {
      setError(t('speech.micDenied'));
      return;
    }
    setMessage(t('speech.nowYou'));
    await wait(3500);
    const audio = await recorder.stop();
    if (audio) {
      setLocalUri(audio.uri);
      setMessage(t('speech.localOnly'));
    }
  };

  const toggle = async () => {
    if (!recorder.recording) {
      const ok = await recorder.start();
      setMessage(ok ? t('speech.recording') : t('speech.micDenied'));
      return;
    }
    const audio = await recorder.stop();
    if (!audio || !phrase) return;
    if (!s.can_record) {
      setLocalUri(audio.uri);
      setMessage(t('speech.localOnly'));
      return;
    }
    setBusy(true);
    setMessage(s.can_check ? t('speech.checking') : t('speech.saving'));
    try {
      await SpeechApi.record(audio, { kind: 'phrase', phrase_variant_id: phrase.variant_id, check: s.can_check });
      setMessage('');
      await qc.invalidateQueries({ queryKey: VOICE_KEYS.recordings });
    } catch (e) {
      setMessage('');
      setError(errorText(e, t('common.errorBody')));
    } finally {
      setBusy(false);
    }
  };

  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      <Text role="heading" variant="h2">{t('speech.pronounceTitle')}</Text>
      <Text tone="muted">{t('speech.pronounceIntro')}</Text>
      <VoiceCommandButton status={s} onCommand={(c) => (c === 'next' ? move(1) : listen())} />
      <ConsentCard status={s} />

      {phrase ? (
        <Card style={{ gap: 10 }}>
          <Text variant="sm" tone="muted">
            {phrase.lesson} · {t('speech.phraseOf', { n: (index % list.length) + 1, m: list.length })}
          </Text>
          <Text arabic testID="voice-phrase" style={{ fontSize: 34, lineHeight: 52, textAlign: 'center' }}>{phrase.text_ar}</Text>
          {phrase.transliteration ? <Text align="center" tone="muted">{phrase.transliteration}</Text> : null}
          <Text align="center" weight="semibold">{phrase.meaning}</Text>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, justifyContent: 'center' }}>
            {phrase.audio_url ? <Button label={t('speech.listen')} icon="speaker" variant="quiet" onPress={() => model.play()} /> : null}
            {tts ? <Button label={t('speech.readAloud')} icon="speaker" variant="quiet" testID="voice-read-aloud" onPress={readAloud} /> : null}
            {phrase.audio_url || tts ? <Button label={t('speech.repeatAfter')} variant="quiet" testID="voice-repeat-after" onPress={repeatAfter} /> : null}
          </View>
          {tts ? <Switch label={t('speech.youngVoice')} value={young} onValueChange={setYoung} /> : <Text variant="sm" tone="muted">{t('speech.readAloudPending')}</Text>}
          <Button
            label={recorder.recording ? t('speech.stop') : s.can_record ? t('speech.record') : t('speech.recordLocal')}
            icon="mic"
            variant={recorder.recording ? 'ink' : 'gold'}
            size="lg"
            full
            loading={busy}
            testID="voice-record"
            onPress={toggle}
          />
          {localUri ? <Button label={t('speech.play')} icon="play-fill" variant="quiet" onPress={() => local.play()} /> : null}
          {message ? <Text variant="sm" tone="muted" accessibilityLiveRegion="polite">{message}</Text> : null}
          {error ? <Text role="alert" tone="bad">{error}</Text> : null}
          <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
            <Button label={t('speech.previous')} variant="link" size="sm" onPress={() => move(-1)} />
            <Button label={t('speech.next')} variant="link" size="sm" onPress={() => move(1)} />
          </View>
        </Card>
      ) : (
        <Card>
          <Text>{t('speech.noPhrases')}</Text>
        </Card>
      )}

      <Text role="heading" weight="semibold">{t('speech.yourRecordings')}</Text>
      {(recordings.data ?? []).filter((r) => r.kind === 'phrase').length === 0 ? <Text tone="muted">{t('speech.none')}</Text> : null}
      {(recordings.data ?? [])
        .filter((r) => r.kind === 'phrase')
        .map((r) => (
          <RecordingCard key={r.id} recording={r} status={s} />
        ))}
    </V2Screen>
  );
}
