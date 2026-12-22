/**
 * The Qaida lesson player's glue on mobile: the shared engine (shared/qaida/engine, the same as the website's) wired to
 * expo-audio, AsyncStorage, the server and the app's lifecycle. No lesson logic lives here.
 */
import NetInfo from '@react-native-community/netinfo';
import { useCallback, useEffect, useRef, useState } from 'react';
import { AppState } from 'react-native';

import lessonsJson from '@qaida/lessons.json';
import {
  buildCurriculum, fromServer, mergeProgress, progressFraction, ProgressSync, resume, toRecord, transition,
  type Effect, type LessonsDoc, type PlayerEvent, type PlayerState,
} from '@qaida/engine';
import { Api } from '@/api/endpoints';
import type { KidsQaida } from '@/api/types';
import { ExpoAudioService } from '@/qaida/audio';
import audioMap from '@/qaida/audioMap';
import { AsyncStorageProgressStore, asyncKeyValue } from '@/qaida/storage';

const doc = lessonsJson as LessonsDoc;
const curriculum = buildCurriculum(doc);
const REWARD_MS = 1800;
const SOUND_KEY = 'lisan.qaida.sound';

export type QaidaView = {
  ready: boolean;
  phase: PlayerState['phase'];
  glyph: string;
  hasOwnSound: boolean;
  /** Letter shapes at the start, middle and end of a word: one sound. */
  joined: boolean;
  /** The lesson's stage id, for the small stage label. */
  stage: string;
  stageLesson: number;
  stageTotal: number;
  items: { glyph: string; heard: boolean }[];
  choices: { glyph: string }[];
  stars: number;
  lastStars: number;
  progress: number;
  lessonsDone: number;
  lessonsTotal: number;
  soundOn: boolean;
  wrong: number;
  right: number;
};

function viewOf(s: PlayerState, extra: Pick<QaidaView, 'ready' | 'soundOn' | 'wrong' | 'right'>): QaidaView {
  const lesson = curriculum.lessons[s.lessonIndex];
  return {
    ...extra,
    phase: s.phase,
    glyph: lesson?.glyph ?? '',
    hasOwnSound: !!lesson?.audio,
    joined: lesson?.stage === 'joined',
    stage: lesson?.stage ?? '',
    stageLesson: lesson ? curriculum.lessons.filter((l) => l.stage === lesson.stage).indexOf(lesson) + 1 : 0,
    stageTotal: lesson ? curriculum.lessons.filter((l) => l.stage === lesson.stage).length : 0,
    items: lesson ? lesson.items.map((it, i) => ({ glyph: it.glyph, heard: s.heard.includes(i) })) : [],
    choices: s.quiz ? s.quiz.choices.map((c) => ({ glyph: c.glyph })) : [],
    stars: s.stars,
    lastStars: s.lastStars,
    progress: progressFraction(curriculum, s),
    lessonsDone: Math.min(s.lessonIndex, curriculum.lessons.length),
    lessonsTotal: curriculum.lessons.length,
  };
}

/** session is null when the app started offline: the player then runs from what this device has saved. */
export function useQaidaPlayer(childId: string, session: KidsQaida | null) {
  const online = useRef(true);
  const [audio] = useState(() => new ExpoAudioService(audioMap));
  const [store] = useState(() => new AsyncStorageProgressStore());
  // Created in the start-up effect (it reads the online ref), and only used from callbacks and effects.
  const syncRef = useRef<ProgressSync | null>(null);
  const state = useRef<PlayerState>(resume(curriculum, null));
  const rewardTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const flags = useRef({ ready: false, soundOn: true, wrong: -1, right: -1 });
  const [view, setView] = useState<QaidaView>(() => viewOf(resume(curriculum, null), { ready: false, soundOn: true, wrong: -1, right: -1 }));
  const sendRef = useRef<(e: PlayerEvent) => void>(() => undefined);

  const show = useCallback(() => setView(viewOf(state.current, flags.current)), []);

  const carryOut = useCallback((effects: Effect[]) => {
    for (const e of effects) {
      if (e.type === 'save') {
        const record = toRecord(curriculum, state.current, childId);
        void store.save(record);
        void syncRef.current?.push(record);
      } else if (e.type === 'answer') {
        void syncRef.current?.answer(e.itemKey, e.correct);
      } else if (e.type === 'stop') {
        audio.stop();
      }
    }
    const sounds = effects.filter((e): e is Extract<Effect, { type: 'play' }> => e.type === 'play');
    if (!sounds.length) return;
    audio.stop();
    void sounds.reduce<Promise<void>>((p, s) => p.then(() => { audio.setRate(s.rate); return audio.play(s.file); }), Promise.resolve());
  }, [audio, childId, store]);

  const send = useCallback((event: PlayerEvent) => {
    const step = transition(curriculum, state.current, event);
    // "Hear again" and "slowly" keep the same state but still play a sound.
    if (step.state === state.current) { carryOut(step.effects); return; }
    state.current = step.state;
    show();
    carryOut(step.effects);
    if (rewardTimer.current) clearTimeout(rewardTimer.current);
    if (state.current.phase === 'reward') rewardTimer.current = setTimeout(() => sendRef.current({ type: 'REWARD_DONE' }), REWARD_MS);
  }, [carryOut, show]);
  useEffect(() => { sendRef.current = send; }, [send]);

  // Start: local progress, merged with the server's when online; then audio, approved recordings and lifecycle hooks.
  useEffect(() => {
    let alive = true;
    const sync = new ProgressSync(doc, childId, {
      answer: (itemKey, correct) => Api.kidsQaidaAnswer(itemKey, correct).then(() => undefined),
      sync: (body) => Api.kidsQaidaSync(body),
    }, asyncKeyValue, () => online.current);
    syncRef.current = sync;
    (async () => {
      const info = await NetInfo.fetch();
      online.current = !!info.isConnected;
      await audio.configure().catch(() => undefined);
      flags.current.soundOn = (await asyncKeyValue.get(SOUND_KEY)) !== 'off';
      audio.setMuted(!flags.current.soundOn);
      const local = await store.load(childId);
      let server = null;
      if (session) {
        server = { ...fromServer(doc, session, childId), stars: session.stars ?? 0 };
        await sync.rememberServer(session);
      }
      const { record, push } = mergeProgress(doc, { local, server, online: online.current && !!session });
      if (!alive) return;
      state.current = resume(curriculum, record ?? server);
      flags.current.ready = true;
      show();
      if (push && record) void sync.push(record);
      if (session?.player_audio) void audio.useApproved(session.player_audio, online.current);
    })();

    const pushNow = () => void sync.push(toRecord(curriculum, state.current, childId));
    const appSub = AppState.addEventListener('change', (s) => {
      if (s === 'active') pushNow();
      else audio.stop(); // background or a call: no clip keeps playing
    });
    const netSub = NetInfo.addEventListener((s) => {
      const was = online.current;
      online.current = !!s.isConnected;
      if (!was && online.current) pushNow();
    });
    return () => {
      alive = false;
      appSub.remove();
      netSub();
      if (rewardTimer.current) clearTimeout(rewardTimer.current);
      audio.release();
    };
  }, [audio, childId, session, show, store]);

  const answer = useCallback((i: number) => {
    const q = state.current.quiz;
    if (state.current.phase !== 'quiz' || !q) return;
    const correct = i === q.answer;
    flags.current.wrong = correct ? -1 : i;
    flags.current.right = correct ? i : -1;
    send({ type: 'ANSWER', index: i });
    setTimeout(() => { flags.current.wrong = -1; flags.current.right = -1; show(); }, correct ? REWARD_MS : 700);
  }, [send, show]);

  const toggleSound = useCallback(() => {
    flags.current.soundOn = !flags.current.soundOn;
    void asyncKeyValue.set(SOUND_KEY, flags.current.soundOn ? 'on' : 'off');
    audio.setMuted(!flags.current.soundOn);
    show();
  }, [audio, show]);

  /** Restarts the child's lessons from the first letter on this device. Stars and the furthest place are kept. */
  const resetProgress = useCallback(() => {
    const s = state.current;
    const furthest = s.replaying ? s.furthestLessonId : toRecord(curriculum, s, childId).lessonId;
    state.current = { ...resume(curriculum, null), stars: s.stars, furthestLessonId: furthest, replaying: true };
    show();
    carryOut([{ type: 'stop' }, { type: 'save' }]);
  }, [carryOut, childId, show]);

  return {
    view,
    tapGlyph: () => send({ type: 'TAP_GLYPH' }),
    replay: (slow = false) => send({ type: 'REPLAY', slow }),
    next: () => send({ type: 'NEXT' }),
    tapItem: (i: number) => send({ type: 'TAP_ITEM', index: i }),
    replayAll: () => send({ type: 'REPLAY_ALL' }),
    answer,
    toggleSound,
    resetProgress,
    stopAudio: () => audio.stop(),
  };
}
