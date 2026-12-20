import type { Lesson, LessonsDoc } from './types';

/** The lessons the child will meet: those of enabled stages, in lessons.json order. */
export interface Curriculum {
  doc: LessonsDoc;
  lessons: Lesson[];
}

export function buildCurriculum(doc: LessonsDoc): Curriculum {
  const on = new Set(doc.stages.filter((s) => s.enabled).map((s) => s.id));
  return { doc, lessons: doc.lessons.filter((l) => on.has(l.stage)) };
}

/** Position of a lesson in the full lessons.json, enabled or not. -1 if unknown. */
export function docIndex(doc: LessonsDoc, lessonId: string | null): number {
  return lessonId === null ? -1 : doc.lessons.findIndex((l) => l.id === lessonId);
}

/**
 * Where a saved lesson id lands in the curriculum: its own index if enabled; otherwise the next enabled lesson
 * after it in lessons.json (a disabled stage is skipped, never repeated). Returns lessons.length when none is left.
 */
export function curriculumIndexFor(c: Curriculum, lessonId: string | null): number {
  if (lessonId === null) return 0;
  const own = c.lessons.findIndex((l) => l.id === lessonId);
  if (own >= 0) return own;
  const at = docIndex(c.doc, lessonId);
  if (at < 0) return 0;
  const next = c.lessons.findIndex((l) => docIndex(c.doc, l.id) > at);
  return next < 0 ? c.lessons.length : next;
}

/** The letter a file belongs to, from the naming rule: "ba_fatha.mp3" -> "ba". */
export const letterOfAudio = (file: string): string => file.replace(/\.mp3$/, '').split('_')[0];
