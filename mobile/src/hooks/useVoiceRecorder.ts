import { RecordingPresets, requestRecordingPermissionsAsync, setAudioModeAsync, useAudioRecorder } from 'expo-audio';
import { useCallback, useRef, useState } from 'react';

import type { RecordedAudio } from '@/api/speech';

/**
 * One microphone recording with expo-audio (Android, iOS and the web build). `start` asks for the microphone the first
 * time; `stop` returns the file (a blob: URL on the web). Nothing is uploaded here.
 */
export function useVoiceRecorder() {
  const recorder = useAudioRecorder(RecordingPresets.HIGH_QUALITY);
  const [recording, setRecording] = useState(false);
  const [denied, setDenied] = useState(false);
  const startedAt = useRef(0);

  const start = useCallback(async (): Promise<boolean> => {
    const permission = await requestRecordingPermissionsAsync();
    if (!permission.granted) {
      setDenied(true);
      return false;
    }
    await setAudioModeAsync({ allowsRecording: true, playsInSilentMode: true });
    await recorder.prepareToRecordAsync();
    recorder.record();
    startedAt.current = Date.now();
    setRecording(true);
    return true;
  }, [recorder]);

  const stop = useCallback(async (): Promise<RecordedAudio | null> => {
    await recorder.stop();
    setRecording(false);
    await setAudioModeAsync({ allowsRecording: false, playsInSilentMode: true });
    return recorder.uri ? { uri: recorder.uri, durationMs: Date.now() - startedAt.current } : null;
  }, [recorder]);

  return { start, stop, recording, denied };
}
