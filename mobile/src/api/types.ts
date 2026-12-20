/** Types mirror backend/app/Http/Resources/*.php and Api/V1 controllers (verified with curl). */

export type TrackCode = 'pro' | 'quran';
export type LearnerType = 'professional' | 'child' | 'general';
export type Level = 'beginner' | 'intermediate' | 'advanced';
export type PaymentMethod = 'mada' | 'visa' | 'mastercard' | 'applepay';
export type PaymentStatus = 'initiated' | 'pending' | 'captured' | 'failed' | 'cancelled' | 'refunded';
export type OrderStatus = 'pending' | 'paid' | 'failed' | 'cancelled' | 'refunded' | 'partially_refunded';

export type Envelope<T> = { data: T };

export type Dialect = { id: number; code: string; name: string; name_en: string; name_ar: string; region: string | null; is_standard?: boolean };

export type GamificationSummary = {
  points: number;
  level: number;
  level_progress_percent: number;
  points_to_next_level: number;
  current_streak: number;
  longest_streak: number;
};

export type WeekDayState = 'done' | 'grace' | 'today' | 'future' | 'missed';
export type WeekDay = { date: string; state: WeekDayState };
export type DailyGoal = { target: number; done: number; remaining: number; date: string };
/** GET /me/progress: the gamification summary plus the streak week and the daily goal. */
export type ProgressSummary = GamificationSummary & { week: WeekDay[]; daily_goal: DailyGoal };

export type PathState = 'complete' | 'now' | 'locked';
export type PathStepState = 'complete' | 'now' | 'locked' | 'open';
export type PathStep = { id: number; title: string; state: PathStepState; duration_minutes: number | null; has_phrases: boolean };
export type PathUnit = { id: number; title: string; state: PathState; completed_steps: number; total_steps: number; steps: PathStep[] };
export type EnrollmentPath = { enrollment_id: number; sequential_unlock: boolean; current_lesson_id: number | null; units: PathUnit[] };

export type TeacherPreference = 'any' | 'women' | 'men';
export type SettingsInput = Partial<{ quiet_mode: boolean; grace_days_enabled: boolean; teacher_gender_preference: TeacherPreference; daily_goal: number; show_transliteration: boolean; show_tashkeel: boolean }>;
export type PhraseCompletion = { recorded: boolean; points_awarded: number; daily_goal: DailyGoal; gamification: GamificationSummary };

export type QuizQuestion = { id: number; prompt: string; options: { index: number; text: string }[] };

export type Quiz = {
  id: number;
  title: string;
  pass_percent: number;
  points_reward: number;
  best_score_percent: number | null;
  passed: boolean;
  questions: QuizQuestion[];
  /** F-073: an exam is timed by the server and never reveals the correct answers. */
  kind?: 'practice' | 'exam';
  time_limit_minutes?: number | null;
  attempts_left?: number | null;
  exam_session?: ExamSession | null;
};

export type ExamSession = { started_at: string; expires_at: string | null; seconds_left: number | null; attempts_left?: number | null };

/** Result of an exam: score only, never the correct answers (F-073). */
export type ExamResult = {
  score_percent: number;
  passed: boolean;
  pass_percent: number;
  points_awarded: number;
  late: boolean;
  attempts_left: number | null;
  gamification: GamificationSummary;
};

/** F-070: an assignment set by the cohort's tutor, with the learner's own submission and grade. */
export type Assignment = {
  id: number;
  title: string;
  instructions: string;
  due_at: string | null;
  max_score: number;
  submission: { body: string; submitted_at: string; score: number | null; feedback: string | null; graded_at: string | null } | null;
};

/** F-033 one letter of the Arabic alphabet. */
export type AlphabetLetter = {
  position: number;
  letter: string;
  name_ar: string;
  name_en: string;
  transliteration: string;
  hint: string;
  joins_next: boolean;
  forms: { isolated: string; initial: string; medial: string; final: string };
};

/** F-034 placement test. Questions never carry the answer. */
export type PlacementQuestion = { id: number; level: string; prompt: string; options: string[] };
export type PlacementResult = {
  correct: number;
  total: number;
  level: string;
  level_label: string;
  taken_at: string;
  courses: Course[];
};
export type Placement = { available: boolean; questions: PlacementQuestion[]; latest: PlacementResult | null };

/** F-040 spaced repetition: today's session. */
export type ReviewCard = { id: number; phrase_id: number; text_ar: string; transliteration: string | null; meaning: string; lesson: string; due_on: string };
export type ReviewSession = { due_count: number; total: number; items: ReviewCard[] };
export type InstitutionReport = {
  id: number;
  name: string;
  country: string;
  curriculum_board: string | null;
  totals: { cohorts: number; learners: number; completed: number };
  cohorts: {
    id: number;
    name: string;
    course: string;
    tutor: string | null;
    starts_on: string | null;
    learners: number;
    completed: number;
    average_progress: number;
    codes: { code: string; label: string }[];
  }[];
};
export type FocusArea = {
  lesson_id: number;
  lesson: string;
  course: string;
  enrollment_id: number;
  score: number;
  quiz: { wrong: number; total: number; questions: string[] } | null;
  phrases: { text_ar: string; meaning: string; lapses: number }[];
  game: { correct: number; total: number } | null;
};
export type ReviewGrade = 'again' | 'hard' | 'good' | 'easy';

/** F-080 badge. Titles come from the app's own strings, by code. */
export type Badge = { code: string; title: string; description: string; earned: boolean; awarded_at: string | null };

/** F-083 class competition: points per learner per class, no learner named. */
export type CompetitionStanding = { cohort_id: number; name: string; learners: number; points: number; score: number; rank: number };
export type Competition = {
  id: number;
  title: string;
  starts_at: string;
  ends_at: string;
  finished: boolean;
  my_cohort_id: number;
  standings: CompetitionStanding[];
};

/** F-082 family challenge for the current week (parents only). */
export type FamilyChallenge = {
  goal_days: number;
  done_days: number;
  reached: boolean;
  starts_on: string;
  ends_on: string;
  days: { date: string; done: boolean }[];
};

/** F-086 word-match round and result. Practice only: no points. */
export type GameRound = {
  lesson_id: number;
  phrases: { id: number; text_ar: string; transliteration: string | null }[];
  meanings: string[];
  best: { correct: number; total: number } | null;
};
export type GameResult = { correct: number; total: number; results: { id: number; correct: boolean; meaning: string }[]; new_badges: string[] };

/** F-073 transcript, one row per course. Never behind a payment. */
export type TranscriptCourse = {
  enrollment_id: number;
  course: string;
  track: string;
  cohort: string;
  status: string;
  status_label: string;
  progress_percent: number;
  enrolled_at: string | null;
  completed_at: string | null;
  quizzes: { quiz_id: number; title: string; kind: 'practice' | 'exam'; best_score_percent: number | null; passed: boolean; attempts: number }[];
  assignments: { assignment_id: number; title: string; score: number | null; max_score: number; feedback: string | null; graded_at: string | null }[];
  certificate: { number: string; issued_at: string; url: string } | null;
};

export type QuizResult = {
  score_percent: number;
  passed: boolean;
  pass_percent: number;
  points_awarded: number;
  results: { question_id: number; chosen_index: number | null; correct_index: number; is_correct: boolean; explanation: string | null }[];
  gamification: GamificationSummary;
};

export type LeaderboardPeriod = 'all' | 'week';
export type LeaderboardEntry = { rank: number; name: string; points: number; level: number; is_me: boolean };

export type User = {
  id: number;
  /** Child account: AI, chat, live classes and the leaderboard are refused by the server (F-093, F-101, G-1, F-081). */
  is_minor?: boolean;
  name: string;
  email: string;
  role: 'student' | 'tutor' | 'admin' | string;
  phone: string | null;
  locale: 'en' | 'ar' | string;
  country: string | null;
  timezone: string | null;
  initials: string;
  profile?: {
    learner_type: LearnerType | null;
    preferred_track_id: number | null;
    arabic_level: string | null;
    dialect_id: number | null;
    show_on_leaderboard: boolean;
    quiet_mode?: boolean;
    grace_days_enabled?: boolean;
    /** F-044 / F-045 reading aids; both on by default. */
    show_transliteration?: boolean;
    show_tashkeel?: boolean;
    teacher_gender_preference?: TeacherPreference;
    daily_goal?: number;
    company_name: string | null;
    institute_name: string | null;
  } | null;
};

export type AuthResponse = { token: string; user: User };

export type Track = {
  id: number;
  code: TrackCode;
  slug: string;
  name: string;
  name_en: string;
  name_ar: string;
  tagline: string | null;
  description: string | null;
  color: string | null;
  courses_count?: number;
};

export type CohortTutor = { id: number; name: string; initials: string; headline?: string | null; verified?: boolean };

export type Cohort = {
  id: number;
  name: string;
  starts_on: string | null;
  ends_on: string | null;
  weekly_day: number | null;
  weekly_day_name: string | null;
  weekly_time: string | null;
  timezone: string | null;
  schedule_label: string;
  session_minutes: number | null;
  capacity: number | null;
  seats_left: number;
  status: string;
  is_enrollable: boolean;
  tutor?: CohortTutor | null;
  course?: Course;
};

export type CourseLessonSummary = { id: number; title: string; duration_minutes: number | null; is_preview: boolean };
export type CourseModule = { id: number; title: string; lessons: CourseLessonSummary[] };

export type Course = {
  id: number;
  slug: string;
  title: string;
  title_en: string;
  title_ar: string;
  summary: string | null;
  level: Level;
  level_label: string;
  /** F-035: CEFR level (A1..C2) when the course is mapped. */
  cefr_level?: string | null;
  cefr_label?: string | null;
  /** F-104: the app(s) that list this course; the server already filters by the app (X-Lisan-App). */
  app_scope?: 'quran' | 'pro' | 'both' | null;
  /** DEMO course skeleton (F-030, F-031, F-032); the server never lists one in production. */
  is_demo?: boolean;
  audience: string | null;
  duration_weeks: number | null;
  price: string;
  vat_amount: string;
  price_with_vat: string;
  currency: string;
  cover_image: string | null;
  track?: Track;
  dialect?: Dialect | null;
  lessons_count?: number;
  next_cohort?: Cohort | null;
  description?: string | null;
  outcomes?: string[];
  modules?: CourseModule[];
  cohorts?: Cohort[];
};

export type Order = {
  number: string;
  status: OrderStatus;
  status_label: string;
  subtotal: string;
  vat_rate: string;
  vat_amount: string;
  total: string;
  refunded_amount: string;
  currency: string;
  paid_at: string | null;
  created_at: string | null;
  course?: Course;
  cohort?: Cohort;
  invoice_number?: string | null;
  /** A parent's order for their child: who gets the seat. */
  child?: { id: number; nickname: string } | null;
};

/** A parent adds a course for their child: the child's courses and this app's courses with groups the child can join. */
export type ChildCourses = {
  can_add: boolean;
  enrolled: { enrollment_id: number; course: string; slug: string; group: string; progress: number }[];
  available: {
    id: number;
    title: string;
    slug: string;
    level: string | null;
    price: string;
    price_with_vat: string;
    currency: string;
    groups: { id: number; name: string; starts_on: string; schedule: string; seats_left: number }[];
  }[];
};

export type Payment = {
  id: number;
  order_number: string | null;
  gateway: string;
  method: PaymentMethod | null;
  amount: string;
  currency: string;
  status: PaymentStatus;
  checkout_url: string | null;
  card_brand: string | null;
  card_last4: string | null;
  failure_reason: string | null;
  paid_at: string | null;
};

export type LiveSession = {
  id: number;
  title: string;
  agenda: string | null;
  starts_at: string;
  ends_at: string;
  duration_minutes: number;
  provider: string;
  status: 'scheduled' | 'live' | 'ended' | 'cancelled' | string;
  is_live: boolean;
  is_joinable: boolean;
  recording_url: string | null;
  tutor?: { id: number; name: string; initials: string } | null;
  cohort?: { id: number; name: string; course_title: string | null; track_code: TrackCode | null };
};

export type EnrollmentSummary = {
  id: number;
  status: string;
  progress_percent: number;
  enrolled_at: string | null;
  course: Course;
  cohort: Cohort;
  /** Note: the list endpoint doesn't load tutor/cohort on this session. */
  next_session: LiveSession | null;
};

export type EnrollmentLesson = {
  id: number;
  title: string;
  content: string | null;
  transcript: string | null;
  video_url: string | null;
  /** YouTube or Vimeo player link, played inside the app; null for a self-hosted video file. */
  video_embed_url?: string | null;
  duration_minutes: number | null;
  completed: boolean;
  has_quiz: boolean;
  has_exam?: boolean;
  /** The learner has submitted this lesson's quiz (passing not required). */
  quiz_submitted?: boolean;
  /** LessonGate: the end-of-lesson quiz must be submitted before this lesson can be completed. Exams are not gated. */
  quiz_required?: boolean;
  /** Locked until an earlier lesson's quiz is submitted; content and video are withheld by the server. */
  locked?: boolean;
  blocked_by_lesson_id?: number | null;
  /** F-113: learning objectives, and prerequisite lessons (any course) not completed yet. */
  objectives?: string[];
  prerequisite_lesson_ids?: number[];
  /** F-086: the lesson has a word-match game (enough reviewed phrases; never on the Quran track). */
  has_game?: boolean;
  /** Set by the server when the lesson has published, reviewed practice phrases. */
  has_phrases?: boolean;
};

/** F-105 lesson player: chapters, WebVTT captions, transcript, playlist and resume. Empty when the lesson is locked. */
export type LessonPlayerData = {
  lesson_id: number;
  locked: boolean;
  chapters: { start_seconds: number; title: string }[];
  captions: { lang: string; label: string; url: string }[];
  transcript: { en: string | null; ar: string | null };
  resume_seconds: number;
  playlist: { id: number; title: string; module: string; duration_minutes: number; completed: boolean; locked: boolean; current: boolean }[];
  previous_lesson_id: number | null;
  next_lesson_id: number | null;
};

export type EnrollmentDetail = {
  id: number;
  progress_percent: number;
  course: Course;
  cohort: Cohort;
  conversation_id: number | null;
  /** F-074: set once every lesson is done and every exam is passed. */
  certificate?: { number: string; issued_at: string; url: string } | null;
  modules: { id: number; title: string; lessons: EnrollmentLesson[] }[];
  materials: { id: number; title: string; type: string; url: string }[];
  sessions: LiveSession[];
};

export type Conversation = {
  id: number;
  type: 'cohort' | 'direct' | string;
  title: string;
  cohort_id: number | null;
  last_message_at: string | null;
  unread_count: number;
  latest_message: { body: string; user_name: string | null; created_at: string | null } | null;
  participants?: { id: number; name: string; role: string }[];
};

export type Message = {
  id: number;
  conversation_id: number;
  body: string;
  created_at: string | null;
  is_mine: boolean;
  user: { id: number; name: string; role: string };
};

export type Invoice = {
  number: string;
  type: 'invoice' | 'credit_note' | string;
  issued_at: string;
  subtotal: string;
  vat_amount: string;
  total: string;
  currency: string;
  order_number: string | null;
  pdf_url: string;
};

export type ValidationErrors = Record<string, string[]>;

/** Speaking-lesson phrases (proposal G1). Only published, reviewed content is ever returned. */
export type PhraseWord = { position: number; text_ar: string | null; gloss: string };
export type PhraseReviewer = { name: string; credential: string | null; reviewed_at: string | null };
export type Phrase = {
  id: number;
  meaning: string;
  text_ar: string;
  transliteration: string | null;
  audio_url: string | null;
  tip: string | null;
  accent_used: string;
  reviewer: PhraseReviewer;
  words: PhraseWord[];
};
export type LessonPhrases = { lesson_id: number; dialect: string; available_dialects: string[]; phrases: Phrase[] };

// Parent area, child profiles, consent and the (flag-hidden) Quran reader.
export type AgeBand = '3-5' | '6-8' | '9-12' | '13-15' | '16-17';
export const AGE_BANDS: AgeBand[] = ['3-5', '6-8', '9-12', '13-15', '16-17'];
export type Child = { id: number; nickname: string; age_band: AgeBand; locale: string | null; show_on_leaderboard: boolean };
export type ChildInput = { nickname: string; age_band: AgeBand };
export type ConsentStatus = {
  current_version: string;
  has_consent: boolean;
  method: string | null;
  consented_at: string | null;
  withdrawn_at: string | null;
  needs_new_version: boolean;
};
export type ChildProgress = {
  ayat_read: number;
  last_read_at: string | null;
  recent: { type: string; surah: number; ayah_from: number; ayah_to: number; occurred_at: string }[];
};
/** GET features: effective server flags for this app (backend App\Services\Features). */
/** Published religious content (board tooling): approved text with its source, reviewers and change log. */
export type ReligiousContent = {
  id: number;
  area: string;
  title: string;
  text: string;
  schools: string[] | null;
  hadith: { reference: string | null; grade: string; grading_authority: string | null } | null;
  source: { name: string; edition: string | null; attribution: string; reference: string | null } | null;
  reviewed_by: { name: string | null; qualifications: string | null; school: string | null; date: string | null }[];
  version: number;
  published_at: string | null;
  changes: { version: number; date: string | null; note: string | null }[];
  is_demo: boolean;
};
export type ScholarQuestion = { id: number; question: string; status: string; answer: string | null; declined_reason: string | null; asked_at: string | null; answered_at: string | null };
export type ServerFlags = { app: string; flags: Record<string, boolean> };

/** Offline packs (F-096). */
export type OfflinePackSummary = { enrollment_id: number; course: string; lessons: number; version: string; size_bytes: number };

export type OfflineLesson = {
  id: number;
  module: string;
  title: string;
  content: string | null;
  locked: boolean;
  quiz_required: boolean;
  completed: boolean;
  duration_minutes: number | null;
  phrases: { id: number; text_ar: string; transliteration: string | null; meaning: string }[];
};

export type OfflinePack = { enrollment_id: number; course: string; version: string; size_bytes: number; built_at: string; lessons: OfflineLesson[] };

export type OfflineEventResult = { id: string; result: 'applied' | 'blocked' | 'rejected'; message: string | null };

/** Kids mode (F-117): a child's own home. */
export type KidsHomeData = {
  name: string;
  stars: number;
  adventure: {
    enrollment_id: number;
    lesson_id: number;
    title: string;
    course: string;
    stars: number;
    total: number;
    has_phrases: boolean;
    has_game: boolean;
  } | null;
  reader: boolean;
  /** Guided Qaida (needs the qaida server flag). */
  qaida: boolean;
  /** Opened by a parent (kids hand-over): the Parent button goes back with the parent's password. */
  parent_gate: boolean;
  /** The child profile behind a handed-over account, and whether the parent can add a course for it now. */
  child_id: number | null;
  add_course: boolean;
};

/** Guided Qaida in kids mode (F-013): the child's current step of the existing Qaida and their place in it. */
export type KidsQaida = {
  step: number;
  step_count: number;
  step_key: string | null;
  step_title: string | null;
  item: number;
  /** Arabic only. audio_url is null until an approved recitation source exists. */
  items: { key: string; text: string; audio_url: string | null }[];
  items_seen: number;
  finished: boolean;
  round_size: number;
  /** Recognition questions after each round. */
  check_size: number;
  audio_pending: boolean;
  /** Who recorded the approved Qaida audio, when there is one. */
  audio_credit: string | null;
  /** Stars the lesson player has synced (capped by the answers stored). */
  stars?: number;
  /** The new lesson player is switched on for this deployment (remote flag). */
  player_v2?: boolean;
  /** Child-only routing is on: a child sees only the lesson player (remote flag). */
  child_only?: boolean;
  /** Scholar-approved recordings for the lesson player, by its file name (for now letter names only). */
  player_audio?: Record<string, { url: string; version: string }>;
};

/** POST kids/qaida/sync: the lesson player's catch-up after offline use. */
export type KidsQaidaSyncResult = { step: number; item: number; items_seen: number; stars: number; position_accepted: boolean; answers_saved: number };

/** Kid reader (F-010): one ayah, verbatim from the Tanzil import. */
export type KidsAyah = {
  surah: number;
  ayah: number;
  ayah_count: number;
  text: string;
  surah_name: string | null;
  surah_name_ar: string | null;
  credit: string;
  ayat_read: number;
  has_previous: boolean;
  has_next: boolean;
  /** F-008: recitation only from a board-approved, licensed reciter edition; null shows the reason instead. */
  audio_url: string | null;
  audio_credit: string | null;
};

/** F-110 expert booking. */
export type Expert = {
  id: number;
  name: string;
  headline: string | null;
  bio: string | null;
  languages: string[];
  next_slot_at: string;
  open_slots: number;
};

export type ExpertSlot = { id: number; starts_at: string; duration_minutes: number };

export type ExpertBookingStatus = 'requested' | 'confirmed' | 'declined' | 'cancelled';

export type ExpertBooking = {
  id: number;
  status: ExpertBookingStatus;
  topic: string;
  decline_reason: string | null;
  expert: { id: number; name: string };
  starts_at: string;
  ends_at: string;
  duration_minutes: number;
  is_joinable: boolean;
  can_cancel: boolean;
};

/** Verse of the day: one ayah from the board-approved list, text verbatim from the Tanzil import. */
export type VerseOfTheDay = {
  text: string;
  surah: number;
  ayah: number;
  surah_name: string | null;
  surah_name_ar: string | null;
  credit: string;
  content_item_id: number;
  /** English and Urdu from the imported, board-approved translations; a language not imported yet is absent. */
  translations?: Partial<Record<'en' | 'ur', { text: string; name: string; credit: string }>>;
};
export type AppProfile = { variant: string; name: string; accent: string; data_app: boolean | string | null };
export type RegisterParentInput = { name: string; email: string; password: string; password_confirmation: string };
/** Reader payloads: all text comes from the server; fields beyond the numbers are read defensively. */
export type QuranSurah = { surah: number; ayah_count: number; name_ar?: string; name_transliteration?: string; name_en?: string };
export type QuranAyah = { surah: number; ayah: number; text: string; bismillah: string | null };
export type ReaderPosition = { surah: number; ayah: number; ayah_from?: number | null } | null;
/** AI tutor (F-060, F-037). Every AI message is labelled AI in the UI; refusal texts come from the server, never the model. */
export type AiMode = 'islamic' | 'arabic';
export type AiScenario = { key: string; title: string; description: string };
export type AiOptions = { modes: AiMode[]; scenarios: AiScenario[] };
export type AiCitation = { n: number; content_item_id: number; version: number; title: string; area: string; source: string | null; reference: string | null; schools: string[] | null };
export type AiChatMessage = {
  id: number;
  role: 'user' | 'assistant';
  is_ai: boolean;
  status: 'pending' | 'sent' | 'blocked' | 'answered' | 'refused' | 'withheld' | 'info';
  /** The reply is still being written by the server's queued job: poll the conversation until it is not. */
  pending: boolean;
  reason: string | null;
  text: string | null;
  translation: string | null;
  hint: string | null;
  notice: string | null;
  citations: AiCitation[];
  /** Approved topics the tutor can explain, under a small-talk reply or a "nothing approved" refusal. */
  topics: { content_item_id: number; title: string }[];
  ask_scholar: boolean;
  can_report: boolean;
  personal_data_removed: boolean;
  created_at: string | null;
};
export type AiConversationSummary = { id: number; mode: AiMode; scenario: string | null; title: string; last_message_at: string | null };
export type AiConversationDetail = AiConversationSummary & { messages: AiChatMessage[]; waiting: boolean };

/** F-115 one learner's analytics (own progress page, and a linked child for a parent). */
export type LearnerAnalytics = {
  period_days: number;
  lessons_completed: number;
  learning_minutes: number;
  active_days: number;
  quiz: { attempts: number; average_percent: number | null };
  exams: { title: string; best_percent: number; passed: boolean; attempts: number }[];
  attendance: { attended: number; held: number; rate: number | null };
  weekly_lessons: { week_start: string; lessons: number }[];
  strengths: string[];
  weaknesses: string[];
  recommendations: { type: 'continue' | 'review' | 'weak_spot'; label: string; enrollment_id?: number; lesson_id?: number }[];
};
/** F-071: what a parent sees about one child. learning is null without consent or a linked learner account. */
export type ChildInsights = { consent: boolean; linked: boolean; reading_days: number; learning: LearnerAnalytics | null };
/** F-112 / F-115 institution analytics and academic structure. */
export type InstitutionAnalytics = {
  analytics: {
    totals: { classrooms: number; learners: number; active_learners: number; learning_minutes: number; attendance_rate: number | null };
    classrooms: { id: number; name: string; learners: number; active_learners: number; average_progress: number; quiz_average: number | null; attendance_rate: number | null }[];
  };
  structure: {
    years: { id: number; name: string; is_current: boolean; starts_on: string; ends_on: string; classrooms: { id: number; name: string; programme: string | null; course: string; learners: number; average_progress: number }[] }[];
    programmes: { id: number; name: string; sort: number; classrooms: number }[];
  };
};
/** F-111 something the learner can rate. */
export type RatingSubjectType = 'live_session' | 'assignment' | 'expert_booking';
export type PendingRating = { subject_type: RatingSubjectType; subject_id: number; teacher_id: number; teacher: string; title: string; at: string };
/** F-114 a mission: shared total, team totals by team name, the learner's own part. Never member names. */
export type Mission = {
  id: number;
  title: string;
  mode: 'cooperative' | 'teams';
  metric: 'lessons' | 'active_days';
  season: string | null;
  goal: number;
  starts_at: string;
  ends_at: string;
  finished: boolean;
  class: string | null;
  family: boolean;
  progress: { total: number; goal: number; percent: number; reached: boolean; teams: { id: number; name: string; total: number; percent: number }[] };
  my_team: { id: number; name: string; total: number; percent: number } | null;
  my_contribution: number | null;
};
