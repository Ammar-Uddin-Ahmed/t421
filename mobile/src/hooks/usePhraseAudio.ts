import { useAudioPlayer, useAudioPlayerStatus } from 'expo-audio';
import { useCallback, useEffect, useRef } from 'react';

import { resolveMediaUrl } from '@/lib/media';

/** Playback rates the websites use: normal, and "Slow down" in the phrase practice. */
export const NORMAL_RATE = 1;
export const SLOW_RATE = 0.65;

/**
 * One phrase recording (a short-lived signed URL from the API). The player is rebuilt when the URL changes and released
 * on unmount. `available` is false when the phrase has no recording; `play` then does nothing.
 * `onEnd` runs when a playback finishes or fails.
 */
export function usePhraseAudio(url: string | null | undefined, onEnd?: () => void) {
  const source = url ? resolveMediaUrl(url) : null;
  const player = useAudioPlayer(source);
  const status = useAudioPlayerStatus(player);
  const onEndRef = useRef(onEnd);

  useEffect(() => {
    onEndRef.current = onEnd;
  });

  useEffect(() => {
    const sub = player.addListener('playbackStatusUpdate', (s) => {
      if (s.didJustFinish || s.error) onEndRef.current?.();
    });
    return () => sub.remove();
  }, [player]);

  const play = useCallback(
    async (rate: number = NORMAL_RATE) => {
      if (!source) return;
      player.setPlaybackRate(rate);
      await player.seekTo(0);
      player.play();
    },
    [player, source],
  );

  const stop = useCallback(() => {
    if (source) player.pause();
  }, [player, source]);

  return {
    available: !!source,
    play,
    stop,
    playing: status.playing,
    error: !!status.error,
  };
}
