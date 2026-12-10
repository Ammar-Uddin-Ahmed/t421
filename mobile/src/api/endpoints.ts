import { del, get, patch, post, put } from './client';
import type {
  AgeBand,
  AppProfile,
  ServerFlags,
  ReligiousContent,
  LessonPlayer,
  Scholarship,
  ScholarQuestion,
  AuthResponse,
  Child,
  ChildInput,
  ChildProgress,
  ConsentStatus,
  QuranAyah,
  QuranSurah,
  ReaderPosition,
  RegisterParentInput,
  Conversation,
  Course,
  Dialect,
  EnrollmentDetail,
  EnrollmentPath,
  EnrollmentSummary,
  Envelope,
  GamificationSummary,
  Invoice,
  LeaderboardEntry,
  LeaderboardPeriod,
  LearnerType,
  LiveSession,
  Message,
  Order,
  Payment,
  PaymentMethod,
  PhraseCompletion,
  ProgressSummary,
  SettingsInput,
  LessonPhrases,
  Phrase,
  Quiz,
  QuizResult,
  Track,
  TrackCode,
  User,
} from './types';

const unwrap = <T>(p: Promise<Envelope<T>>) => p.then((r) => r.data);

export const Api = {
  // Auth
  login: (email: string, password: string) =>
    post<AuthResponse>('auth/login', { email, password, device_name: 'lisan-mobile' }),
  register: (input: {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    /** D-5: neutral age question; the server stores only an age band. */
    age: number;
    locale?: 'en' | 'ar' | 'ur';
    learner_type?: LearnerType;
    preferred_track_id?: number | null;
  }) => post<AuthResponse>('auth/register', { ...input, device_name: 'lisan-mobile' }),
  logout: () => post<{ message: string }>('auth/logout'),
  me: () => unwrap(get<Envelope<User>>('me')),
  updateMe: (input: Partial<{
    name: string;
    phone: string | null;
    locale: 'en' | 'ar' | 'ur';
    learner_type: LearnerType;
    preferred_track_id: number | null;
    dialect_id: number | null;
    show_on_leaderboard: boolean;
  }>) => unwrap(patch<Envelope<User>>('me', input)),

  updateSettings: (input: SettingsInput) => unwrap(patch<Envelope<User>>('me/settings', input)),

  // Catalog (public)
  tracks: () => unwrap(get<Envelope<Track[]>>('tracks')),
  courses: (params: { track?: TrackCode; level?: string; audience?: string; q?: string }) =>
    unwrap(get<Envelope<Course[]>>('courses', params)),
  dialects: () => unwrap(get<Envelope<Dialect[]>>('dialects')),
  course: (slug: string) => unwrap(get<Envelope<Course>>(`courses/${encodeURIComponent(slug)}`)),

  // Orders & payments
  orders: () => unwrap(get<Envelope<Order[]>>('orders')),
  order: (number: string) => unwrap(get<Envelope<Order>>(`orders/${encodeURIComponent(number)}`)),
  createOrder: (cohortId: number) => unwrap(post<Envelope<Order>>('orders', { cohort_id: cohortId })),
  checkout: (orderNumber: string, method: PaymentMethod, returnUrl: string) =>
    unwrap(post<Envelope<Payment>>(`orders/${encodeURIComponent(orderNumber)}/checkout`, { method, return_url: returnUrl })),
  payment: (id: number) => unwrap(get<Envelope<Payment>>(`payments/${id}`)),

  // Learning
  enrollments: () => unwrap(get<Envelope<EnrollmentSummary[]>>('enrollments')),
  enrollment: (id: number) => unwrap(get<Envelope<EnrollmentDetail>>(`enrollments/${id}`)),
  enrollmentPath: (id: number) => unwrap(get<Envelope<EnrollmentPath>>(`enrollments/${id}/path`)),
  completeLesson: (enrollmentId: number, lessonId: number) =>
    post<{ progress_percent: number; points_awarded: number; gamification: GamificationSummary }>(
      `enrollments/${enrollmentId}/lessons/${lessonId}/complete`,
    ),
  rateTutor: (tutorId: number, stars: number) => post<{ data: { stars: number } }>(`tutors/${tutorId}/rating`, { stars }),
  lessonPlayer: (enrollmentId: number, lessonId: number) =>
    unwrap(get<Envelope<LessonPlayer>>(`enrollments/${enrollmentId}/lessons/${lessonId}/player`)),
  saveLessonPosition: (enrollmentId: number, lessonId: number, seconds: number, duration?: number) =>
    put<{ resume_at: number }>(`enrollments/${enrollmentId}/lessons/${lessonId}/position`, { seconds, duration }),

  // Speaking phrases (published and reviewed only)
  lessonPhrases: (lessonId: number, dialect?: string) =>
    unwrap(get<Envelope<LessonPhrases>>(`lessons/${lessonId}/phrases`, dialect ? { dialect } : undefined)),
  completePhrase: (phraseId: number) => post<PhraseCompletion>(`phrases/${phraseId}/complete`, { mode: 'listen' }),
  phraseVariant: (phraseId: number, dialect: string) =>
    unwrap(get<Envelope<Phrase>>(`phrases/${phraseId}/variants/${encodeURIComponent(dialect)}`)),

  // Quizzes, points and leaderboard
  quiz: (lessonId: number) => unwrap(get<Envelope<Quiz>>(`lessons/${lessonId}/quiz`)),
  submitQuiz: (lessonId: number, answers: Record<number, number>) =>
    post<QuizResult>(`lessons/${lessonId}/quiz/attempts`, { answers }),
  progress: () => unwrap(get<Envelope<ProgressSummary>>('me/progress')),
  leaderboard: (period: LeaderboardPeriod) =>
    get<Envelope<{ period: LeaderboardPeriod; entries: LeaderboardEntry[]; available?: boolean; opted_in?: boolean }>>('leaderboard', { period }).then((r) => r.data),

  // Live
  liveSessions: (scope: 'upcoming' | 'past') => unwrap(get<Envelope<LiveSession[]>>('live-sessions', { scope })),
  joinSession: (id: number) => post<{ join_url: string }>(`live-sessions/${id}/join`),

  // Chat
  conversations: () => unwrap(get<Envelope<Conversation[]>>('conversations')),
  directConversation: (cohortId: number) => unwrap(post<Envelope<Conversation>>('conversations/direct', { cohort_id: cohortId })),
  messages: (conversationId: number, params: { after_id?: number; before_id?: number } = {}) =>
    unwrap(get<Envelope<Message[]>>(`conversations/${conversationId}/messages`, params)),
  reportMessage: (messageId: number, reason: string, note?: string) => post<{ message: string }>(`messages/${messageId}/report`, { reason, note }),
  blockUser: (userId: number) => post<{ message: string }>(`users/${userId}/block`, {}),
  unblockUser: (userId: number) => del<{ message: string }>(`users/${userId}/block`),
  sendMessage: (conversationId: number, body: string) =>
    unwrap(post<Envelope<Message>>(`conversations/${conversationId}/messages`, { body })),
  markRead: (conversationId: number) => post<{ ok: boolean }>(`conversations/${conversationId}/read`),

  // Parent area
  registerParent: (input: RegisterParentInput) => post<AuthResponse>('auth/register-parent', { ...input, device_name: 'lisan-mobile' }),
  resendEmail: () => post<{ message?: string }>('auth/email/resend'),
  appProfile: () => unwrap(get<Envelope<AppProfile>>('app-profile')),
  serverFlags: () => unwrap(get<Envelope<ServerFlags>>('features')),
  content: (id: number) => unwrap(get<Envelope<ReligiousContent>>(`content/${id}`)),
  reportContent: (id: number, category: string, note: string) => post<{ message: string }>(`content/${id}/report`, { category, note }),
  scholarQuestions: () => unwrap(get<Envelope<ScholarQuestion[]>>('scholar-questions')),
  askScholar: (question: string) => post<{ message: string }>('scholar-questions', { question }),
  // F-098 scholarships (adults, behind the scholarships flag)
  scholarships: () => unwrap(get<Envelope<Scholarship[]>>('scholarships')),
  applyScholarship: (courseSlug: string, reason: string | null) => post<Envelope<Scholarship>>(`courses/${courseSlug}/scholarships`, { reason }),
  withdrawScholarship: (id: number) => post<Envelope<Scholarship>>(`scholarships/${id}/withdraw`),
  logoutEverywhere: () => post<{ message: string }>('auth/logout-everywhere', {}),
  forgotPassword: (email: string) => post<{ message: string }>('auth/forgot-password', { email }),
  children: () => unwrap(get<Envelope<Child[]>>('children')),
  child: (id: number) => unwrap(get<Envelope<Child>>(`children/${id}`)),
  addChild: (input: ChildInput) => unwrap(post<Envelope<Child>>('children', input)),
  updateChild: (id: number, input: Partial<{ nickname: string; age_band: AgeBand }>) => unwrap(put<Envelope<Child>>(`children/${id}`, input)),
  deleteChild: (id: number) => del<unknown>(`children/${id}`),
  consent: (id: number) => unwrap(get<Envelope<ConsentStatus>>(`children/${id}/consent`)),
  giveConsent: (id: number, policyVersion: string) =>
    post<unknown>(`children/${id}/consent`, { policy_version: policyVersion, guardian_declaration: true, special_category_notice: true }),
  withdrawConsent: (id: number) => del<unknown>(`children/${id}/consent`),
  childProgress: (id: number) => unwrap(get<Envelope<ChildProgress>>(`children/${id}/progress`)),

  // Quran reader (hidden: 404 while the server flag is off)
  quranSurahs: () => unwrap(get<Envelope<QuranSurah[]>>('quran/surahs')),
  quranAyat: (surah: number, from: number, to: number) => unwrap(get<Envelope<QuranAyah[]>>('quran/ayat', { surah, from, to })),
  readerPosition: (id: number) => unwrap(get<Envelope<ReaderPosition>>(`children/${id}/reader/position`)),
  saveReaderPosition: (id: number, input: { surah: number; ayah: number; ayah_from?: number }) => put<unknown>(`children/${id}/reader/position`, input),

  // Invoices
  invoices: () => unwrap(get<Envelope<Invoice[]>>('invoices')),
};
