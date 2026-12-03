import { useEnrollment, useEnrollments } from '@/api/hooks';
import { nextLesson } from '@/lib/learning';

/** The learner's current lesson: the next incomplete lesson of the first active enrollment (existing hooks only). */
export function useCurrentLesson() {
  const enrollments = useEnrollments();
  const active = enrollments.data?.find((e) => e.status === 'active');
  const detail = useEnrollment(active?.id);
  const next = nextLesson(detail.data);
  return {
    enrollments,
    active,
    detail,
    next,
    isLoading: enrollments.isLoading || (!!active && detail.isLoading),
    /** Path params for the existing lesson screen, or null when there is nothing to open. */
    href: next && active ? ({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(active.id), lessonId: String(next.lesson.id) } } as const) : null,
  };
}
