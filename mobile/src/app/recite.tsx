import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { View } from 'react-native';

import { SpeechApi, type VoiceAyat } from '@/api/speech';
import { FeatureGate } from '@/components/FeatureGate';
import { ConsentCard, errorText, RecordingCard, VOICE_KEYS, VoiceCommandButton } from '@/components/SpeechParts';
import { V2Loading, V2Screen } from '@/components/V2Screen';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { useVoiceRecorder } from '@/hooks/useVoiceRecorder';
import { Button, Card, Text, TextField } from '@/ui';

/**
 * Recite and check (Lisan Quran app; F-016, F-017, F-018 as recitation accuracy only, F-022). The ayat come from the
 * imported Tanzil text. Adults who opted in get wrong, skipped and extra words after each recording; everyone can send
 * a recording to their teacher, who scores tajweed. Child accounts record on the device only (F-091). Off unless
 * voice_scoring is on.
 */
export default function GuardedRecite() {
  return (
    <FeatureGate name="voice_scoring" fallback="/">
      <Recite />
    </FeatureGate>
  );
}

function Recite() {
  const { t } = useTranslation();
  const qc = useQueryClient();
  const status = useQuery({ queryKey: VOICE_KEYS.status, queryFn: SpeechApi.status });
  const recordings = useQuery({ queryKey: VOICE_KEYS.recordings, queryFn: SpeechApi.recordings });
  const recorder = useVoiceRecorder();
  const searchRecorder = useVoiceRecorder();
  const [surah, setSurah] = useState('1');
  const [from, setFrom] = useState('1');
  const [to, setTo] = useState('1');
  const [ayat, setAyat] = useState<VoiceAyat | null>(null);
  const [message, setMessage] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [localUri, setLocalUri] = useState<string | null>(null);
  const [search, setSearch] = useState<{ transcript: string; results: { surah: number; ayah: number; text: string }[] } | null>(null);
  const reciter = usePhraseAudio(ayat?.reciter?.url ?? null);
  const local = usePhraseAudio(localUri);

  if (status.isLoading || !status.data) {
    return (
      <V2Screen edges={[]}>
        <V2Loading />
      </V2Screen>
    );
  }
  const s = status.data;

  const load = async (sv = surah, fv = from, tv = to) => {
    setError(null);
    setAyat(null);
    try {
      setAyat(await SpeechApi.ayat(Number(sv), Number(fv), Math.max(Number(fv), Number(tv))));
    } catch (e) {
      setError(errorText(e, t('common.errorBody')));
    }
  };

  const toggle = async () => {
    if (!recorder.recording) {
      const ok = await recorder.start();
      setMessage(ok ? t('speech.recording') : t('speech.micDenied'));
      return;
    }
    const audio = await recorder.stop();
    if (!audio || !ayat) return;
    if (!s.can_record) {
      setLocalUri(audio.uri);
      setMessage(t('speech.localOnly'));
      return;
    }
    setBusy(true);
    setMessage(s.can_check ? t('speech.checking') : t('speech.saving'));
    try {
      await SpeechApi.record(audio, { kind: 'recitation', surah: ayat.surah, ayah_from: ayat.from, ayah_to: ayat.to, check: s.can_check });
      setMessage('');
      await qc.invalidateQueries({ queryKey: VOICE_KEYS.recordings });
    } catch (e) {
      setMessage('');
      setError(errorText(e, t('common.errorBody')));
    } finally {
      setBusy(false);
    }
  };

  const toggleSearch = async () => {
    if (!searchRecorder.recording) {
      await searchRecorder.start();
      return;
    }
    const audio = await searchRecorder.stop();
    if (!audio) return;
    try {
      setSearch(await SpeechApi.search(audio));
    } catch (e) {
      setError(errorText(e, t('common.errorBody')));
    }
  };

  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      <Text role="heading" variant="h2">{t('speech.reciteTitle')}</Text>
      <Text tone="muted">{t('speech.reciteIntro')}</Text>
      <VoiceCommandButton status={s} onCommand={(c) => (c === 'repeat' && ayat?.reciter ? reciter.play() : undefined)} />
      <ConsentCard status={s} />

      <Card style={{ gap: 10 }}>
        <View style={{ flexDirection: 'row', gap: 8 }}>
          <View style={{ flex: 1 }}><TextField label={t('speech.surah')} value={surah} onChangeText={setSurah} keyboardType="number-pad" /></View>
          <View style={{ flex: 1 }}><TextField label={t('speech.from')} value={from} onChangeText={setFrom} keyboardType="number-pad" /></View>
          <View style={{ flex: 1 }}><TextField label={t('speech.to')} value={to} onChangeText={setTo} keyboardType="number-pad" /></View>
        </View>
        <Button label={t('speech.showVerses')} variant="quiet" onPress={() => load()} />
        {ayat ? (
          <View style={{ gap: 8 }}>
            <Text quran testID="voice-ayat" style={{ fontSize: 24, lineHeight: 44, textAlign: 'right', writingDirection: 'rtl' }}>{ayat.text}</Text>
            <Text variant="sm" tone="muted">{ayat.credit}</Text>
            {ayat.reciter ? (
              <Button label={`${t('speech.compare')}: ${ayat.reciter.reciter}`} icon="speaker" variant="quiet" testID="voice-reciter" onPress={() => (reciter.playing ? reciter.stop() : reciter.play())} />
            ) : null}
            <Button
              label={recorder.recording ? t('speech.stop') : s.can_record ? t('speech.record') : t('speech.recordLocal')}
              icon="mic"
              variant={recorder.recording ? 'ink' : 'gold'}
              size="lg"
              full
              loading={busy}
              testID="voice-record"
              accessibilityLabel={recorder.recording ? t('speech.stop') : t('speech.record')}
              onPress={toggle}
            />
            {localUri ? <Button label={t('speech.play')} icon="play-fill" variant="quiet" onPress={() => local.play()} /> : null}
          </View>
        ) : null}
        {message ? <Text variant="sm" tone="muted" accessibilityLiveRegion="polite">{message}</Text> : null}
        {error ? <Text role="alert" tone="bad">{error}</Text> : null}
      </Card>

      {s.voice_commands && s.can_check ? (
        <Card style={{ gap: 8 }} testID="voice-search">
          <Text role="heading" weight="semibold">{t('speech.searchTitle')}</Text>
          <Text variant="sm" tone="muted">{t('speech.searchIntro')}</Text>
          <Button label={searchRecorder.recording ? t('speech.searchStop') : t('speech.searchStart')} icon="mic" variant="quiet" onPress={toggleSearch} />
          {search ? (
            <View style={{ gap: 6 }} accessibilityLiveRegion="polite">
              <Text variant="sm" tone="muted">{t('speech.heard')} {search.transcript}</Text>
              {search.results.length === 0 ? <Text>{t('speech.noVerse')}</Text> : null}
              {search.results.map((hit) => (
                <Card key={`${hit.surah}:${hit.ayah}`} style={{ gap: 4 }} testID="voice-search-result">
                  <Text weight="semibold">{hit.surah}:{hit.ayah}</Text>
                  <Text quran style={{ fontSize: 20, lineHeight: 38, textAlign: 'right', writingDirection: 'rtl' }}>{hit.text}</Text>
                  <Button
                    label={t('speech.reciteThis')}
                    variant="link"
                    size="sm"
                    onPress={() => {
                      setSurah(String(hit.surah));
                      setFrom(String(hit.ayah));
                      setTo(String(hit.ayah));
                      load(String(hit.surah), String(hit.ayah), String(hit.ayah));
                    }}
                  />
                </Card>
              ))}
            </View>
          ) : null}
        </Card>
      ) : null}

      <Text role="heading" weight="semibold">{t('speech.yourRecordings')}</Text>
      {(recordings.data ?? []).filter((r) => r.kind === 'recitation').length === 0 ? <Text tone="muted">{t('speech.none')}</Text> : null}
      {(recordings.data ?? [])
        .filter((r) => r.kind === 'recitation')
        .map((r) => (
          <RecordingCard key={r.id} recording={r} status={s} />
        ))}
    </V2Screen>
  );
}
