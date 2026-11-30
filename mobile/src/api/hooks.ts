import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';

import { useAuth } from '@/auth/AuthProvider';
import { currentLanguage } from '@/i18n';

import { Api } from './endpoints';
import type { EnrollmentDetail, TrackCode } from './types';

/** Localised resources are cached per language so a switch never shows stale strings. */
const lang = () => currentLanguage();

export const qk = {
  tracks: () => ['tracks', lang()] as const,
  courses: (track: TrackCode, level?: string, q?: string) => ['courses', lang(), track, level ?? '', q ?? ''] as const,
  course: (slug: string) => ['course', lang(), slug] as const,
  enrollments: () => ['enrollments', lang()] as const,
  enrollment: (id: number) => ['enrollment', lang(), id] as const,
  live: (scope: 'upcoming' | 'past') => ['live', lang(), scope] as const,
  conversations: () => ['conversations'] as const,
  orders: () => ['orders', lang()] as const,
  invoices: () => ['invoices'] as const,
};

export function useTracks() {
  return useQuery({ queryKey: qk.tracks(), queryFn: Api.tracks, staleTime: 10 * 60_000 });
}

export function useCourses(track: TrackCode, level?: string, q?: string) {
  return useQuery({
    queryKey: qk.courses(track, level, q),
    queryFn: () => Api.courses({ track, level: level || undefined, q: q || undefined }),
  });
}

export function useCourse(slug: string | undefined) {
  return useQuery({ queryKey: qk.course(slug ?? ''), queryFn: () => Api.course(slug!), enabled: !!slug });
}

export function useEnrollments() {
  const { user } = useAuth();
  return useQuery({ queryKey: qk.enrollments(), queryFn: Api.enrollments, enabled: !!user });
}

export function useEnrollment(id: number | undefined) {
  return useQuery({ queryKey: qk.enrollment(id ?? 0), queryFn: () => Api.enrollment(id!), enabled: !!id });
}

export function useLiveSessions(scope: 'upcoming' | 'past') {
  const { user } = useAuth();
  return useQuery({ queryKey: qk.live(scope), queryFn: () => Api.liveSessions(scope), enabled: !!user });
}

export function useConversations(pollMs?: number) {
  const { user } = useAuth();
  return useQuery({
    queryKey: qk.conversations(),
    queryFn: Api.conversations,
    enabled: !!user,
    refetchInterval: pollMs,
  });
}

export function useOrders() {
  return useQuery({ queryKey: qk.orders(), queryFn: Api.orders });
}

export function useInvoices() {
  return useQuery({ queryKey: qk.invoices(), queryFn: Api.invoices });
}

/** Optimistically ticks a lesson, then reconciles progress with the server value. */
export function useCompleteLesson(enrollmentId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (lessonId: number) => Api.completeLesson(enrollmentId, lessonId),
    onMutate: async (lessonId) => {
      const key = qk.enrollment(enrollmentId);
      await qc.cancelQueries({ queryKey: key });
      const prev = qc.getQueryData<EnrollmentDetail>(key);
      if (prev) {
        qc.setQueryData<EnrollmentDetail>(key, {
          ...prev,
          modules: prev.modules.map((m) => ({
            ...m,
            lessons: m.lessons.map((l) => (l.id === lessonId ? { ...l, completed: true } : l)),
          })),
        });
      }
      return { prev };
    },
    onError: (_e, _id, ctx) => {
      if (ctx?.prev) qc.setQueryData(qk.enrollment(enrollmentId), ctx.prev);
    },
    onSuccess: (res) => {
      qc.setQueryData<EnrollmentDetail>(qk.enrollment(enrollmentId), (d) => (d ? { ...d, progress_percent: res.progress_percent } : d));
      qc.invalidateQueries({ queryKey: ['enrollments'] });
    },
  });
}
