import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Alert, Platform } from 'react-native';

import { useAuth } from '@/auth/AuthProvider';
import { currentLanguage } from '@/i18n';
import { useFeature } from '@/lib/useFeature';

import { Api } from './endpoints';
import { ApiError } from './client';
import type { EnrollmentDetail, LeaderboardPeriod, ProgressSummary, ReviewGrade, SettingsInput, TrackCode, User } from './types';

/** Localised resources are cached per language so a switch never shows stale strings. */
const lang = () => currentLanguage();

export const qk = {
  tracks: () => ['tracks', lang()] as const,
  courses: (track: TrackCode, level?: string, q?: string, dialect?: string, cefr?: string) =>
    ['courses', lang(), track, level ?? '', q ?? '', dialect ?? '', cefr ?? ''] as const,
  course: (slug: string) => ['course', lang(), slug] as const,
  enrollments: () => ['enrollments', lang()] as const,
  enrollment: (id: number) => ['enrollment', lang(), id] as const,
  live: (scope: 'upcoming' | 'past') => ['live', lang(), scope] as const,
  conversations: () => ['conversations'] as const,
  orders: () => ['orders', lang()] as const,
  invoices: () => ['invoices'] as const,
  dialects: () => ['dialects', lang()] as const,
  progress: () => ['progress'] as const,
  verse: () => ['verse-of-the-day'] as const,
  experts: () => ['experts'] as const,
  expertSlots: (id: number) => ['experts', id, 'slots'] as const,
  expertBookings: () => ['expert-bookings'] as const,
  path: (id: number) => ['path', lang(), id] as const,
  leaderboard: (period: LeaderboardPeriod) => ['leaderboard', period] as const,
  quiz: (lessonId: number) => ['quiz', lang(), lessonId] as const,
  assignments: (enrollmentId: number) => ['assignments', enrollmentId] as const,
  transcript: () => ['transcript', lang()] as const,
  badges: () => ['badges', lang()] as const,
  reviews: () => ['reviews', lang()] as const,
  focus: () => ['focus', lang()] as const,
  institutions: () => ['institutions', lang()] as const,
  alphabet: () => ['alphabet', lang()] as const,
  placement: () => ['placement', lang()] as const,
  competitions: (cohortId?: number) => ['competitions', cohortId ?? 0] as const,
  familyChallenge: () => ['family-challenge'] as const,
  game: (lessonId: number) => ['game', lang(), lessonId] as const,
  phrases: (lessonId: number, dialect: string) => ['phrases', lessonId, dialect] as const,
  phraseVariant: (phraseId: number, dialect: string) => ['phrase-variant', phraseId, dialect] as const,
};

export function useTracks() {
  return useQuery({ queryKey: qk.tracks(), queryFn: Api.tracks, staleTime: 10 * 60_000 });
}

/** F-030, F-031, F-032: `variety` (MSA or a dialect code) and `cefr` (A1..C2) narrow the Arabic catalogue. */
export function useCourses(track: TrackCode, level?: string, q?: string, variety?: string, cefr?: string) {
  return useQuery({
    queryKey: qk.courses(track, level, q, variety, cefr),
    queryFn: () => Api.courses({ track, level: level || undefined, q: q || undefined, dialect: variety || undefined, cefr: cefr || undefined }),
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
  const liveOn = useFeature('live_sessions');
  return useQuery({ queryKey: qk.live(scope), queryFn: () => Api.liveSessions(scope), enabled: !!user && liveOn });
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

export function useDialects() {
  return useQuery({ queryKey: qk.dialects(), queryFn: Api.dialects, staleTime: 10 * 60_000 });
}

/** F-110 expert booking (adults only; server flag expert_booking). */
export function useExperts() {
  return useQuery({ queryKey: qk.experts(), queryFn: Api.experts });
}

export function useExpertSlots(expertId: number) {
  return useQuery({ queryKey: qk.expertSlots(expertId), queryFn: () => Api.expertSlots(expertId), enabled: expertId > 0 });
}

export function useMyExpertBookings() {
  return useQuery({ queryKey: qk.expertBookings(), queryFn: Api.myExpertBookings });
}

export function useBookExpert() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({ slotId, topic }: { slotId: number; topic: string }) => Api.bookExpert(slotId, topic),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: qk.experts() });
      void qc.invalidateQueries({ queryKey: qk.expertBookings() });
    },
  });
}

export function useCancelExpertBooking() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (id: number) => Api.cancelExpertBooking(id),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: qk.experts() });
      void qc.invalidateQueries({ queryKey: qk.expertBookings() });
    },
  });
}

/** Verse of the day; only asked for while its server flag is on. */
export function useVerseOfTheDay() {
  const on = useFeature('verse_of_the_day');
  return useQuery({ queryKey: qk.verse(), queryFn: Api.verseOfTheDay, enabled: on, staleTime: 60 * 60_000 });
}

export function useProgress() {
  const { user } = useAuth();
  return useQuery({ queryKey: qk.progress(), queryFn: Api.progress, enabled: !!user });
}

/** The learning path of one enrollment (units and steps with their states, from the server). */
export function useEnrollmentPath(id: number | undefined) {
  return useQuery({ queryKey: qk.path(id ?? 0), queryFn: () => Api.enrollmentPath(id!), enabled: !!id });
}

/** F-105 lesson player data (chapters, captions, transcript, playlist, resume). Skipped for a locked lesson. */
export function useLessonPlayer(enrollmentId: number, lessonId: number, enabled = true) {
  return useQuery({
    queryKey: ['lesson-player', lang(), enrollmentId, lessonId] as const,
    queryFn: () => Api.lessonPlayer(enrollmentId, lessonId),
    enabled: enabled && !!enrollmentId && !!lessonId,
  });
}

/** Keeps the cached progress (which also holds the week and daily goal) when a response carries only the summary. */
function mergeSummary(qc: ReturnType<typeof useQueryClient>, summary: Partial<ProgressSummary>) {
  qc.setQueryData<ProgressSummary | undefined>(qk.progress(), (old) => (old ? { ...old, ...summary } : old));
  qc.invalidateQueries({ queryKey: qk.progress() });
}

function alertError(title: string, message: string) {
  if (Platform.OS === 'web') window.alert(message);
  else Alert.alert(title, message);
}

/**
 * PATCH /me/settings with an optimistic update of the signed-in user, rolled back on failure (an error alert is shown).
 * `errorTitle`/`errorBody` are the already-translated texts. Rows should be disabled while `isPending`.
 */
export function useUpdateSettings(errorTitle: string, errorBody: string) {
  const { user, setUserLocal } = useAuth();
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (input: SettingsInput) => Api.updateSettings(input),
    onMutate: (input) => {
      const prev: User | null = user;
      if (prev) setUserLocal({ ...prev, profile: { ...(prev.profile ?? ({} as NonNullable<User['profile']>)), ...input } });
      return { prev };
    },
    onError: (e, _input, ctx) => {
      if (ctx?.prev) setUserLocal(ctx.prev);
      alertError(errorTitle, e instanceof ApiError && e.message ? e.message : errorBody);
    },
    onSuccess: (saved, input) => {
      setUserLocal(saved);
      if (input.daily_goal !== undefined || input.grace_days_enabled !== undefined) qc.invalidateQueries({ queryKey: qk.progress() });
    },
  });
}

/** Records a listened phrase (mode 'listen') and refreshes the daily goal. Failures are logged and never block navigation. */
export function useCompletePhrase() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (phraseId: number) => Api.completePhrase(phraseId),
    onSuccess: (res) => {
      qc.setQueryData<ProgressSummary | undefined>(qk.progress(), (old) => (old ? { ...old, ...res.gamification, daily_goal: res.daily_goal } : old));
      qc.invalidateQueries({ queryKey: qk.progress() });
    },
    onError: (e) => console.warn('phrase completion not recorded', e),
  });
}

export function useLeaderboard(period: LeaderboardPeriod) {
  return useQuery({ queryKey: qk.leaderboard(period), queryFn: () => Api.leaderboard(period) });
}

export function useQuiz(lessonId: number | undefined) {
  return useQuery({ queryKey: qk.quiz(lessonId ?? 0), queryFn: () => Api.quiz(lessonId!), enabled: !!lessonId });
}

/** Submits answers; points, streak and the leaderboard are refreshed from the server afterwards. */
export function useSubmitQuiz(lessonId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (answers: Record<number, number>) => Api.submitQuiz(lessonId, answers),
    onSuccess: (res) => {
      mergeSummary(qc, res.gamification);
      qc.invalidateQueries({ queryKey: ['quiz'] });
      qc.invalidateQueries({ queryKey: ['leaderboard'] });
      // Submitting unlocks "Mark as complete" and the next lesson (LessonGate on the server).
      qc.invalidateQueries({ queryKey: ['enrollment'] });
      qc.invalidateQueries({ queryKey: ['path'] });
    },
  });
}

/** F-073: starts (or resumes) an exam; the server keeps the clock. */
export function useStartExam(lessonId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: () => Api.startExam(lessonId),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['quiz'] }),
  });
}

export function useSubmitExam(lessonId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (answers: Record<number, number>) => Api.submitExam(lessonId, answers),
    onSuccess: (res) => {
      mergeSummary(qc, res.gamification);
      qc.invalidateQueries({ queryKey: ['quiz'] });
      qc.invalidateQueries({ queryKey: ['transcript'] });
      qc.invalidateQueries({ queryKey: ['enrollment'] });
    },
  });
}

/** F-070 */
export function useAssignments(enrollmentId: number | undefined) {
  return useQuery({ queryKey: qk.assignments(enrollmentId ?? 0), queryFn: () => Api.assignments(enrollmentId!), enabled: !!enrollmentId });
}

export function useSubmitAssignment(enrollmentId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({ assignmentId, body }: { assignmentId: number; body: string }) => Api.submitAssignment(assignmentId, body),
    onSuccess: () => qc.invalidateQueries({ queryKey: qk.assignments(enrollmentId) }),
  });
}

/** F-073 */
export function useTranscript() {
  return useQuery({ queryKey: qk.transcript(), queryFn: Api.transcript });
}

/** F-033 */
export function useAlphabet() {
  return useQuery({ queryKey: qk.alphabet(), queryFn: Api.alphabet, staleTime: 60 * 60_000 });
}

/** F-034 */
export function usePlacement() {
  return useQuery({ queryKey: qk.placement(), queryFn: Api.placement });
}

export function useSubmitPlacement() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (answers: Record<number, number>) => Api.submitPlacement(answers),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['placement'] }),
  });
}

/** F-072 */
export function useInstitutions() {
  return useQuery({ queryKey: qk.institutions(), queryFn: Api.institutions });
}

/** F-064 */
export function useFocusAreas() {
  return useQuery({ queryKey: qk.focus(), queryFn: Api.focusAreas });
}

/** F-040 */
export function useReviews() {
  return useQuery({ queryKey: qk.reviews(), queryFn: Api.reviews });
}

export function useGradeReview() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({ itemId, grade }: { itemId: number; grade: ReviewGrade }) => Api.gradeReview(itemId, grade),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['reviews'] }),
  });
}

/** F-080 */
export function useBadges() {
  return useQuery({ queryKey: qk.badges(), queryFn: Api.badges });
}

/** F-083 */
export function useCompetitions(cohortId?: number) {
  return useQuery({ queryKey: qk.competitions(cohortId), queryFn: () => Api.competitions(cohortId) });
}

/** F-082 (parents only) */
export function useFamilyChallenge(enabled = true) {
  return useQuery({ queryKey: qk.familyChallenge(), queryFn: Api.familyChallenge, enabled });
}

export function useSetFamilyChallenge() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (goalDays: number) => Api.setFamilyChallenge(goalDays),
    onSuccess: (data) => qc.setQueryData(qk.familyChallenge(), data),
  });
}

/** F-086 */
export function useGame(lessonId: number) {
  return useQuery({ queryKey: qk.game(lessonId), queryFn: () => Api.game(lessonId), retry: false });
}

export function usePlayGame(lessonId: number) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (answers: Record<number, string>) => Api.playGame(lessonId, answers),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['badges'] });
      qc.invalidateQueries({ queryKey: ['progress'] });
    },
  });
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
      mergeSummary(qc, res.gamification);
      qc.invalidateQueries({ queryKey: ['enrollments'] });
      qc.invalidateQueries({ queryKey: ['path'] });
      qc.invalidateQueries({ queryKey: ['leaderboard'] });
    },
  });
}

/** Published, reviewed phrases of a lesson for one accent (the server falls back to the learner's accent when none is given). */
export function usePhrases(lessonId: number | undefined, dialectCode?: string) {
  const { user } = useAuth();
  return useQuery({
    queryKey: qk.phrases(lessonId ?? 0, dialectCode ?? ''),
    queryFn: () => Api.lessonPhrases(lessonId!, dialectCode),
    enabled: !!user && !!lessonId,
    staleTime: 60_000,
  });
}

/** One phrase in another accent. Disabled until a code is given. */
export function usePhraseVariant(phraseId: number | undefined, dialectCode: string | undefined) {
  return useQuery({
    queryKey: qk.phraseVariant(phraseId ?? 0, dialectCode ?? ''),
    queryFn: () => Api.phraseVariant(phraseId!, dialectCode!),
    enabled: !!phraseId && !!dialectCode,
    staleTime: 60_000,
  });
}

// Parent area
export const useChildren = () => {
  const { user } = useAuth();
  return useQuery({ queryKey: ['children'], queryFn: Api.children, enabled: !!user });
};
export const useChild = (id: number) => useQuery({ queryKey: ['child', id], queryFn: () => Api.child(id), enabled: id > 0 });
export const useConsent = (id: number) => useQuery({ queryKey: ['consent', id], queryFn: () => Api.consent(id), enabled: id > 0 });
/** A parent adds a course for their child (needs kids mode and the hand-over on the server). */
export const useChildCourses = (id: number, enabled = true) =>
  useQuery({ queryKey: ['child-courses', id], queryFn: () => Api.childCourses(id), enabled: enabled && id > 0 });
export const useChildProgress = (id: number) => useQuery({ queryKey: ['child-progress', id], queryFn: () => Api.childProgress(id), enabled: id > 0 });

export function useAddChild() {
  const qc = useQueryClient();
  return useMutation({ mutationFn: Api.addChild, onSuccess: () => qc.invalidateQueries({ queryKey: ['children'] }) });
}

export function useDeleteChild() {
  const qc = useQueryClient();
  return useMutation({ mutationFn: Api.deleteChild, onSuccess: () => qc.invalidateQueries({ queryKey: ['children'] }) });
}

export function useGiveConsent(id: number) {
  const qc = useQueryClient();
  return useMutation({ mutationFn: (version: string) => Api.giveConsent(id, version), onSuccess: () => qc.invalidateQueries({ queryKey: ['consent', id] }) });
}

export function useWithdrawConsent(id: number) {
  const qc = useQueryClient();
  return useMutation({ mutationFn: () => Api.withdrawConsent(id), onSuccess: () => qc.invalidateQueries({ queryKey: ['consent', id] }) });
}

export const useResendEmail = () => useMutation({ mutationFn: Api.resendEmail });

/** Probe of GET quran/surahs: the reader entry point shows only when this succeeds (a 404 means the server flag is off). */
export function useQuranSurahs() {
  return useQuery({
    queryKey: ['quran-surahs'],
    queryFn: Api.quranSurahs,
    staleTime: 10 * 60_000,
    retry: (count, error) => !(error instanceof ApiError) && count < 1,
  });
}
export const useReaderPosition = (id: number) => useQuery({ queryKey: ['reader-position', id], queryFn: () => Api.readerPosition(id), enabled: id > 0, retry: false });
export const useQuranAyat = (surah: number, from: number, to: number) =>
  useQuery({ queryKey: ['quran-ayat', surah, from, to], queryFn: () => Api.quranAyat(surah, from, to), enabled: surah > 0, staleTime: 10 * 60_000 });

/** F-115 the learner's own analytics. */
export const useMyAnalytics = (days?: number) => useQuery({ queryKey: ['analytics', 'me', days ?? 30, lang()], queryFn: () => Api.myAnalytics(days) });
/** F-071 a parent's view of one child (learning only with consent and a staff-linked learner account). */
export const useChildAnalytics = (childId: number) =>
  useQuery({ queryKey: ['analytics', 'child', childId, lang()], queryFn: () => Api.childAnalytics(childId), enabled: childId > 0 });
/** F-112 / F-115 institution analytics and academic structure. */
export const useInstitutionAnalytics = (institutionId: number) =>
  useQuery({ queryKey: ['analytics', 'institution', institutionId, lang()], queryFn: () => Api.institutionAnalytics(institutionId), enabled: institutionId > 0 });
/** F-111 */
export const usePendingRatings = () => useQuery({ queryKey: ['ratings', 'pending'], queryFn: Api.pendingRatings });
export function useRate() {
  const qc = useQueryClient();
  return useMutation({ mutationFn: Api.rate, onSuccess: () => qc.invalidateQueries({ queryKey: ['ratings', 'pending'] }) });
}
/** F-114 */
export const useMissions = () => useQuery({ queryKey: ['missions', lang()], queryFn: Api.missions });
