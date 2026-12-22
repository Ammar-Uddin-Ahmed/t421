/**
 * The Qaida lesson player on the website (kids mode). Only glue lives here: the lesson logic is the shared engine
 * (shared/qaida/engine), the same one the mobile app uses. resources/views/kids/qaida.blade.php is the markup.
 */
import lessonsJson from '@qaida/lessons.json';
import bundledAudio from 'virtual:qaida-audio';
import {
  buildCurriculum, fromServer, mergeProgress, progressFraction, ProgressSync, resume, toRecord, transition,
  type ApprovedRecording, type Effect, type LessonsDoc, type PlayerEvent, type PlayerState, type SyncBody, type SyncResult,
} from '@qaida/engine';
import { HtmlAudioService } from '@qaida/web/audio';
import { LocalStorageProgressStore, localKeyValue } from '@qaida/web/storage';

interface PageConfig {
  childId: string;
  server: { step: number; item: number; finished: boolean; stars: number };
  approved: Record<string, ApprovedRecording> | [];
  urls: { answer: string; sync: string };
  csrf: string;
  /** Walkthrough bubble words, already translated. */
  coachTips: { glyph: string; start: string; again: string; slow: string; next: string; item: string };
}

type Alpine = { data(name: string, factory: (config: PageConfig) => object): void };

const doc = lessonsJson as LessonsDoc;
const curriculum = buildCurriculum(doc);
const HOLD_MS = 2000;
const REWARD_MS = 1800;

async function postJson<T>(url: string, csrf: string, body: unknown): Promise<T> {
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
    body: JSON.stringify(body),
  });
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  return res.json() as Promise<T>;
}

function qaidaPlayer(config: PageConfig) {
  const audio = new HtmlAudioService(bundledAudio);
  const store = new LocalStorageProgressStore();
  const sync = new ProgressSync(doc, config.childId, {
    answer: (itemKey, correct) => postJson(config.urls.answer, config.csrf, { item_key: itemKey, correct }).then(() => undefined),
    sync: (body: SyncBody) => postJson<{ data: SyncResult }>(config.urls.sync, config.csrf, body).then((r) => r.data),
  }, localKeyValue, () => navigator.onLine);
  let state: PlayerState = resume(curriculum, null);
  let rewardTimer: ReturnType<typeof setTimeout> | undefined;
  let holdTimer: ReturnType<typeof setInterval> | undefined;
  let plays: Promise<void> = Promise.resolve();

  return {
    ready: false,
    phase: state.phase,
    glyph: '',
    items: [] as { glyph: string; heard: boolean }[],
    choices: [] as { glyph: string }[],
    hasOwnSound: true,
    /** Letter shapes at the start, middle and end of a word: one sound, so the step hint says so. */
    joined: false,
    /** The lesson's stage (letters, joined, harakat ...), shown as a small label so a new topic is plain. */
    stage: '',
    /** Where this lesson sits inside its stage: 2 of 28. */
    stageLesson: 0,
    stageTotal: 0,
    wrong: -1,
    right: -1,
    stars: 0,
    lastStars: 0,
    progress: 0,
    soundOn: localStorage.getItem('lisan.qaida.sound') !== 'off',
    // Parental gate and the grown-ups' panel.
    gate: { step: 'closed' as 'closed' | 'holding' | 'sum', hold: 0, a: 0, b: 0, answer: '', error: false },
    parentOpen: false,
    confirmReset: false,
    lessonsDone: 0,
    lessonsTotal: curriculum.lessons.length,
    // Walkthrough: which of "hear again" / "slowly" the child has tried on this screen.
    tried: { again: false, slow: false },

    async init() {
      const online = navigator.onLine;
      const serverRecord = { ...fromServer(doc, config.server, config.childId), stars: config.server.stars };
      await sync.rememberServer(config.server);
      const { record, push } = mergeProgress(doc, { local: await store.load(config.childId), server: online ? serverRecord : null, online });
      state = resume(curriculum, record ?? serverRecord);
      audio.setMuted(!this.soundOn);
      this.show();
      this.ready = true;
      if (push && record) void sync.push(record);
      window.addEventListener('online', () => void sync.push(toRecord(curriculum, state, config.childId)));
      audio.preload(curriculum.lessons.slice(state.lessonIndex, state.lessonIndex + 3).flatMap((l) => [l.audio, ...l.items.map((i) => i.audio)].filter((f): f is string => !!f)));
      if (!Array.isArray(config.approved)) void audio.useApproved(config.approved, online);
    },

    /** Copies what the markup needs out of the engine state. */
    show() {
      const lesson = curriculum.lessons[state.lessonIndex];
      if (this.phase !== state.phase) this.tried = { again: false, slow: false };
      this.phase = state.phase;
      this.glyph = lesson?.glyph ?? '';
      this.hasOwnSound = !!lesson?.audio;
      this.joined = lesson?.stage === 'joined';
      this.stage = lesson?.stage ?? '';
      const inStage = lesson ? curriculum.lessons.filter((l) => l.stage === lesson.stage) : [];
      this.stageLesson = lesson ? inStage.indexOf(lesson) + 1 : 0;
      this.stageTotal = inStage.length;
      this.items = lesson ? lesson.items.map((it, i) => ({ glyph: it.glyph, heard: state.heard.includes(i) })) : [];
      this.choices = state.quiz ? state.quiz.choices.map((c) => ({ glyph: c.glyph })) : [];
      this.stars = state.stars;
      this.lastStars = state.lastStars;
      this.progress = Math.round(progressFraction(curriculum, state) * 100);
      this.lessonsDone = Math.min(state.lessonIndex, curriculum.lessons.length);
    },

    send(event: PlayerEvent) {
      audio.unlock();
      const step = transition(curriculum, state, event);
      // "Hear again" and "slowly" keep the same state but still play a sound, so only skip when there is nothing to do.
      if (step.state === state) { this.carryOut(step.effects); return; }
      state = step.state;
      this.show();
      this.carryOut(step.effects);
      clearTimeout(rewardTimer);
      if (state.phase === 'reward') rewardTimer = setTimeout(() => this.send({ type: 'REWARD_DONE' }), REWARD_MS);
    },

    /** Saves and server calls happen at once, in order; sounds play one after another. */
    carryOut(effects: Effect[]) {
      for (const e of effects) {
        if (e.type === 'save') {
          const record = toRecord(curriculum, state, config.childId);
          void store.save(record);
          void sync.push(record);
        } else if (e.type === 'answer') {
          void sync.answer(e.itemKey, e.correct);
        } else if (e.type === 'stop') {
          audio.stop();
          plays = Promise.resolve();
        }
      }
      const sounds = effects.filter((e): e is Extract<Effect, { type: 'play' }> => e.type === 'play');
      if (!sounds.length) return;
      audio.stop();
      const run = sounds.reduce((p, s) => p.then(() => { audio.setRate(s.rate); return audio.play(s.file); }), Promise.resolve());
      plays = run;
    },

    tapGlyph() { this.send({ type: 'TAP_GLYPH' }); },
    replay(slow = false) { this.tried[slow ? 'slow' : 'again'] = true; this.send({ type: 'REPLAY', slow }); },

    /** Walkthrough: the short words in the bubble under the hand. */
    coachTip(): string {
      const tips = config.coachTips;
      const target = this.coach();
      if (target === 'glyph' && !this.hasOwnSound) return tips.start;
      if (target.startsWith('item-')) return tips.item;
      return (tips as Record<string, string>)[target] ?? '';
    },

    /** Walkthrough: the one control the pointing hand shows now, so the child always knows what to tap next. */
    coach(): string {
      if (this.phase === 'intro') return 'glyph';
      if (this.phase === 'hear') return !this.tried.again ? 'again' : !this.tried.slow ? 'slow' : 'next';
      if (this.phase === 'harakat') { const i = this.items.findIndex((it) => !it.heard); return i < 0 ? 'next' : `item-${i}`; }
      if (this.phase === 'quiz') return this.tried.again ? '' : 'again';
      return '';
    },
    next() { this.send({ type: 'NEXT' }); },
    tapItem(i: number) { this.send({ type: 'TAP_ITEM', index: i }); },
    replayAll() { this.send({ type: 'REPLAY_ALL' }); },

    answer(i: number) {
      if (state.phase !== 'quiz' || !state.quiz) return;
      const correct = i === state.quiz.answer;
      this.wrong = correct ? -1 : i;
      this.right = correct ? i : -1;
      this.send({ type: 'ANSWER', index: i });
      setTimeout(() => { this.wrong = -1; this.right = -1; }, correct ? REWARD_MS : 700);
    },

    // Parental gate: press and hold the corner button, then answer a simple sum.
    holdStart() {
      this.gate = { step: 'holding', hold: 0, a: 0, b: 0, answer: '', error: false };
      const started = Date.now();
      clearInterval(holdTimer);
      holdTimer = setInterval(() => {
        this.gate.hold = Math.min(100, Math.round(((Date.now() - started) / HOLD_MS) * 100));
        if (this.gate.hold >= 100) {
          clearInterval(holdTimer);
          this.gate = { step: 'sum', hold: 100, a: 3 + Math.floor(Math.random() * 7), b: 3 + Math.floor(Math.random() * 7), answer: '', error: false };
        }
      }, 50);
    },
    holdEnd() {
      clearInterval(holdTimer);
      if (this.gate.step === 'holding') this.gate.step = 'closed';
    },
    checkSum() {
      if (Number(this.gate.answer) === this.gate.a + this.gate.b) {
        this.gate.step = 'closed';
        this.parentOpen = true;
        audio.stop();
      } else {
        this.gate.error = true;
        this.gate.answer = '';
      }
    },
    closeGate() {
      this.gate.step = 'closed';
      this.parentOpen = false;
      this.confirmReset = false;
    },
    toggleSound() {
      this.soundOn = !this.soundOn;
      localStorage.setItem('lisan.qaida.sound', this.soundOn ? 'on' : 'off');
      audio.setMuted(!this.soundOn);
    },
    /**
     * Start again from the first letter on this device. The furthest place, the stars and the answers the parent
     * sees are kept: progress on the server never moves back.
     */
    resetProgress() {
      const furthest = toRecord(curriculum, state, config.childId);
      state = { ...resume(curriculum, null), stars: state.stars, furthestLessonId: state.replaying ? state.furthestLessonId : furthest.lessonId, replaying: true };
      this.show();
      this.carryOut([{ type: 'stop' }, { type: 'save' }]);
      this.closeGate();
    },
  };
}

function register(alpine: Alpine) {
  alpine.data('qaidaPlayer', qaidaPlayer);
}

const w = window as unknown as { Alpine?: Alpine };
if (w.Alpine) register(w.Alpine);
else document.addEventListener('alpine:init', () => register(w.Alpine!));
