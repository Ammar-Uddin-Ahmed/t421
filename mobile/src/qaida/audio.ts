import { createAudioPlayer, setAudioModeAsync, type AudioPlayer, type AudioSource } from 'expo-audio';
import { Directory, File, Paths } from 'expo-file-system';
import AsyncStorage from '@react-native-async-storage/async-storage';

import { chooseSource, type ApprovedRecording, type AudioService } from '@qaida/engine';

/**
 * AudioService for the mobile app, on expo-audio. Never expo-speech: every sound is a recorded file, bundled with the
 * app (audioMap.ts), so lessons play with no internet.
 *
 * - One player for every clip; playing a clip always stops the one before it.
 * - Plays with the iPhone silent switch on, does not play in the background, and asks other apps to pause while it
 *   plays (doNotMix). The screen calls stop() when the app leaves the foreground.
 * - A phone call or another interruption pauses the clip: the clip simply counts as finished, nothing gets stuck.
 * - A scholar-approved server recording replaces the bundled file (engine chooseSource), downloaded once and kept in
 *   the app's documents, so the child hears the same voice offline.
 */
export class ExpoAudioService implements AudioService {
  private player: AudioPlayer | null = null;
  private rate = 1;
  private muted = false;
  private finish: (() => void) | null = null;
  private resolved = new Map<string, string>();
  private sub: { remove(): void } | null = null;
  /** The current clip has really started playing (so a later pause means it was stopped, not still loading). */
  private started = false;

  constructor(private bundled: Record<string, number>) {}

  async configure(): Promise<void> {
    await setAudioModeAsync({ playsInSilentMode: true, shouldPlayInBackground: false, interruptionMode: 'doNotMix', allowsRecording: false });
  }

  setMuted(muted: boolean): void {
    this.muted = muted;
    if (muted) this.stop();
  }

  setRate(rate: number): void {
    this.rate = rate;
  }

  stop(): void {
    this.player?.pause();
    const done = this.finish;
    this.finish = null;
    done?.();
  }

  play(file: string): Promise<void> {
    this.stop();
    const source: AudioSource | undefined = this.resolved.get(file) ?? this.bundled[file];
    if (this.muted || source == null) return Promise.resolve();
    return new Promise((resolve) => {
      this.finish = resolve;
      const player = this.ensurePlayer();
      this.started = false;
      player.replace(source);
      player.setPlaybackRate(this.rate, 'high');
      player.play();
    });
  }

  private ensurePlayer(): AudioPlayer {
    if (this.player) return this.player;
    const player = createAudioPlayer(null);
    this.sub = player.addListener('playbackStatusUpdate', (s) => {
      if (s.playing) this.started = true;
      // Finished, or stopped by the system (a call, another app): either way this clip is over.
      if (s.didJustFinish || (this.started && !s.playing && !s.isBuffering)) {
        this.started = false;
        const done = this.finish;
        this.finish = null;
        done?.();
      }
    });
    this.player = player;
    return player;
  }

  release(): void {
    this.stop();
    this.sub?.remove();
    this.player?.remove();
    this.player = null;
  }

  /**
   * Swaps in approved server recordings: a copy already on the device (same version) is used offline; when online and
   * there is no current copy, it is downloaded into the app's documents first. Anything that fails keeps the bundled file.
   */
  async useApproved(approved: Record<string, ApprovedRecording>, online: boolean): Promise<void> {
    const dir = new Directory(Paths.document, 'qaida-audio');
    try {
      if (!dir.exists) dir.create({ intermediates: true, idempotent: true });
    } catch {
      return;
    }
    const versions: Record<string, string> = JSON.parse((await AsyncStorage.getItem('lisan.qaida.audio-versions')) ?? '{}');
    for (const [file, rec] of Object.entries(approved)) {
      try {
        const src = chooseSource(file, { approved: rec, online, cachedVersion: versions[file] ?? null });
        if (src.kind === 'cached') {
          const local = new File(dir, src.file);
          if (local.exists) this.resolved.set(file, local.uri);
        } else if (src.kind === 'remote') {
          const target = new File(dir, src.cacheAs);
          if (target.exists) target.delete();
          const saved = await File.downloadFileAsync(src.url, target);
          versions[file] = rec.version;
          await AsyncStorage.setItem('lisan.qaida.audio-versions', JSON.stringify(versions));
          this.resolved.set(file, saved.uri);
        }
      } catch {
        // Keep the bundled file.
      }
    }
  }
}
