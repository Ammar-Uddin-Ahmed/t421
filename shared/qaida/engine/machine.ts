import { curriculumIndexFor, type Curriculum } from './curriculum';
import { endPhase, furtherLesson } from './progress';
import { pickQuiz, starsFor, type Rng } from './quiz';
import { serverItemKey } from './server';
import type { PlayerState } from './types';
import { SLOW_RATE } from './audio';

/**
 * The lesson player as a pure state machine. The screens send events and carry out the effects in order.
 *
 *   intro --tap glyph--> hear --next--> harakat --all items tapped--> quiz --right answer--> reward --done--> next intro
 *
 * A lesson with no sound of its own (a practice lesson) goes from intro straight to harakat.
 * A wrong answer replays the sound and the child tries again. There is no failure state.
 */
export type PlayerEvent =
  | { type: 'TAP_GLYPH' }
  | { type: 'REPLAY'; slow?: boolean }
  | { type: 'NEXT' }
  | { type: 'TAP_ITEM'; index: number }
  | { type: 'ANSWER'; index: number }
  | { type: 'REWARD_DONE' }
  /** From "coming soon" or "done": play the enabled lessons again from the start, for stars. */
  | { type: 'REPLAY_ALL' };

export type Effect =
  | { type: 'play'; file: string; rate: number }
  | { type: 'stop' }
  /** POST kids/qaida/answer. Sent once per question, on the first pick, as the current screen does. */
  | { type: 'answer'; itemKey: string; correct: boolean }
  /** Persist toRecord(state) now. */
  | { type: 'save' };

export interface Step {
  state: PlayerState;
  effects: Effect[];
}

const play = (file: string, slow = false): Effect => ({ type: 'play', file, rate: slow ? SLOW_RATE : 1 });
const SAVE: Effect = { type: 'save' };

export function transition(c: Curriculum, s: PlayerState, e: PlayerEvent, rng: Rng = Math.random): Step {
  if (e.type === 'REPLAY_ALL') {
    if ((s.phase !== 'soon' && s.phase !== 'done') || c.lessons.length === 0) return { state: s, effects: [] };
    return { state: { ...s, lessonIndex: 0, phase: 'intro', heard: [], quiz: null, lastStars: 0, replaying: true }, effects: [SAVE] };
  }
  const step = lessonStep(c, s, e, rng);
  // The furthest lesson only ever moves forward, and not while replaying.
  const n = step.state;
  if (n !== s && !n.replaying) {
    const here = c.lessons[Math.min(n.lessonIndex, c.lessons.length - 1)]?.id ?? null;
    const furthest = furtherLesson(c.doc, n.furthestLessonId, here);
    if (furthest !== n.furthestLessonId) step.state = { ...n, furthestLessonId: furthest };
  }
  return step;
}

function lessonStep(c: Curriculum, s: PlayerState, e: Exclude<PlayerEvent, { type: 'REPLAY_ALL' }>, rng: Rng): Step {
  const lesson = c.lessons[s.lessonIndex];
  const same: Step = { state: s, effects: [] };
  if (!lesson || s.phase === 'done' || s.phase === 'soon') return same;

  switch (e.type) {
    case 'TAP_GLYPH': {
      if (s.phase !== 'intro') return same;
      if (!lesson.audio) return { state: { ...s, phase: 'harakat', heard: [] }, effects: [SAVE] };
      return { state: { ...s, phase: 'hear' }, effects: [play(lesson.audio), SAVE] };
    }

    case 'REPLAY': {
      if (s.phase === 'hear' && lesson.audio) return { state: s, effects: [play(lesson.audio, e.slow)] };
      if (s.phase === 'quiz' && s.quiz) return { state: s, effects: [play(s.quiz.choices[s.quiz.answer].audio, e.slow)] };
      return same;
    }

    case 'NEXT': {
      if (s.phase === 'hear') return { state: { ...s, phase: 'harakat', heard: [] }, effects: [{ type: 'stop' }, SAVE] };
      // Next on the vowel tiles opens only once every tile has been heard; then on to the quiz, which starts by playing its sound.
      if (s.phase !== 'harakat' || s.heard.length < lesson.items.length) return same;
      const quiz = pickQuiz(c, s.lessonIndex, rng);
      return { state: { ...s, phase: 'quiz', quiz }, effects: [{ type: 'stop' }, play(quiz.choices[quiz.answer].audio), SAVE] };
    }

    case 'TAP_ITEM': {
      if (s.phase !== 'harakat') return same;
      const item = lesson.items[e.index];
      if (!item) return same;
      const heard = s.heard.includes(e.index) ? s.heard : [...s.heard, e.index].sort((a, b) => a - b);
      // Every item heard unlocks the Next button; the child moves on to the quiz with it.
      return { state: { ...s, heard }, effects: [play(item.audio), SAVE] };
    }

    case 'ANSWER': {
      if (s.phase !== 'quiz' || !s.quiz || !s.quiz.choices[e.index]) return same;
      const q = s.quiz;
      const target = q.choices[q.answer];
      const correct = e.index === q.answer;
      const effects: Effect[] = [];
      if (q.misses === 0) {
        const key = serverItemKey(c.doc, lesson, target);
        if (key) effects.push({ type: 'answer', itemKey: key, correct });
      }
      if (!correct) {
        // Gentle: hear it again, try again.
        return { state: { ...s, quiz: { ...q, misses: q.misses + 1 } }, effects: [...effects, play(target.audio), SAVE] };
      }
      const won = starsFor(q.misses);
      return { state: { ...s, phase: 'reward', quiz: null, stars: s.stars + won, lastStars: won }, effects: [...effects, SAVE] };
    }

    case 'REWARD_DONE': {
      if (s.phase !== 'reward') return same;
      const next = s.lessonIndex + 1;
      const end = next >= c.lessons.length;
      const state: PlayerState = { ...s, lessonIndex: next, phase: end ? endPhase(c) : 'intro', heard: [], quiz: null, lastStars: 0 };
      // A replay ends when it catches up with the furthest lesson (or at the end): the child is back where they really are.
      const caughtUp = s.replaying && (end || next >= curriculumIndexFor(c, s.furthestLessonId));
      return { state: caughtUp ? { ...state, replaying: false } : state, effects: [SAVE] };
    }
  }
}

/** Fraction of the curriculum completed, for the progress bar. */
export function progressFraction(c: Curriculum, s: PlayerState): number {
  if (c.lessons.length === 0) return 1;
  return Math.min(1, (s.lessonIndex + (s.phase === 'reward' ? 1 : 0)) / c.lessons.length);
}
