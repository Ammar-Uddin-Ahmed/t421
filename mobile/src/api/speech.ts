import { Platform } from 'react-native';

import { ApiError, authHeaders, buildUrl, del, get, post } from './client';

/**
 * Speech and voice API (backend Api\V1\VoiceController; F-016, F-017, F-022, F-036, F-065, F-116, F-091).
 * Uploads are multipart: on the web build the recording is a blob: URL and is read into a Blob first; on Android and
 * iOS the file URI is sent as is.
 */

export type WordStatus = 'correct' | 'close' | 'wrong' | 'skipped' | 'extra';

export type VoiceCheck = {
  words: { expected: string | null; heard: string | null; status: WordStatus }[];
  counts: Record<WordStatus, number>;
  /** Recitation accuracy: share of expected words heard. Never a tajweed score. */
  accuracy: number;
  fluency: number | null;
  long_pauses: number;
  words_per_minute: number | null;
  confidence: 'ok' | 'low';
  measure: 'recitation_accuracy';
};

export type VoiceRecording = {
  id: number;
  kind: 'recitation' | 'phrase';
  reference: string;
  surah: number | null;
  ayah_from: number | null;
  ayah_to: number | null;
  phrase_variant_id: number | null;
  expected_text: string;
  duration_ms: number | null;
  audio_url: string;
  reciter: { url: string; reciter: string } | null;
  created_at: string;
  expires_at: string;
  sent_to_speech_service: boolean;
  transcript: string | null;
  check: VoiceCheck | null;
  submission: {
    id: number;
    status: 'submitted' | 'reviewed';
    note: string | null;
    teacher: string | null;
    teacher_score: number | null;
    teacher_score_label: string;
    feedback: string | null;
    reviewed_at: string | null;
  } | null;
};

export type VoiceStatus = {
  can_record: boolean;
  can_check: boolean;
  opted_in: boolean;
  is_minor: boolean;
  retention_days: number;
  service: string;
  notice: string | null;
  voice_scoring: boolean;
  voice_commands: boolean;
  commands: string[];
};

export type VoiceAyat = { surah: number; from: number; to: number; text: string; credit: string; reciter: { url: string; reciter: string } | null };

export type PracticePhrase = {
  variant_id: number;
  lesson: string;
  meaning: string;
  text_ar: string;
  transliteration: string | null;
  audio_url: string | null;
  accent: string;
};

export type RecordedAudio = { uri: string; durationMs: number };

async function upload<T>(path: string, audio: RecordedAudio, fields: Record<string, string | number | boolean | null | undefined>): Promise<T> {
  const form = new FormData();
  if (Platform.OS === 'web') {
    const blob = await (await fetch(audio.uri)).blob();
    const type = blob.type || 'audio/webm';
    const ext = type.includes('mp4') ? 'm4a' : type.includes('ogg') ? 'ogg' : 'webm';
    form.append('audio', blob, `recording.${ext}`);
  } else {
    const ext = audio.uri.split('.').pop()?.toLowerCase() ?? 'm4a';
    // React Native's FormData takes a { uri, name, type } file descriptor.
    form.append('audio', { uri: audio.uri, name: `recording.${ext}`, type: ext === 'caf' ? 'audio/x-caf' : 'audio/mp4' } as unknown as Blob);
  }
  for (const [key, value] of Object.entries(fields)) {
    if (value !== undefined && value !== null) form.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : String(value));
  }

  let response: Response;
  try {
    response = await fetch(buildUrl(path), { method: 'POST', headers: authHeaders(), body: form });
  } catch {
    throw new ApiError('network', 0);
  }
  const json = await response.json().catch(() => undefined);
  if (!response.ok) {
    const first = json?.errors ? (Object.values(json.errors)[0] as string[] | undefined)?.[0] : undefined;
    throw new ApiError(first ?? json?.message ?? `HTTP ${response.status}`, response.status, json?.errors, json);
  }
  return json as T;
}

export const SpeechApi = {
  status: () => get<{ data: VoiceStatus }>('voice/status').then((r) => r.data),
  consent: (optIn: boolean) => post<{ opted_in: boolean }>('voice/consent', { opt_in: optIn }),
  ayat: (surah: number, from: number, to: number) => get<{ data: VoiceAyat }>('voice/ayat', { surah, from, to }).then((r) => r.data),
  phrases: () => get<{ data: PracticePhrase[] }>('voice/phrases').then((r) => r.data),
  recordings: () => get<{ data: VoiceRecording[] }>('voice/recordings').then((r) => r.data),
  record: (audio: RecordedAudio, fields: { kind: 'recitation' | 'phrase'; surah?: number; ayah_from?: number; ayah_to?: number; phrase_variant_id?: number; check: boolean }) =>
    upload<{ data: VoiceRecording; check_error: string | null }>('voice/recordings', audio, { ...fields, duration_ms: audio.durationMs }),
  check: (id: number) => post<{ data: VoiceRecording }>(`voice/recordings/${id}/check`).then((r) => r.data),
  submit: (id: number, note?: string) => post<{ message: string; data: VoiceRecording }>(`voice/recordings/${id}/submit`, { note: note || null }),
  remove: (id: number) => del<{ message: string }>(`voice/recordings/${id}`),
  search: (audio: RecordedAudio) =>
    upload<{ data: { transcript: string; results: { surah: number; ayah: number; text: string; match: string }[] } }>('voice/search', audio, {}).then((r) => r.data),
  command: (audio: RecordedAudio, language: string) =>
    upload<{ data: { transcript: string; command: string | null } }>('voice/command', audio, { language }).then((r) => r.data),
};
