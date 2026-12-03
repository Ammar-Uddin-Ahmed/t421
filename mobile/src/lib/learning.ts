/**
 * Pure helpers that turn existing enrollment data into the Home "Your path" and the "Continue" card.
 * No new API: modules and lessons come from GET /enrollments/{id} (EnrollmentDetail).
 *
 * OPEN DECISION A: what a "unit" on the path is. For now a module is a unit. A unit is done when every lesson in it is
 * completed, the first unit with a lesson left is "now", and every unit after it is locked. Change the rule here only.
 */
import type { EnrollmentDetail } from '@/api/types';

export type PathState = 'done' | 'now' | 'locked';

export type PathUnit = {
  moduleId: number;
  /** 1-based position among all modules. */
  index: number;
  title: string;
  state: PathState;
  done: number;
  total: number;
};

export function buildPath(modules: EnrollmentDetail['modules']): PathUnit[] {
  let nowSeen = false;
  return modules.map((m, i) => {
    const total = m.lessons.length;
    const done = m.lessons.filter((l) => l.completed).length;
    let state: PathState;
    if (total > 0 && done === total) state = 'done';
    else if (!nowSeen) {
      state = 'now';
      nowSeen = true;
    } else state = 'locked';
    return { moduleId: m.id, index: i + 1, title: m.title, state, done, total };
  });
}

/** Keeps the path short on a phone: the last finished unit, the current one and the next two. */
export function pathWindow(units: PathUnit[]): PathUnit[] {
  const nowAt = units.findIndex((u) => u.state === 'now');
  if (nowAt === -1) return units.slice(-3);
  return units.slice(Math.max(0, nowAt - 1), nowAt + 3);
}

/** The first lesson not yet completed, with the unit it belongs to. */
export function nextLesson(detail: EnrollmentDetail | undefined) {
  if (!detail) return null;
  const units = buildPath(detail.modules);
  const unit = units.find((u) => u.state === 'now');
  if (!unit) return null;
  const lesson = detail.modules.find((m) => m.id === unit.moduleId)?.lessons.find((l) => !l.completed);
  return lesson ? { lesson, unit } : null;
}
