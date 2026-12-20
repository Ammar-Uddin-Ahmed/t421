import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { View } from 'react-native';

import { ApiError } from '@/api/client';
import { SpeechApi, type VoiceCheck, type VoiceRecording, type VoiceStatus, type WordStatus } from '@/api/speech';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { useVoiceRecorder } from '@/hooks/useVoiceRecorder';
import { currentLanguage } from '@/i18n';
import { useTheme } from '@/theme';
import { Button, Card, Text, TextField } from '@/ui';

/**
 * Shared pieces of the speech screens (recite.tsx, pronounce.tsx): the F-091 consent card, a recording with its word
 * check (F-017, F-036) and teacher feedback (F-016), and the voice command button (F-065).
 * "Recitation accuracy" counts words heard; it is never presented as a tajweed score.
 */

export const VOICE_KEYS = { status: ['voice-status'], recordings: ['voice-recordings'] } as const;

export function errorText(e: unknown, fallback: string): string {
  return e instanceof ApiError && !e.isNetwork ? e.message : fallback;
}

export function ConsentCard({ status }: { status: VoiceStatus }) {
  const { t } = useTranslation();
  const qc = useQueryClient();
  const [busy, setBusy] = useState(false);

  if (status.is_minor) {
    return (
      <Card testID="voice-child-notice">
        <Text role="alert">{status.notice ?? t('speech.childNotice')}</Text>
      </Card>
    );
  }

  const change = async (optIn: boolean) => {
    setBusy(true);
    try {
      await SpeechApi.consent(optIn);
      await qc.invalidateQueries({ queryKey: VOICE_KEYS.status });
    } finally {
      setBusy(false);
    }
  };

  if (status.opted_in) {
    return (
      <View style={{ gap: 6 }}>
        <Text variant="sm" tone="muted">{t('speech.consentIsOn', { service: status.service })}</Text>
        <Button label={t('speech.consentOff')} variant="link" size="sm" onPress={() => change(false)} loading={busy} />
      </View>
    );
  }

  return (
    <Card style={{ gap: 8 }} testID="voice-consent">
      <Text role="heading" weight="semibold">{t('speech.consentTitle')}</Text>
      <Text variant="sm" tone="muted">{t('speech.consentBody', { service: status.service, days: status.retention_days })}</Text>
      <Button label={t('speech.consentOn')} variant="gold" onPress={() => change(true)} loading={busy} />
    </Card>
  );
}

function WordMarkers({ check }: { check: VoiceCheck }) {
  const { t } = useTranslation();
  const c = useTheme();
  const look: Record<WordStatus, { bg: string; fg: string; border: string; strike?: boolean; underline?: boolean }> = {
    correct: { bg: c.okT, fg: c.ok, border: c.okT },
    close: { bg: c.goldT, fg: c.goldD, border: c.goldD },
    wrong: { bg: c.badT, fg: c.bad, border: c.bad },
    skipped: { bg: c.sunk, fg: c.ink2, border: c.line, strike: true },
    extra: { bg: c.sunk, fg: c.ink, border: c.ink2, underline: true },
  };

  return (
    <View style={{ flexDirection: 'row-reverse', flexWrap: 'wrap', gap: 6 }}>
      {check.words.map((w, i) => {
        const word = w.expected ?? w.heard ?? '';
        const s = look[w.status];
        return (
          <View
            key={i}
            testID={`voice-word-${w.status}`}
            accessible
            accessibilityLabel={`${word}, ${t(`speech.status.${w.status}`)}${w.status === 'wrong' && w.heard ? `: ${w.heard}` : ''}`}
            style={{ backgroundColor: s.bg, borderColor: s.border, borderWidth: 1, borderRadius: 8, paddingHorizontal: 8, paddingVertical: 2 }}
          >
            <Text arabic color={s.fg} style={{ fontSize: 20, textDecorationLine: s.strike ? 'line-through' : s.underline ? 'underline' : 'none' }}>
              {word}
            </Text>
          </View>
        );
      })}
    </View>
  );
}

export function RecordingCard({ recording, status }: { recording: VoiceRecording; status: VoiceStatus }) {
  const { t } = useTranslation();
  const qc = useQueryClient();
  const mine = usePhraseAudio(recording.audio_url);
  const reciter = usePhraseAudio(recording.reciter?.url ?? null);
  const [note, setNote] = useState('');
  const [busy, setBusy] = useState<'check' | 'send' | 'delete' | null>(null);
  const [error, setError] = useState<string | null>(null);
  const check = recording.check;
  const submission = recording.submission;

  const run = async (kind: 'check' | 'send' | 'delete', action: () => Promise<unknown>) => {
    setBusy(kind);
    setError(null);
    try {
      await action();
      await qc.invalidateQueries({ queryKey: VOICE_KEYS.recordings });
    } catch (e) {
      setError(errorText(e, t('common.errorBody')));
    } finally {
      setBusy(null);
    }
  };

  return (
    <Card style={{ gap: 10 }} testID="voice-recording">
      <Text role="heading" weight="semibold">{recording.reference}</Text>
      <Text variant="sm" tone="muted">{t('speech.expires', { date: new Date(recording.expires_at).toLocaleDateString(currentLanguage()) })}</Text>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
        <Button label={t('speech.yourRecording')} icon="play-fill" variant="quiet" size="sm" onPress={() => (mine.playing ? mine.stop() : mine.play())} />
        {recording.reciter ? (
          <Button label={`${t('speech.compare')}: ${recording.reciter.reciter}`} icon="speaker" variant="quiet" size="sm" testID="voice-reciter" onPress={() => (reciter.playing ? reciter.stop() : reciter.play())} />
        ) : null}
      </View>

      {check ? (
        <View style={{ gap: 6 }} testID="voice-check">
          {check.confidence === 'low' ? <Text role="alert">{t('speech.lowConfidence')}</Text> : null}
          <Text weight="semibold" testID="voice-accuracy">
            {recording.kind === 'recitation' ? t('speech.accuracy') : t('speech.wordAccuracy')}: {check.accuracy}%
          </Text>
          {check.fluency !== null ? <Text variant="sm">{t('speech.pace')}: {check.fluency} / 100</Text> : null}
          <Text variant="sm" tone="muted">{t('speech.notTajweed')}</Text>
          <WordMarkers check={check} />
        </View>
      ) : status.can_check ? (
        <Button label={t('speech.checkWords')} variant="quiet" loading={busy === 'check'} onPress={() => run('check', () => SpeechApi.check(recording.id))} />
      ) : (
        <Text variant="sm" tone="muted">{t('speech.notChecked')}</Text>
      )}

      {submission?.status === 'reviewed' ? (
        <View style={{ gap: 4 }} testID="voice-feedback">
          <Text weight="semibold">{t('speech.feedbackFrom', { name: submission.teacher ?? '' })}</Text>
          {submission.teacher_score !== null ? <Text>{submission.teacher_score_label}: {submission.teacher_score} / 100</Text> : null}
          {submission.feedback ? <Text>{submission.feedback}</Text> : null}
        </View>
      ) : submission ? (
        <Text variant="sm" tone="muted" testID="voice-sent">{t('speech.sent', { name: submission.teacher ?? '' })}</Text>
      ) : (
        <View style={{ gap: 6 }}>
          <TextField label={t('speech.noteLabel')} value={note} onChangeText={setNote} />
          <Button label={t('speech.send')} variant="gold" loading={busy === 'send'} onPress={() => run('send', () => SpeechApi.submit(recording.id, note.trim()))} />
        </View>
      )}
      {error ? <Text role="alert" tone="bad">{error}</Text> : null}
      <Button label={t('speech.delete')} variant="link" size="sm" loading={busy === 'delete'} onPress={() => run('delete', () => SpeechApi.remove(recording.id))} />
    </Card>
  );
}

/** F-065: press, say one command, press again. open lessons / home navigate; next / repeat go to `onCommand`. */
export function VoiceCommandButton({ status, onCommand }: { status: VoiceStatus; onCommand?: (command: 'next' | 'repeat') => void }) {
  const { t } = useTranslation();
  const recorder = useVoiceRecorder();
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');

  if (!status.voice_commands || !status.can_check) return null;

  const toggle = async () => {
    if (!recorder.recording) {
      const ok = await recorder.start();
      setMessage(ok ? t('speech.listening') : t('speech.micDenied'));
      return;
    }
    const audio = await recorder.stop();
    if (!audio) return;
    setBusy(true);
    try {
      const res = await SpeechApi.command(audio, currentLanguage());
      if (!res.command) {
        setMessage(t('speech.notUnderstood'));
      } else {
        setMessage(`${t('speech.heard')} ${res.transcript}`);
        if (res.command === 'open_lessons') router.push('/courses');
        else if (res.command === 'home') router.push('/');
        else onCommand?.(res.command as 'next' | 'repeat');
      }
    } catch (e) {
      setMessage(errorText(e, t('common.errorBody')));
    } finally {
      setBusy(false);
    }
  };

  return (
    <View style={{ gap: 4 }} testID="voice-command">
      <Button label={recorder.recording ? t('speech.stopListening') : t('speech.voiceCommand')} icon="mic" variant="quiet" loading={busy} onPress={toggle} />
      {message ? <Text variant="sm" tone="muted" accessibilityLiveRegion="polite">{message}</Text> : null}
    </View>
  );
}
