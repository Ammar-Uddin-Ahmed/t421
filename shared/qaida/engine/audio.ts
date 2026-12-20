/**
 * One audio interface, with a web implementation (HTMLAudioElement) and a mobile one (expo-audio).
 * Never the Web Speech API or expo-speech: every sound is a recorded file.
 */
export interface AudioService {
  /** Stops whatever is playing, then plays this file. Resolves when it ends or is stopped. */
  play(file: string): Promise<void>;
  stop(): void;
  /** 1 is normal; the slow-repeat button uses SLOW_RATE. */
  setRate(rate: number): void;
}

export const SLOW_RATE = 0.7;

/** A scholar-approved recording the server has for an item. */
export interface ApprovedRecording {
  url: string;
  /** Changes when the approved recording is replaced, so a stale cache is not used. */
  version: string;
}

export type AudioSource =
  | { kind: 'cached'; file: string }
  | { kind: 'remote'; url: string; cacheAs: string }
  | { kind: 'bundled'; file: string };

/**
 * Which recording to play:
 * 1. An approved server recording already cached on the device (same version): the same voice offline.
 * 2. Online with an approved server recording: download it (and cache it as cacheAs).
 * 3. Otherwise the bundled file. Bundled files ship only once validate:release has passed, so they are reviewed too.
 */
export function chooseSource(
  file: string,
  opts: { approved?: ApprovedRecording | null; online: boolean; cachedVersion?: string | null },
): AudioSource {
  const { approved, online, cachedVersion } = opts;
  const cacheAs = approved ? `${file.replace(/\.mp3$/, '')}.${approved.version}.mp3` : '';
  if (approved && cachedVersion === approved.version) return { kind: 'cached', file: cacheAs };
  if (approved && online) return { kind: 'remote', url: approved.url, cacheAs };
  return { kind: 'bundled', file };
}
