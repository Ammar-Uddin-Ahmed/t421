import { chooseSource, type ApprovedRecording, type AudioService } from '../engine';

/**
 * AudioService for the website, on one HTMLAudioElement. No Web Speech API: every sound is a recorded file.
 *
 * - Browsers (Safari above all) allow sound only after a tap. One element is reused for every clip, and it is unlocked
 *   inside the child's first tap, so later clips may play without a tap of their own.
 * - Clips are fetched ahead of time to warm the browser cache.
 * - Playing a clip always stops the one before it.
 * - A scholar-approved server recording replaces the bundled file (engine chooseSource): cached on the device after its
 *   first download (Cache Storage, where the browser has it), so the child hears the same voice offline.
 */
export class HtmlAudioService implements AudioService {
  private el: HTMLAudioElement;
  private rate = 1;
  private muted = false;
  private finish: (() => void) | null = null;
  private resolved = new Map<string, string>();

  constructor(private bundled: Record<string, string>) {
    this.el = new Audio();
    this.el.preload = 'auto';
  }

  /** Call inside the first user tap. Plays nothing audible; it only lets later clips play. */
  unlock(): void {
    if ((this.el as HTMLAudioElement & { unlocked?: boolean }).unlocked) return;
    (this.el as HTMLAudioElement & { unlocked?: boolean }).unlocked = true;
    this.el.muted = true;
    this.el.play().then(() => { this.el.pause(); this.el.muted = false; }, () => { this.el.muted = false; });
  }

  setMuted(muted: boolean): void {
    this.muted = muted;
    if (muted) this.stop();
  }

  setRate(rate: number): void {
    this.rate = rate;
  }

  stop(): void {
    this.el.pause();
    const done = this.finish;
    this.finish = null;
    done?.();
  }

  play(file: string): Promise<void> {
    this.stop();
    const url = this.resolved.get(file) ?? this.bundled[file];
    if (this.muted || !url) return Promise.resolve();
    return new Promise((resolve) => {
      this.finish = resolve;
      const end = () => { if (this.finish === resolve) { this.finish = null; resolve(); } };
      this.el.onended = end;
      this.el.onerror = end;
      this.el.src = url;
      this.el.playbackRate = this.rate;
      (this.el as HTMLAudioElement & { preservesPitch?: boolean }).preservesPitch = true;
      this.el.play().catch(end);
    });
  }

  /** Warms the browser cache for these clips. */
  preload(files: string[]): void {
    for (const f of files) {
      const url = this.bundled[f];
      if (url) void fetch(url).catch(() => undefined);
    }
  }

  /**
   * Swaps in approved server recordings. A cached copy is used offline; otherwise, when online, it is downloaded once
   * and cached. Without Cache Storage (an http site) it is streamed while online and the bundled file is used offline.
   */
  async useApproved(approved: Record<string, ApprovedRecording>, online: boolean): Promise<void> {
    const cache = typeof caches !== 'undefined' ? await caches.open('lisan-qaida-audio').catch(() => null) : null;
    const versions: Record<string, string> = JSON.parse(localStorage.getItem('lisan.qaida.audio-versions') ?? '{}');
    for (const [file, rec] of Object.entries(approved)) {
      const src = chooseSource(file, { approved: rec, online, cachedVersion: cache ? versions[file] : null });
      try {
        if (src.kind === 'cached' && cache) {
          const hit = await cache.match(src.file);
          if (hit) this.resolved.set(file, URL.createObjectURL(await hit.blob()));
        } else if (src.kind === 'remote') {
          if (!cache) { this.resolved.set(file, src.url); continue; }
          const res = await fetch(src.url);
          if (!res.ok) continue;
          await cache.put(src.cacheAs, res.clone());
          versions[file] = rec.version;
          localStorage.setItem('lisan.qaida.audio-versions', JSON.stringify(versions));
          this.resolved.set(file, URL.createObjectURL(await res.blob()));
        }
      } catch {
        // Keep the bundled file.
      }
    }
  }
}
