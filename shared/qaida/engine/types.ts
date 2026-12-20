/** Shapes of lessons.json and of the player's state. Plain TypeScript, no framework. */

export interface LessonItem {
  glyph: string;
  audio: string;
}

export interface Lesson {
  id: string;
  stage: string;
  glyph: string;
  /** The lesson's own sound (a letter's name). Null for practice lessons, which have only items. */
  audio: string | null;
  items: LessonItem[];
}

export interface StageSwitch {
  id: string;
  enabled: boolean;
}

export interface LessonsDoc {
  version: number;
  stages: StageSwitch[];
  priority?: string[];
  lessons: Lesson[];
}

/**
 * intro: big glyph. hear: its sound, with slow repeat. harakat: tap each item. quiz: which did you hear. reward: stars.
 * soon: every enabled lesson is behind the child, but some stages are still switched off ("more lessons are coming").
 * done: the whole Qaida is finished and every stage is on.
 */
export type Phase = 'intro' | 'hear' | 'harakat' | 'quiz' | 'reward' | 'soon' | 'done';

/** Order used to tell which of two records is further along. */
export const PHASES: readonly Phase[] = ['intro', 'hear', 'harakat', 'quiz', 'reward', 'soon', 'done'];

export interface QuizChoice {
  glyph: string;
  audio: string;
}

export interface Quiz {
  choices: QuizChoice[];
  /** Index of the right choice. */
  answer: number;
  /** Wrong taps so far. There is no failure: the child keeps trying. */
  misses: number;
}

export interface PlayerState {
  /** Index into Curriculum.lessons (enabled stages only). Equal to its length at the end. */
  lessonIndex: number;
  phase: Phase;
  /** Harakat items the child has tapped, by index. */
  heard: number[];
  quiz: Quiz | null;
  /** Stars for the whole Qaida. */
  stars: number;
  /** Stars won in the reward now showing. */
  lastStars: number;
  /**
   * The furthest lesson the child has reached. It may be in a stage that is switched off (a child who was further on
   * the old Qaida). It never moves backward. Null before the first lesson.
   */
  furthestLessonId: string | null;
  /** Playing earlier lessons again for stars, from the "coming soon" screen. It never lowers furthestLessonId. */
  replaying: boolean;
}

/** Saved after every step, keyed by child id. Stored locally and mirrored to the server when online. */
export interface ProgressRecord {
  version: 1;
  childId: string;
  /** The furthest place: never behind the server's. */
  lessonId: string | null;
  phase: Phase;
  heard: number[];
  stars: number;
  updatedAt: string;
  /** Where a replay is, while the child is replaying. lessonId and phase above stay at the furthest place. */
  replay?: { lessonId: string; phase: Phase; heard: number[] } | null;
}

/** The existing GET kids/qaida position. */
export interface ServerPosition {
  step: number;
  item: number;
  finished?: boolean;
}
