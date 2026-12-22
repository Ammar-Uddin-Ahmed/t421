import { describe, expect, it } from 'vitest';
import realDoc from '../lessons.json';
import {
  buildCurriculum, chooseSource, compareProgress, fromServer, initialState, MemoryProgressStore, mergeProgress,
  pickQuiz, progressFraction, resume, serverItemKey, SLOW_RATE, starsFor, syncLessonId, toRecord, toServer, transition,
  type Effect, type LessonsDoc, type PlayerEvent, type PlayerState, type ProgressRecord,
} from './index';

// Fixed to the first release's switches (letters and harakat on, the rest off), so the tests of skipping a
// switched-off stage keep working whatever lessons.json enables.
const TEST_ON = new Set(['letters', 'harakat']);
const doc = { ...(realDoc as LessonsDoc), stages: (realDoc as LessonsDoc).stages.map((s) => ({ ...s, enabled: TEST_ON.has(s.id) })) } as LessonsDoc;

/** Seeded random numbers, so quizzes are the same on every run. */
function seeded(seed = 1) {
  return () => {
    seed = (seed + 0x6d2b79f5) | 0;
    let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

const withStages = (on: string[]): LessonsDoc => ({ ...doc, stages: doc.stages.map((s) => ({ ...s, enabled: on.includes(s.id) })) });
const lettersAndHarakat = buildCurriculum(doc);
const all = buildCurriculum(withStages(doc.stages.map((s) => s.id)));

function run(c = lettersAndHarakat, s: PlayerState, events: PlayerEvent[], rng = seeded()) {
  const effects: Effect[] = [];
  for (const e of events) {
    const step = transition(c, s, e, rng);
    s = step.state;
    effects.push(...step.effects);
  }
  return { s, effects };
}

/** Plays one lesson through, answering right first time. */
function completeLesson(c: ReturnType<typeof buildCurriculum>, s: PlayerState, rng = seeded()) {
  const lesson = c.lessons[s.lessonIndex];
  let r = run(c, s, [{ type: 'TAP_GLYPH' }, ...(lesson.audio ? [{ type: 'NEXT' } as const] : [])], rng);
  r = run(c, r.s, [...lesson.items.map((_, i) => ({ type: 'TAP_ITEM', index: i }) as const), { type: 'NEXT' } as const], rng);
  return run(c, r.s, [{ type: 'ANSWER', index: r.s.quiz!.answer }, { type: 'REWARD_DONE' }], rng).s;
}

describe('curriculum and stage switches', () => {
  it('holds only enabled stages, in order', () => {
    expect(new Set(lettersAndHarakat.lessons.map((l) => l.stage))).toEqual(new Set(['letters', 'harakat']));
    expect(lettersAndHarakat.lessons[0].id).toBe('alif');
    expect(lettersAndHarakat.lessons.at(-1)!.id).toBe('harakat_7');
  });

  it('every lesson audio file follows the naming rule', () => {
    for (const l of doc.lessons) for (const f of [l.audio, ...l.items.map((i) => i.audio)].filter(Boolean)) expect(f).toMatch(/^[a-z0-9_]+\.mp3$/);
  });
});

describe('lesson state machine', () => {
  it('goes intro -> hear -> harakat -> quiz -> reward -> next intro', () => {
    let s = initialState();
    const phases = [s.phase];
    const ba = buildCurriculum(doc);
    const rng = seeded(4);
    for (const e of [{ type: 'TAP_GLYPH' }, { type: 'NEXT' }, { type: 'TAP_ITEM', index: 0 }, { type: 'TAP_ITEM', index: 1 }, { type: 'TAP_ITEM', index: 2 }, { type: 'NEXT' }] as PlayerEvent[]) {
      s = transition(ba, s, e, rng).state;
      phases.push(s.phase);
    }
    s = transition(ba, s, { type: 'ANSWER', index: s.quiz!.answer }, rng).state;
    phases.push(s.phase);
    s = transition(ba, s, { type: 'REWARD_DONE' }, rng).state;
    phases.push(s.phase);
    expect(phases).toEqual(['intro', 'hear', 'harakat', 'harakat', 'harakat', 'harakat', 'quiz', 'reward', 'intro']);
    expect(s.lessonIndex).toBe(1);
  });

  it('plays the letter on tap, slowly on slow repeat, and saves after every step', () => {
    const { effects } = run(undefined, initialState(), [{ type: 'TAP_GLYPH' }, { type: 'REPLAY', slow: true }]);
    expect(effects).toEqual([{ type: 'play', file: 'alif.mp3', rate: 1 }, { type: 'save' }, { type: 'play', file: 'alif.mp3', rate: SLOW_RATE }]);
  });

  it('plays each harakat item and unlocks Next to the quiz only once all are heard, even if one is tapped twice', () => {
    const start = run(undefined, initialState(), [{ type: 'TAP_GLYPH' }, { type: 'NEXT' }]).s;
    const r = run(undefined, start, [{ type: 'TAP_ITEM', index: 0 }, { type: 'TAP_ITEM', index: 0 }, { type: 'TAP_ITEM', index: 1 }]);
    expect(r.s.phase).toBe('harakat');
    expect(r.s.heard).toEqual([0, 1]);
    expect(run(undefined, r.s, [{ type: 'NEXT' }]).s.phase).toBe('harakat'); // Next stays locked
    const all = run(undefined, r.s, [{ type: 'TAP_ITEM', index: 2 }]);
    expect(all.s.phase).toBe('harakat'); // all heard: waits for Next
    const q = run(undefined, all.s, [{ type: 'NEXT' }]);
    expect(q.s.phase).toBe('quiz');
    const plays = q.effects.filter((e) => e.type === 'play');
    expect(plays).toHaveLength(1); // the quiz sound
    expect((plays[0] as { file: string }).file).toBe(q.s.quiz!.choices[q.s.quiz!.answer].audio);
  });

  it('a wrong answer replays the sound gently and lets the child try again, with no failure', () => {
    const atQuiz = run(undefined, initialState(), [{ type: 'TAP_GLYPH' }, { type: 'NEXT' }, ...[0, 1, 2].map((index) => ({ type: 'TAP_ITEM', index }) as const), { type: 'NEXT' }]).s;
    const q = atQuiz.quiz!;
    const wrong = (q.answer + 1) % 3;
    const r1 = run(undefined, atQuiz, [{ type: 'ANSWER', index: wrong }]);
    expect(r1.s.phase).toBe('quiz');
    expect(r1.effects).toContainEqual({ type: 'play', file: q.choices[q.answer].audio, rate: 1 });
    const r2 = run(undefined, r1.s, [{ type: 'ANSWER', index: wrong }, { type: 'ANSWER', index: wrong }, { type: 'ANSWER', index: q.answer }]);
    expect(r2.s.phase).toBe('reward');
    expect(r2.s.lastStars).toBe(1);
  });

  it('sends kids/qaida/answer once per question, on the first pick, with the server item key', () => {
    const atQuiz = run(undefined, initialState(), [{ type: 'TAP_GLYPH' }, { type: 'NEXT' }, ...[0, 1, 2].map((index) => ({ type: 'TAP_ITEM', index }) as const), { type: 'NEXT' }]).s;
    const q = atQuiz.quiz!;
    const r = run(undefined, atQuiz, [{ type: 'ANSWER', index: (q.answer + 1) % 3 }, { type: 'ANSWER', index: q.answer }]);
    expect(r.effects.filter((e) => e.type === 'answer')).toEqual([{ type: 'answer', itemKey: 'letters.01', correct: false }]);
  });

  it('gives 3, 2, then 1 star, never 0', () => {
    expect([0, 1, 2, 5].map(starsFor)).toEqual([3, 2, 1, 1]);
  });

  it('ignores events that do not belong to the current phase', () => {
    const s = initialState();
    for (const e of [{ type: 'NEXT' }, { type: 'ANSWER', index: 0 }, { type: 'TAP_ITEM', index: 0 }, { type: 'REWARD_DONE' }] as PlayerEvent[]) {
      expect(transition(lettersAndHarakat, s, e).state).toBe(s);
    }
  });

  it('a practice lesson with no sound of its own skips "hear"', () => {
    const at = { ...initialState(), lessonIndex: lettersAndHarakat.lessons.findIndex((l) => l.id === 'harakat_1') };
    expect(run(undefined, at, [{ type: 'TAP_GLYPH' }]).s.phase).toBe('harakat');
  });

  it('runs the whole enabled curriculum, skipping disabled stages, and ends on "coming soon" while stages are off', () => {
    let s = initialState();
    const rng = seeded(9);
    const seen = new Set<string>();
    while (s.phase !== 'soon') {
      seen.add(lettersAndHarakat.lessons[s.lessonIndex].stage);
      s = completeLesson(lettersAndHarakat, s, rng);
    }
    expect(seen).toEqual(new Set(['letters', 'harakat']));
    expect(s.stars).toBe(lettersAndHarakat.lessons.length * 3);
    expect(progressFraction(lettersAndHarakat, s)).toBe(1);
    expect(s.furthestLessonId).toBe('harakat_7');
  });

  it('ends on "done" only when every stage is on', () => {
    let s: PlayerState = { ...initialState(), lessonIndex: all.lessons.length - 1, furthestLessonId: all.lessons.at(-1)!.id };
    s = completeLesson(all, s);
    expect(s.phase).toBe('done');
  });
});

describe('quiz picker', () => {
  it('always gives 3 choices that sound different and look different, with the answer among them, in every stage', () => {
    const rng = seeded(3);
    all.lessons.forEach((l, i) => {
      for (let n = 0; n < 5; n++) {
        const q = pickQuiz(all, i, rng);
        expect(q.choices, l.id).toHaveLength(3);
        expect(new Set(q.choices.map((c) => c.audio)).size, l.id).toBe(3);
        expect(new Set(q.choices.map((c) => c.glyph)).size, l.id).toBe(3);
        expect(l.items.map((x) => x.audio)).toContain(q.choices[q.answer].audio);
        expect(q.misses).toBe(0);
      }
    });
  });

  it('for joined forms, which share one sound, compares with neighbouring letters', () => {
    const i = all.lessons.findIndex((l) => l.id === 'joined_ba');
    const q = pickQuiz(all, i, seeded(1));
    expect(q.choices[q.answer].audio).toBe('ba.mp3');
  });
});

describe('progress record, save and resume', () => {
  const rec = (over: Partial<ProgressRecord>): ProgressRecord => ({ version: 1, childId: 'c1', lessonId: 'alif', phase: 'intro', heard: [], stars: 0, updatedAt: 't', ...over });

  it('saves and resumes exactly where the child stopped, mid-harakat', async () => {
    const store = new MemoryProgressStore();
    let s = completeLesson(lettersAndHarakat, initialState());
    s = run(undefined, s, [{ type: 'TAP_GLYPH' }, { type: 'NEXT' }, { type: 'TAP_ITEM', index: 1 }]).s;
    await store.save(toRecord(lettersAndHarakat, s, 'c1', 't'));

    const back = resume(lettersAndHarakat, await store.load('c1'));
    expect(back).toMatchObject({ lessonIndex: 1, phase: 'harakat', heard: [1], stars: 3 });
    expect(await store.load('someone-else')).toBeNull();
  });

  it('resumes a quiz with a fresh question, and a reward on the next lesson', () => {
    expect(resume(lettersAndHarakat, rec({ lessonId: 'ba', phase: 'quiz' }), seeded()).quiz!.choices).toHaveLength(3);
    expect(resume(lettersAndHarakat, rec({ lessonId: 'ba', phase: 'reward' }))).toMatchObject({ lessonIndex: 2, phase: 'intro' });
  });

  it('moves a child in a disabled stage on to the next enabled lesson', () => {
    // joined is off and sits between letters and harakat.
    const s = resume(lettersAndHarakat, rec({ lessonId: 'joined_kaf', phase: 'harakat', heard: [0] }));
    expect(lettersAndHarakat.lessons[s.lessonIndex].id).toBe('harakat_1');
    expect(s).toMatchObject({ phase: 'intro', heard: [] });
    // tanween is off and nothing enabled comes after it: "more lessons are coming soon", never "done".
    expect(resume(lettersAndHarakat, rec({ lessonId: 'tanween_ba' })).phase).toBe('soon');
  });

  it('starts fresh with no record, and survives an unknown lesson id', () => {
    expect(resume(lettersAndHarakat, null)).toEqual(initialState());
    expect(resume(lettersAndHarakat, rec({ lessonId: 'removed_lesson' })).lessonIndex).toBe(0);
  });

  it('records the end of the enabled lessons, and stays there on resume', () => {
    const last = { ...initialState(), lessonIndex: lettersAndHarakat.lessons.length, phase: 'soon' as const, stars: 9 };
    const r = toRecord(lettersAndHarakat, last, 'c1');
    expect(r).toMatchObject({ lessonId: 'harakat_7', phase: 'soon' });
    expect(resume(lettersAndHarakat, r).phase).toBe('soon');
  });

  it('clear removes a child’s progress (parent reset)', async () => {
    const store = new MemoryProgressStore();
    await store.save(rec({}));
    await store.clear('c1');
    expect(await store.load('c1')).toBeNull();
  });
});

describe('mapping from the existing server position (kids/qaida step and item)', () => {
  it('maps each server step to its lesson', () => {
    expect(fromServer(doc, { step: 0, item: 0 }, 'c1').lessonId).toBe('alif');
    expect(fromServer(doc, { step: 0, item: 13 }, 'c1').lessonId).toBe('sad');
    expect(fromServer(doc, { step: 1, item: 1 }, 'c1').lessonId).toBe('joined_ba');
    // From short_vowels on, the server starts at ba: item 0 is ba.
    expect(fromServer(doc, { step: 2, item: 0 }, 'c1').lessonId).toBe('harakat_1');
    expect(fromServer(doc, { step: 2, item: 25 }, 'c1').lessonId).toBe('harakat_7'); // waw
    expect(fromServer(doc, { step: 3, item: 0 }, 'c1').lessonId).toBe('tanween_ba');
    expect(fromServer(doc, { step: 4, item: 12 }, 'c1').lessonId).toBe('sukoon_sad');
    expect(fromServer(doc, { step: 5, item: 26 }, 'c1').lessonId).toBe('shaddah_ya');
    expect(fromServer(doc, { step: 6, item: 0 }, 'c1').lessonId).toBe('madd_ba');
  });

  it('keeps ha (ه) before waw (و), as the server does', () => {
    expect(fromServer(doc, { step: 0, item: 25 }, 'c1').lessonId).toBe('ha');
    expect(fromServer(doc, { step: 0, item: 26 }, 'c1').lessonId).toBe('waw');
  });

  it('marks a finished child as done, and clamps an out-of-range item', () => {
    expect(fromServer(doc, { step: 7, item: 0, finished: true }, 'c1').phase).toBe('done');
    expect(fromServer(doc, { step: 0, item: 99 }, 'c1').lessonId).toBe('ya');
  });

  it('a child beyond the enabled stages on the old Qaida sees "coming soon", not "done"', () => {
    const s = resume(lettersAndHarakat, fromServer(doc, { step: 4, item: 2 }, 'c1'));
    expect(s.phase).toBe('soon');
    expect(s.furthestLessonId).toBe('sukoon_tha');
  });

  it('resumes an existing child in the new player at the same letter', () => {
    const s = resume(lettersAndHarakat, fromServer(doc, { step: 0, item: 5 }, 'c1'));
    expect(lettersAndHarakat.lessons[s.lessonIndex].id).toBe('haa');
    expect(s.phase).toBe('intro');
  });

  it('round-trips through toServer for every lesson that has a server twin', () => {
    for (let step = 0; step < 7; step++) {
      const count = step < 2 ? 28 : 27;
      for (let item = 0; item < count; item++) {
        const back = toServer(doc, fromServer(doc, { step, item }, 'c1'));
        if (step === 2) expect(back!.step).toBe(2); // a practice lesson groups several letters and stands for its last
        else expect(back).toEqual({ step, item });
      }
    }
    expect(toServer(doc, { version: 1, childId: 'c1', lessonId: 'words_1', phase: 'intro', heard: [], stars: 0, updatedAt: 't' })).toBeNull();
  });

  it('builds the server item keys used by kids/qaida/answer', () => {
    const L = (id: string) => doc.lessons.find((l) => l.id === id)!;
    expect(serverItemKey(doc, L('alif'))).toBe('letters.01');
    expect(serverItemKey(doc, L('ya'))).toBe('letters.28');
    expect(serverItemKey(doc, L('joined_ba'))).toBe('forms.02');
    expect(serverItemKey(doc, L('harakat_1'), { audio: 'tha_kasra.mp3' })).toBe('short_vowels.03');
    expect(toServer(doc, { version: 1, childId: 'c1', lessonId: 'harakat_1', phase: 'intro', heard: [], stars: 0, updatedAt: 't' })).toEqual({ step: 2, item: 2 }); // tha, its last letter
    expect(serverItemKey(doc, L('madd_ba'))).toBe('madd.01');
    expect(serverItemKey(doc, L('madd_alif'))).toBeNull(); // the server has no madd on alif
    expect(serverItemKey(doc, L('words_1'))).toBeNull();
  });
});

describe('merging local and server progress', () => {
  const r = (lessonId: string, phase: ProgressRecord['phase'] = 'intro', stars = 0): ProgressRecord => ({ version: 1, childId: 'c1', lessonId, phase, heard: [], stars, updatedAt: 't' });

  it('offline: uses local progress', () => {
    expect(mergeProgress(doc, { local: r('ba'), server: r('sad'), online: false })).toEqual({ record: r('ba'), push: false });
  });

  it('online: the server wins when it is level or ahead', () => {
    expect(mergeProgress(doc, { local: r('ba', 'quiz', 5), server: r('sad', 'intro', 3), online: true })).toEqual({ record: { ...r('sad', 'intro', 5), replay: null }, push: false });
    expect(mergeProgress(doc, { local: r('ba'), server: r('ba'), online: true }).record).toMatchObject(r('ba'));
  });

  it('on reconnect: local work done offline that is further along wins, and is pushed', () => {
    expect(mergeProgress(doc, { local: r('sad', 'quiz', 40), server: r('ba', 'intro', 3), online: true })).toEqual({ record: r('sad', 'quiz', 40), push: true });
  });

  it('a later phase in the same lesson counts as further along', () => {
    expect(compareProgress(doc, r('ba', 'quiz'), r('ba', 'hear'))).toBeGreaterThan(0);
  });

  it('first run: whichever record exists', () => {
    expect(mergeProgress(doc, { local: null, server: r('ba'), online: true })).toEqual({ record: r('ba'), push: false });
    expect(mergeProgress(doc, { local: r('ba'), server: null, online: true })).toEqual({ record: r('ba'), push: true });
    expect(mergeProgress(doc, { local: null, server: null, online: false }).record).toBeNull();
  });
});

describe('choosing the audio source', () => {
  const approved = { url: 'https://x/ba.mp3', version: 'v2' };
  it('plays the bundled file when there is no approved server recording', () => {
    expect(chooseSource('ba.mp3', { online: true })).toEqual({ kind: 'bundled', file: 'ba.mp3' });
  });
  it('downloads the approved recording when online, and plays the cached copy afterwards, also offline', () => {
    expect(chooseSource('ba.mp3', { approved, online: true })).toEqual({ kind: 'remote', url: approved.url, cacheAs: 'ba.v2.mp3' });
    expect(chooseSource('ba.mp3', { approved, online: false, cachedVersion: 'v2' })).toEqual({ kind: 'cached', file: 'ba.v2.mp3' });
  });
  it('ignores a cached copy of a replaced recording', () => {
    expect(chooseSource('ba.mp3', { approved, online: true, cachedVersion: 'v1' }).kind).toBe('remote');
    expect(chooseSource('ba.mp3', { approved, online: false, cachedVersion: 'v1' }).kind).toBe('bundled');
  });
});

describe('never behind the server', () => {
  const rec = (lessonId: string, over: Partial<ProgressRecord> = {}): ProgressRecord => ({ version: 1, childId: 'c1', lessonId, phase: 'intro', heard: [], stars: 0, updatedAt: 't', ...over });

  it('never sends a lesson behind the server\u2019s', () => {
    expect(syncLessonId(doc, rec('ba'), 'sad')).toBe('sad');
    expect(syncLessonId(doc, rec('sad'), 'ba')).toBe('sad');
    expect(syncLessonId(doc, rec('ba'), null)).toBe('ba');
  });

  it('replaying from "coming soon" keeps the furthest place in every saved record', () => {
    let s = resume(lettersAndHarakat, fromServer(doc, { step: 3, item: 0 }, 'c1')); // tanween_ba, switched off
    expect(s.phase).toBe('soon');
    s = transition(lettersAndHarakat, s, { type: 'REPLAY_ALL' }).state;
    expect(s).toMatchObject({ lessonIndex: 0, phase: 'intro', replaying: true });
    const rng = seeded(2);
    for (let n = 0; n < 3; n++) {
      s = completeLesson(lettersAndHarakat, s, rng);
      const r = toRecord(lettersAndHarakat, s, 'c1');
      expect(r.lessonId).toBe('tanween_ba');
      expect(compareProgress(doc, r, fromServer(doc, { step: 3, item: 0 }, 'c1'))).toBeGreaterThanOrEqual(0);
      expect(syncLessonId(doc, r, 'tanween_ba')).toBe('tanween_ba');
    }
    expect(s.stars).toBe(9);
  });

  it('a replay resumes where it was, and its end returns to "coming soon"', () => {
    const mid = rec('tanween_ba', { phase: 'soon', replay: { lessonId: 'ba', phase: 'harakat', heard: [0] } });
    const s = resume(lettersAndHarakat, mid);
    expect(s).toMatchObject({ replaying: true, phase: 'harakat', heard: [0], furthestLessonId: 'tanween_ba' });
    const atLast = resume(lettersAndHarakat, rec('tanween_ba', { phase: 'soon', replay: { lessonId: 'harakat_7', phase: 'intro', heard: [] } }));
    const end = completeLesson(lettersAndHarakat, atLast);
    expect(end).toMatchObject({ phase: 'soon', replaying: false, furthestLessonId: 'tanween_ba' });
  });

  it('a replay started mid-course (parent reset) ends at the furthest lesson and play carries on from there', () => {
    let s: PlayerState = { ...initialState(), lessonIndex: 0, furthestLessonId: 'ta', replaying: true };
    s = completeLesson(lettersAndHarakat, s); // alif
    expect(s).toMatchObject({ lessonIndex: 1, replaying: true });
    s = completeLesson(lettersAndHarakat, s); // ba
    expect(s).toMatchObject({ lessonIndex: 2, phase: 'intro', replaying: false, furthestLessonId: 'ta' });
    expect(toRecord(lettersAndHarakat, s, 'c1')).toMatchObject({ lessonId: 'ta', replay: null });
  });

  it('a server that is ahead wins online, but the local replay is kept', () => {
    const local = rec('ba', { stars: 12, replay: { lessonId: 'ta', phase: 'intro', heard: [] } });
    const { record, push } = mergeProgress(doc, { local, server: rec('sad'), online: true });
    expect(push).toBe(false);
    expect(record).toMatchObject({ lessonId: 'sad', stars: 12, replay: { lessonId: 'ta' } });
  });

  it('normal play moves the furthest lesson forward and never back', () => {
    let s = completeLesson(lettersAndHarakat, initialState());
    expect(s.furthestLessonId).toBe('ba');
    s = transition(lettersAndHarakat, { ...s, furthestLessonId: 'sad' }, { type: 'TAP_GLYPH' }).state;
    expect(s.furthestLessonId).toBe('sad');
  });
});
