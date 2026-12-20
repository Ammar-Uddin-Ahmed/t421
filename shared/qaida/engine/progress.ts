import { curriculumIndexFor, docIndex, type Curriculum } from './curriculum';
import { pickQuiz, type Rng } from './quiz';
import { PHASES, type LessonsDoc, type Phase, type PlayerState, type ProgressRecord } from './types';

/** Where progress is kept on the device: localStorage on the web, AsyncStorage on mobile. Keyed by child id. */
export interface ProgressStore {
  load(childId: string): Promise<ProgressRecord | null>;
  save(record: ProgressRecord): Promise<void>;
  clear(childId: string): Promise<void>;
}

/** A store for tests, and for the moment before real storage is ready. */
export class MemoryProgressStore implements ProgressStore {
  private data = new Map<string, ProgressRecord>();
  async load(childId: string) {
    const r = this.data.get(childId);
    return r ? structuredClone(r) : null;
  }
  async save(record: ProgressRecord) {
    this.data.set(record.childId, structuredClone(record));
  }
  async clear(childId: string) {
    this.data.delete(childId);
  }
}

/** What the child sees after the last enabled lesson: "done" only when no stage is switched off. */
export const endPhase = (c: Curriculum): Phase => (c.doc.stages.every((s) => s.enabled) ? 'done' : 'soon');

/** The further of two lesson ids in lessons.json order. */
export function furtherLesson(doc: LessonsDoc, a: string | null, b: string | null): string | null {
  if (a === null) return b;
  if (b === null) return a;
  return docIndex(doc, b) > docIndex(doc, a) ? b : a;
}

export function toRecord(c: Curriculum, s: PlayerState, childId: string, now = new Date().toISOString()): ProgressRecord {
  const lesson = c.lessons[s.lessonIndex];
  const base = { version: 1 as const, childId, stars: s.stars, updatedAt: now };
  if (s.replaying && lesson) {
    return { ...base, lessonId: s.furthestLessonId, phase: 'soon', heard: [], replay: { lessonId: lesson.id, phase: s.phase, heard: [...s.heard] } };
  }
  if (!lesson) {
    return { ...base, lessonId: s.furthestLessonId ?? c.lessons[c.lessons.length - 1]?.id ?? null, phase: s.phase, heard: [], replay: null };
  }
  return { ...base, lessonId: lesson.id, phase: s.phase, heard: [...s.heard], replay: null };
}

export function initialState(): PlayerState {
  return { lessonIndex: 0, phase: 'intro', heard: [], quiz: null, stars: 0, lastStars: 0, furthestLessonId: null, replaying: false };
}

/** Puts a state at the start of lesson i, or at the end when i is past the last lesson. */
function atLesson(c: Curriculum, s: PlayerState, i: number): PlayerState {
  return i >= c.lessons.length ? { ...s, lessonIndex: c.lessons.length, phase: endPhase(c) } : { ...s, lessonIndex: i, phase: 'intro' };
}

/**
 * Rebuilds the exact place from a record. A lesson that is now switched off (or gone) resumes at the start of the
 * next enabled lesson, or at "coming soon" when none is left. A quiz is asked again, freshly. A reward that was
 * showing moves on to the next lesson. A replay in progress carries on.
 */
export function resume(c: Curriculum, rec: ProgressRecord | null, rng: Rng = Math.random): PlayerState {
  const s: PlayerState = { ...initialState(), stars: rec?.stars ?? 0, furthestLessonId: rec?.lessonId ?? null };
  if (!rec) return s;

  if (rec.replay) {
    const i = c.lessons.findIndex((l) => l.id === rec.replay!.lessonId);
    if (i >= 0) return placeIn(c, { ...s, replaying: true }, i, rec.replay.phase, rec.replay.heard, rng);
  }

  const index = curriculumIndexFor(c, rec.lessonId);
  if (index >= c.lessons.length) return atLesson(c, s, index);
  if (c.lessons[index].id !== rec.lessonId) return atLesson(c, s, index);
  return placeIn(c, s, index, rec.phase, rec.heard, rng);
}

function placeIn(c: Curriculum, s: PlayerState, index: number, phase: Phase, heard: number[], rng: Rng): PlayerState {
  if (phase === 'reward' || phase === 'soon' || phase === 'done') {
    const next = atLesson(c, s, index + 1);
    return next.lessonIndex >= c.lessons.length ? { ...next, replaying: false } : next;
  }
  const lesson = c.lessons[index];
  return {
    ...s,
    lessonIndex: index,
    phase,
    heard: heard.filter((i) => i >= 0 && i < lesson.items.length),
    quiz: phase === 'quiz' ? pickQuiz(c, index, rng) : null,
  };
}

/** Orders two records by how far along they are, in full lessons.json order. Positive if a is further. */
export function compareProgress(doc: LessonsDoc, a: ProgressRecord, b: ProgressRecord): number {
  const rank = (r: ProgressRecord) => [docIndex(doc, r.lessonId), PHASES.indexOf(r.phase), r.heard.length];
  const [x, y] = [rank(a), rank(b)];
  for (let i = 0; i < x.length; i++) if (x[i] !== y[i]) return x[i] - y[i];
  return 0;
}

/**
 * Which record to resume from.
 * - Offline: the local record.
 * - Online: the server is the source of truth, unless the local record is further along (work done offline
 *   that has not reached the server yet). Then the local record wins and should be pushed.
 * Stars never go down: the higher count is kept either way.
 */
export function mergeProgress(
  doc: LessonsDoc,
  opts: { local: ProgressRecord | null; server: ProgressRecord | null; online: boolean },
): { record: ProgressRecord | null; push: boolean } {
  const { local, server, online } = opts;
  if (!online || !server) return { record: local ?? server, push: online && !!local && !server };
  if (!local) return { record: server, push: false };
  const localAhead = compareProgress(doc, local, server) > 0;
  // A replay kept on this device survives, as long as the furthest place is the server's or beyond.
  const winner = localAhead ? local : { ...server, replay: local.replay ?? null };
  return { record: { ...winner, stars: Math.max(local.stars, server.stars) }, push: localAhead };
}

/**
 * The lesson id to send to kids/qaida/sync: the record's furthest lesson, but never one behind the server's.
 * The server checks this too; the player must not even ask to move a child back.
 */
export function syncLessonId(doc: LessonsDoc, rec: ProgressRecord, serverLessonId: string | null): string | null {
  return furtherLesson(doc, serverLessonId, rec.lessonId);
}
