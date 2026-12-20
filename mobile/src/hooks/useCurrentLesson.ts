import { useEnrollment, useEnrollments, useEnrollmentPath } from '@/api/hooks';

/** The learner's current lesson, from the server path of the first active enrollment (GET /enrollments/{id}/path). */
export function useCurrentLesson() {
  const enrollments = useEnrollments();
  const active = enrollments.data?.find((e) => e.status === 'active');
  const path = useEnrollmentPath(active?.id);
  const detail = useEnrollment(active?.id);

  const units = path.data?.units ?? [];
  const currentId = path.data?.current_lesson_id ?? null;
  let next: { lesson: { id: number; title: string; has_phrases: boolean }; unit: { index: number; title: string; done: number; total: number } } | null = null;
  if (currentId !== null) {
    const index = units.findIndex((u) => u.steps.some((s) => s.id === currentId));
    const unit = units[index];
    const step = unit?.steps.find((s) => s.id === currentId);
    if (unit && step) next = { lesson: { id: step.id, title: step.title, has_phrases: step.has_phrases }, unit: { index: index + 1, title: unit.title, done: unit.completed_steps, total: unit.total_steps } };
  }
  return {
    enrollments,
    active,
    path,
    units,
    detail,
    next,
    isLoading: enrollments.isLoading || (!!active && path.isLoading),
    /** Path params for the existing lesson screen, or null when there is nothing to open. */
    href: next && active ? ({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(active.id), lessonId: String(next.lesson.id) } } as const) : null,
  };
}
