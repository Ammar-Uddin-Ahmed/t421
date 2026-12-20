import { letterOfAudio } from './curriculum';
import type { Lesson, LessonsDoc, ProgressRecord, ServerPosition } from './types';

/**
 * The existing server Qaida (backend/app/Support/Qaida.php) has 7 steps. Each step is one item per letter, in
 * ArabicAlphabet order. "letters" and "forms" include alif (28 items); the others start at ba (27 items).
 * Item keys are "<step>.<nn>", with nn counted from 01.
 */
export const SERVER_STEPS = [
  { key: 'letters', stage: 'letters', withAlif: true, lessonId: (l: string) => l },
  { key: 'forms', stage: 'joined', withAlif: true, lessonId: (l: string) => `joined_${l}` },
  { key: 'short_vowels', stage: 'harakat', withAlif: false, lessonId: null },
  { key: 'tanween', stage: 'tanween', withAlif: false, lessonId: (l: string) => `tanween_${l}` },
  { key: 'sukun', stage: 'sukoon', withAlif: false, lessonId: (l: string) => `sukoon_${l}` },
  { key: 'shadda', stage: 'shaddah', withAlif: false, lessonId: (l: string) => `shaddah_${l}` },
  { key: 'madd', stage: 'madd', withAlif: false, lessonId: (l: string) => `madd_${l}` },
] as const;

type ServerStep = (typeof SERVER_STEPS)[number];

/** Letter ids in alphabet order, read from the letters stage of lessons.json. */
export function letterIds(doc: LessonsDoc): string[] {
  return doc.lessons.filter((l) => l.stage === 'letters').map((l) => l.id);
}

const stepLetters = (doc: LessonsDoc, s: ServerStep) => (s.withAlif ? letterIds(doc) : letterIds(doc).filter((l) => l !== 'alif'));

/** The harakat practice lesson that drills this letter. */
function harakatLessonFor(doc: LessonsDoc, letter: string): Lesson | undefined {
  return doc.lessons.find((l) => l.stage === 'harakat' && l.items.some((i) => i.audio === `${letter}_fatha.mp3`));
}

/**
 * The letter a lesson is about, or null for lessons with no single letter (words). A harakat practice lesson
 * covers several letters: it stands for its LAST one, so the server accepts answers for every letter in it.
 */
function lessonLetter(lesson: Lesson, item?: { audio: string }): string | null {
  if (lesson.stage === 'harakat') return letterOfAudio((item ?? lesson.items[lesson.items.length - 1]).audio);
  if (lesson.stage === 'words') return null;
  return letterOfAudio(lesson.audio ?? lesson.items[0].audio);
}

/**
 * Old server position -> a new progress record, so a child who already started keeps their place.
 * The child resumes at the start (intro) of the lesson matching the server item they had reached.
 */
export function fromServer(doc: LessonsDoc, pos: ServerPosition, childId: string, now = new Date().toISOString()): ProgressRecord {
  const base = { version: 1 as const, childId, heard: [], stars: 0, updatedAt: now };
  const step = SERVER_STEPS[pos.step];
  if (pos.finished || !step) return { ...base, lessonId: doc.lessons[doc.lessons.length - 1].id, phase: 'done' };
  const letters = stepLetters(doc, step);
  const letter = letters[Math.min(Math.max(pos.item, 0), letters.length - 1)];
  const lessonId = step.lessonId ? step.lessonId(letter) : harakatLessonFor(doc, letter)?.id;
  return { ...base, lessonId: lessonId ?? null, phase: 'intro' };
}

/** A progress record -> the server's { step, item }, for PUT kids/qaida. Null when the lesson has no server twin. */
export function toServer(doc: LessonsDoc, rec: ProgressRecord): { step: number; item: number } | null {
  const lesson = doc.lessons.find((l) => l.id === rec.lessonId);
  if (!lesson) return null;
  const stepIndex = SERVER_STEPS.findIndex((s) => s.stage === lesson.stage);
  const letter = lessonLetter(lesson);
  if (stepIndex < 0 || letter === null) return null;
  const item = stepLetters(doc, SERVER_STEPS[stepIndex]).indexOf(letter);
  return item < 0 ? null : { step: stepIndex, item };
}

/** The server item key for kids/qaida/answer, e.g. "letters.02" or "short_vowels.01". Null when there is none. */
export function serverItemKey(doc: LessonsDoc, lesson: Lesson, item?: { audio: string }): string | null {
  const step = SERVER_STEPS.find((s) => s.stage === lesson.stage);
  const letter = lessonLetter(lesson, item);
  if (!step || letter === null) return null;
  const n = stepLetters(doc, step).indexOf(letter);
  return n < 0 ? null : `${step.key}.${String(n + 1).padStart(2, '0')}`;
}
