import { del, get, patch, post, put } from './client';
import type {
  AgeBand,
  Assignment,
  Badge,
  ReviewGrade,
  AlphabetLetter,
  Placement,
  PlacementResult,
  ReviewSession,
  FocusArea,
  InstitutionReport,
  ChildInsights,
  InstitutionAnalytics,
  LearnerAnalytics,
  Mission,
  PendingRating,
  RatingSubjectType,
  Competition,
  FamilyChallenge,
  GameResult,
  GameRound,
  ExamResult,
  ExamSession,
  TranscriptCourse,
  AppProfile,
  ServerFlags,
  VerseOfTheDay,
  Expert,
  KidsHomeData,
  OfflinePackSummary,
  OfflinePack,
  OfflineEventResult,
  KidsAyah,
  KidsQaida,
  KidsQaidaSyncResult,
  ExpertSlot,
  ExpertBooking,
  ReligiousContent,
  ScholarQuestion,
  AiChatMessage,
  AiConversationDetail,
  AiConversationSummary,
  AiMode,
  AiOptions,
  AuthResponse,
  Child,
  ChildCourses,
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
  LessonPlayerData,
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
  courses: (params: { track?: TrackCode; level?: string; audience?: string; q?: string; dialect?: string; cefr?: string }) =>
    unwrap(get<Envelope<Course[]>>('courses', params)),
  dialects: () => unwrap(get<Envelope<Dialect[]>>('dialects')),
  course: (slug: string) => unwrap(get<Envelope<Course>>(`courses/${encodeURIComponent(slug)}`)),

  // Orders & payments
  orders: () => unwrap(get<Envelope<Order[]>>('orders')),
  order: (number: string) => unwrap(get<Envelope<Order>>(`orders/${encodeURIComponent(number)}`)),
  /** With childId, a parent pays for their child: the seat goes to the child. */
  createOrder: (cohortId: number, childId?: number) => unwrap(post<Envelope<Order>>('orders', childId ? { cohort_id: cohortId, child_id: childId } : { cohort_id: cohortId })),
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
  // F-105 lesson player
  lessonPlayer: (enrollmentId: number, lessonId: number) =>
    unwrap(get<Envelope<LessonPlayerData>>(`enrollments/${enrollmentId}/lessons/${lessonId}/player`)),
  saveLessonPosition: (enrollmentId: number, lessonId: number, seconds: number) =>
    put(`enrollments/${enrollmentId}/lessons/${lessonId}/position`, { position_seconds: Math.max(0, Math.floor(seconds)) }),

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
  // LMS (F-070 assignments, F-073 exams and transcript)
  startExam: (lessonId: number) => unwrap(post<Envelope<ExamSession>>(`lessons/${lessonId}/quiz/start`)),
  submitExam: (lessonId: number, answers: Record<number, number>) => post<ExamResult>(`lessons/${lessonId}/quiz/attempts`, { answers }),
  assignments: (enrollmentId: number) => unwrap(get<Envelope<Assignment[]>>(`enrollments/${enrollmentId}/assignments`)),
  submitAssignment: (assignmentId: number, body: string) => unwrap(post<Envelope<Assignment>>(`assignments/${assignmentId}/submission`, { body })),
  transcript: () => unwrap(get<Envelope<TranscriptCourse[]>>('me/transcript')),
  // Engagement (F-080 badges, F-082 family challenge, F-083 class competitions, F-086 word match)
  badges: () => unwrap(get<Envelope<Badge[]>>('me/badges')),
  // Arabic structure (F-033 alphabet, F-034 placement, F-035 CEFR)
  alphabet: () => unwrap(get<Envelope<AlphabetLetter[]>>('alphabet')),
  placement: () => unwrap(get<Envelope<Placement>>('placement')),
  submitPlacement: (answers: Record<number, number>) => unwrap(post<Envelope<PlacementResult>>('placement', { answers })),
  // F-040 spaced repetition
  reviews: () => unwrap(get<Envelope<ReviewSession>>('me/reviews')),
  focusAreas: () => unwrap(get<Envelope<FocusArea[]>>('me/focus')),
  institutions: () => unwrap(get<Envelope<InstitutionReport[]>>('me/institutions')),
  gradeReview: (itemId: number, grade: ReviewGrade) => unwrap(post<Envelope<{ id: number; due_on: string; interval_days: number }>>(`reviews/${itemId}`, { grade })),
  competitions: (cohortId?: number) => unwrap(get<Envelope<Competition[]>>('me/competitions', cohortId ? { cohort: cohortId } : undefined)),
  familyChallenge: () => unwrap(get<Envelope<FamilyChallenge | null>>('family/challenge')),
  setFamilyChallenge: (goalDays: number) => unwrap(put<Envelope<FamilyChallenge>>('family/challenge', { goal_days: goalDays })),
  game: (lessonId: number) => unwrap(get<Envelope<GameRound>>(`lessons/${lessonId}/game`)),
  playGame: (lessonId: number, answers: Record<number, string>) => unwrap(post<Envelope<GameResult>>(`lessons/${lessonId}/game`, { answers })),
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
  offlinePacks: () => unwrap(get<Envelope<OfflinePackSummary[]>>('offline/packs')),
  offlinePack: (enrollmentId: number) => unwrap(get<Envelope<OfflinePack>>(`offline/packs/${enrollmentId}`)),
  offlineSync: (events: unknown[]) => unwrap(post<Envelope<OfflineEventResult[]>>('offline/sync', { events })),
  kidsHome: () => unwrap(get<Envelope<KidsHomeData>>('kids/home')),
  /** Kids hand-over: this device switches to the child (parent token revoked), and back with the parent's password. */
  kidsHandover: (childId: number) => post<AuthResponse>(`children/${childId}/kids-session`),
  kidsExit: (password: string) => post<AuthResponse>('kids/exit', { password }),
  childCourses: (childId: number) => unwrap(get<Envelope<ChildCourses>>(`children/${childId}/courses`)),
  kidsAyah: (surah?: number, ayah?: number) => unwrap(get<Envelope<KidsAyah>>('kids/reader', surah && ayah ? { surah, ayah } : undefined)),
  kidsQaida: () => unwrap(get<Envelope<KidsQaida>>('kids/qaida')),
  kidsQaidaAnswer: (itemKey: string, correct: boolean) => unwrap(post<Envelope<{ saved: boolean }>>('kids/qaida/answer', { item_key: itemKey, correct })),
  kidsQaidaSync: (body: { position: { lesson_id: string | null }; answers: { item_key: string; correct: boolean }[]; stars: number; sync_id: string | null }) =>
    unwrap(post<Envelope<KidsQaidaSyncResult>>('kids/qaida/sync', body)),
  kidsQaidaMove: (step: number, item: number) => unwrap(put<Envelope<{ step: number; item: number; items_seen: number }>>('kids/qaida', { step, item })),
  kidsSavePosition: (surah: number, ayah: number) => unwrap(put<Envelope<{ surah: number; ayah: number; ayat_read: number }>>('kids/reader', { surah, ayah })),
  experts: () => unwrap(get<Envelope<Expert[]>>('experts')),
  expertSlots: (expertId: number) => unwrap(get<Envelope<ExpertSlot[]>>(`experts/${expertId}/slots`)),
  bookExpert: (slotId: number, topic: string) => post<{ data: ExpertBooking; message: string }>(`expert-slots/${slotId}/book`, { topic }),
  myExpertBookings: () => unwrap(get<Envelope<ExpertBooking[]>>('me/expert-bookings')),
  cancelExpertBooking: (id: number) => post<{ data: ExpertBooking; message: string }>(`expert-bookings/${id}/cancel`),
  joinExpertBooking: (id: number) => unwrap(post<Envelope<{ join_url: string }>>(`expert-bookings/${id}/join`)),
  verseOfTheDay: () => unwrap(get<Envelope<VerseOfTheDay | null>>('verse-of-the-day')),
  content: (id: number) => unwrap(get<Envelope<ReligiousContent>>(`content/${id}`)),
  reportContent: (id: number, category: string, note: string) => post<{ message: string }>(`content/${id}/report`, { category, note }),
  scholarQuestions: () => unwrap(get<Envelope<ScholarQuestion[]>>('scholar-questions')),
  askScholar: (question: string) => post<{ message: string }>('scholar-questions', { question }),
  // AI tutor (F-060, F-037): server flag ai_tutor + adults only; the server refuses child accounts.
  aiOptions: () => unwrap(get<Envelope<AiOptions>>('ai/options')),
  aiConversations: () => unwrap(get<Envelope<AiConversationSummary[]>>('ai/conversations')),
  aiConversation: (id: number) => unwrap(get<Envelope<AiConversationDetail>>(`ai/conversations/${id}`)),
  aiStart: (mode: AiMode, scenario?: string) => unwrap(post<Envelope<AiConversationDetail>>('ai/conversations', { mode, scenario })),
  aiSend: (id: number, text: string) => unwrap(post<Envelope<{ message: AiChatMessage; reply: AiChatMessage }>>(`ai/conversations/${id}/messages`, { text })),
  aiDelete: (id: number) => del<unknown>(`ai/conversations/${id}`),
  aiReport: (messageId: number, note?: string) => post<{ message: string }>(`ai/messages/${messageId}/report`, { note }),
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

  // F-115 analytics (F-071 parent, F-112 institution), F-111 ratings, F-114 missions
  myAnalytics: (days?: number) => unwrap(get<Envelope<LearnerAnalytics>>('me/analytics', days ? { days } : undefined)),
  childAnalytics: (childId: number) => unwrap(get<Envelope<ChildInsights>>(`children/${childId}/analytics`)),
  institutionAnalytics: (institutionId: number) => unwrap(get<Envelope<InstitutionAnalytics>>(`institutions/${institutionId}/analytics`)),
  pendingRatings: () => get<{ data: PendingRating[]; meta: { comments_allowed: boolean } }>('me/ratings/pending'),
  rate: (input: { subject_type: RatingSubjectType; subject_id: number; stars: number; comment?: string }) =>
    unwrap(post<Envelope<{ id: number; stars: number; status: string }>>('ratings', input)),
  missions: () => unwrap(get<Envelope<Mission[]>>('me/missions')),
};
