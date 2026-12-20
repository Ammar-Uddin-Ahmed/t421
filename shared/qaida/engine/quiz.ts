import type { Curriculum } from './curriculum';
import type { Quiz, QuizChoice } from './types';

/** Returns a number in [0, 1). Inject a seeded one in tests. */
export type Rng = () => number;

const pick = <T>(xs: T[], rng: Rng): T => xs[Math.floor(rng() * xs.length)];

function shuffle<T>(xs: T[], rng: Rng): T[] {
  const a = [...xs];
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(rng() * (i + 1));
    [a[i], a[j]] = [a[j], a[i]];
  }
  return a;
}

export const QUIZ_SIZE = 3;

/**
 * "Which one did you hear?": the target is one of this lesson's items. The other choices come from the lesson
 * itself, then from the nearest lessons of the same stage, so that all choices sound different and look different.
 * Lessons whose items share one sound (joined forms) still get a fair question this way.
 */
export function pickQuiz(c: Curriculum, lessonIndex: number, rng: Rng = Math.random): Quiz {
  const lesson = c.lessons[lessonIndex];
  const own = uniqueBySound(lesson.items);
  const target = pick(own, rng);
  const chosen: QuizChoice[] = [target];
  const fits = (x: QuizChoice) => !chosen.some((y) => y.audio === x.audio || y.glyph === x.glyph);

  for (const x of shuffle(own, rng)) if (chosen.length < QUIZ_SIZE && fits(x)) chosen.push(x);

  // Nearest lessons first: 1 after, 1 before, 2 after, ...
  const sameStage = c.lessons.map((l, i) => ({ l, i })).filter(({ l, i }) => i !== lessonIndex && l.stage === lesson.stage);
  sameStage.sort((a, b) => Math.abs(a.i - lessonIndex) - Math.abs(b.i - lessonIndex) || b.i - a.i);
  for (const { l } of sameStage) {
    if (chosen.length >= QUIZ_SIZE) break;
    // Same kind of sound as the target when there is one (fatha with fatha), so the child compares letters.
    const kind = target.audio.replace(/^[a-z]+/, '');
    const like = l.items.find((x) => x.audio.replace(/^[a-z]+/, '') === kind) ?? l.items[0];
    if (like && fits(like)) chosen.push(like);
  }

  const choices = shuffle(chosen, rng).map(({ glyph, audio }) => ({ glyph, audio }));
  return { choices, answer: choices.findIndex((x) => x.audio === target.audio), misses: 0 };
}

function uniqueBySound<T extends QuizChoice>(items: T[]): T[] {
  const seen = new Set<string>();
  return items.filter((x) => (seen.has(x.audio) ? false : (seen.add(x.audio), true)));
}

/** Stars for a question: 3 on the first try, 2 on the second, 1 after that. Never 0. */
export const starsFor = (misses: number): number => Math.max(1, 3 - misses);
