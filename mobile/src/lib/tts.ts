import { Platform } from 'react-native';

/**
 * Read aloud (F-116). expo-speech is not installed, so text-to-speech works on the web build only, with the browser's
 * speechSynthesis and only a voice installed on the device (localService), so the text is not sent to an online voice.
 * Native read-aloud is pending (needs expo-speech, a new dependency). Quran text is never read by a computer voice.
 */
type Synth = {
  getVoices(): { lang: string; localService: boolean }[];
  cancel(): void;
  speak(u: unknown): void;
};

function synth(): Synth | null {
  if (Platform.OS !== 'web' || typeof window === 'undefined') return null;
  return ((window as unknown as { speechSynthesis?: Synth }).speechSynthesis ?? null) as Synth | null;
}

function voiceFor(lang: string) {
  return synth()?.getVoices().find((v) => v.localService && v.lang?.toLowerCase().startsWith(lang)) ?? null;
}

export function canSpeak(lang: string): boolean {
  return voiceFor(lang) !== null;
}

export function speak(text: string, lang: string, options: { pitch?: number; rate?: number } = {}): Promise<boolean> {
  const s = synth();
  const voice = voiceFor(lang);
  if (!s || !voice) return Promise.resolve(false);
  const Utterance = (window as unknown as { SpeechSynthesisUtterance: new (t: string) => Record<string, unknown> }).SpeechSynthesisUtterance;
  const u = new Utterance(text);
  u.voice = voice;
  u.lang = voice.lang;
  u.pitch = options.pitch ?? 1;
  u.rate = options.rate ?? 0.9;
  s.cancel();
  return new Promise((resolve) => {
    u.onend = () => resolve(true);
    u.onerror = () => resolve(false);
    s.speak(u);
  });
}
