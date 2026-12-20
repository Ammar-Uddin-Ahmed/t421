<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\ChildProfile;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\QuizAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * F-115 one analytics layer for the parent, teacher and institution dashboards (and the learner's own progress page).
 * Built only from data the platform already keeps (lesson progress, quiz attempts, exams, live-class attendance, review
 * queue, points). Nothing is sent to a third party: F-090 forbids analytics and tracking SDKs. Learning time is an
 * estimate: the planned length of each completed lesson.
 *
 * Who sees what is decided by the callers (policies and portal checks), not here.
 */
class LearningAnalytics
{
    public const DEFAULT_DAYS = 30;

    public const WEEKS = 8;

    /** A lesson's latest practice quiz at or above this percentage counts as a strength. */
    public const STRONG_AT = 80;

    public function __construct(private WeakSpotService $weakSpots, private LearningPathService $paths) {}

    /**
     * @return array{period_days: int, lessons_completed: int, learning_minutes: int, active_days: int,
     *     quiz: array{attempts: int, average_percent: ?int}, exams: list<array{title: string, best_percent: int, passed: bool, attempts: int}>,
     *     attendance: array{attended: int, held: int, rate: ?int}, weekly_lessons: list<array{week_start: string, lessons: int}>,
     *     strengths: list<string>, weaknesses: list<string>, recommendations: list<array{type: string, label: string, enrollment_id?: int, lesson_id?: int}>}
     */
    public function forLearner(User $user, int $days = self::DEFAULT_DAYS): array
    {
        $since = now()->subDays($days);
        $enrollments = $user->activeEnrollments()->with('course')->get();
        $enrollmentIds = $enrollments->pluck('id');

        $completed = DB::table('lesson_progress')->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->whereIn('lesson_progress.enrollment_id', $enrollmentIds)->where('lesson_progress.completed_at', '>=', $since)
            ->get(['lesson_progress.completed_at', 'lessons.duration_minutes']);

        $attempts = QuizAttempt::query()->where('user_id', $user->id)->with('quiz.lesson')->latest()->get();
        $practice = $attempts->filter(fn (QuizAttempt $a): bool => $a->quiz && ! $a->quiz->isExam());
        $recentPractice = $practice->filter(fn (QuizAttempt $a): bool => $a->created_at->gte($since));

        return [
            'period_days' => $days,
            'lessons_completed' => $completed->count(),
            'learning_minutes' => (int) $completed->sum('duration_minutes'),
            'active_days' => $this->activeDays($user, $enrollmentIds, $since),
            'quiz' => [
                'attempts' => $recentPractice->count(),
                'average_percent' => $recentPractice->isEmpty() ? null : (int) round($recentPractice->avg('score_percent')),
            ],
            'exams' => $this->exams($attempts),
            'attendance' => $this->attendance(collect([$user->id]), $enrollments->pluck('cohort_id'), $since),
            'weekly_lessons' => $this->weekly($enrollmentIds),
            'strengths' => $practice->unique('quiz_id')->filter(fn (QuizAttempt $a): bool => $a->score_percent >= self::STRONG_AT && $a->quiz->lesson)
                ->take(3)->map(fn (QuizAttempt $a): string => (string) $a->quiz->lesson->tr('title'))->values()->all(),
            'weaknesses' => collect($this->weakSpots->forUser($user))->take(3)->pluck('lesson')->values()->all(),
            'recommendations' => $this->recommendations($user, $enrollments),
        ];
    }

    /**
     * Class analytics for a teacher: totals and averages, and the lessons the class finds hardest. No learner names.
     *
     * @return array{learners: int, active_learners: int, lessons_completed: int, learning_minutes: int, average_progress: int,
     *     quiz_average: ?int, attendance: array{attended: int, held: int, rate: ?int}, weekly_lessons: list<array{week_start: string, lessons: int}>,
     *     hardest_lessons: list<array{lesson: string, average_percent: int, attempts: int}>}
     */
    public function forCohort(Cohort $cohort, int $days = self::DEFAULT_DAYS): array
    {
        $since = now()->subDays($days);
        $enrollments = $cohort->activeEnrollments()->get(['id', 'user_id', 'progress_percent']);
        $userIds = $enrollments->pluck('user_id');
        $enrollmentIds = $enrollments->pluck('id');

        $completed = DB::table('lesson_progress')->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->whereIn('lesson_progress.enrollment_id', $enrollmentIds)->where('lesson_progress.completed_at', '>=', $since)
            ->get(['lesson_progress.enrollment_id', 'lessons.duration_minutes']);

        $lessonIds = DB::table('lessons')->join('course_modules', 'course_modules.id', '=', 'lessons.course_module_id')
            ->where('course_modules.course_id', $cohort->course_id)->pluck('lessons.id');
        $quizRows = DB::table('quiz_attempts')->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->join('lessons', 'lessons.id', '=', 'quizzes.lesson_id')
            ->whereIn('quiz_attempts.user_id', $userIds)->whereIn('quizzes.lesson_id', $lessonIds)->where('quizzes.kind', '!=', 'exam')
            ->groupBy('quizzes.lesson_id', 'lessons.title_en', 'lessons.title_ar')
            ->selectRaw('quizzes.lesson_id, lessons.title_en, lessons.title_ar, AVG(quiz_attempts.score_percent) as avg_score, COUNT(*) as n')->get();
        $totalAttempts = (int) $quizRows->sum('n');
        $ar = app()->getLocale() === 'ar';

        return [
            'learners' => $enrollments->count(),
            'active_learners' => $completed->pluck('enrollment_id')->unique()->count(),
            'lessons_completed' => $completed->count(),
            'learning_minutes' => (int) $completed->sum('duration_minutes'),
            'average_progress' => $enrollments->isEmpty() ? 0 : (int) round($enrollments->avg('progress_percent')),
            'quiz_average' => $totalAttempts === 0 ? null : (int) round($quizRows->sum(fn ($r) => $r->avg_score * $r->n) / $totalAttempts),
            'attendance' => $this->attendance($userIds, collect([$cohort->id]), $since),
            'weekly_lessons' => $this->weekly($enrollmentIds),
            'hardest_lessons' => $quizRows->sortBy('avg_score')->take(3)->map(fn ($r): array => [
                'lesson' => (string) ($ar && filled($r->title_ar) ? $r->title_ar : $r->title_en),
                'average_percent' => (int) round((float) $r->avg_score),
                'attempts' => (int) $r->n,
            ])->values()->all(),
        ];
    }

    /**
     * Institution analytics: one row per classroom plus totals.
     *
     * @return array{totals: array{classrooms: int, learners: int, active_learners: int, learning_minutes: int, attendance_rate: ?int},
     *     classrooms: list<array{id: int, name: string, learners: int, active_learners: int, average_progress: int, quiz_average: ?int, attendance_rate: ?int}>}
     */
    public function forInstitution(Institution $institution, int $days = self::DEFAULT_DAYS): array
    {
        $rows = $institution->cohorts()->orderBy('name')->get()->map(function (Cohort $cohort) use ($days): array {
            $a = $this->forCohort($cohort, $days);

            return ['id' => $cohort->id, 'name' => $cohort->name, 'learners' => $a['learners'], 'active_learners' => $a['active_learners'],
                'average_progress' => $a['average_progress'], 'quiz_average' => $a['quiz_average'], 'attendance_rate' => $a['attendance']['rate'],
                'learning_minutes' => $a['learning_minutes'], 'attended' => $a['attendance']['attended'], 'held' => $a['attendance']['held']];
        });
        $attended = (int) $rows->sum('attended');
        $held = (int) $rows->sum('held');

        return [
            'totals' => [
                'classrooms' => $rows->count(),
                'learners' => (int) $rows->sum('learners'),
                'active_learners' => (int) $rows->sum('active_learners'),
                'learning_minutes' => (int) $rows->sum('learning_minutes'),
                'attendance_rate' => $held === 0 ? null : (int) round($attended * 100 / $held),
            ],
            'classrooms' => $rows->map(fn (array $r): array => collect($r)->except(['learning_minutes', 'attended', 'held'])->all())->values()->all(),
        ];
    }

    /**
     * F-071 what a parent sees about one child: the child's learning (time, quizzes, exams, attendance) when staff have
     * linked the child's learner account, and only while consent is active; reading days from the child profile always.
     *
     * @return array{consent: bool, linked: bool, reading_days: int, learning: ?array<string, mixed>}
     */
    public function forChild(ChildProfile $child, int $days = self::DEFAULT_DAYS): array
    {
        $consent = $child->hasActiveConsent();
        $readingDays = $child->progressEvents()->where('occurred_at', '>=', now()->subDays($days))->pluck('occurred_at')
            ->map(fn ($at): string => CarbonImmutable::parse((string) $at)->toDateString())->unique()->count();

        return [
            'consent' => $consent,
            'linked' => $child->learner_id !== null,
            'reading_days' => $readingDays,
            'learning' => $consent && $child->learner ? $this->forLearner($child->learner, $days) : null,
        ];
    }

    /** @param Collection<int, int> $enrollmentIds */
    private function activeDays(User $user, Collection $enrollmentIds, \DateTimeInterface $since): int
    {
        $stamps = DB::table('lesson_progress')->whereIn('enrollment_id', $enrollmentIds)->where('completed_at', '>=', $since)->pluck('completed_at')
            ->merge(DB::table('point_events')->where('user_id', $user->id)->where('created_at', '>=', $since)->pluck('created_at'))
            ->merge(DB::table('quiz_attempts')->where('user_id', $user->id)->where('created_at', '>=', $since)->pluck('created_at'));

        return $stamps->map(fn ($s): string => CarbonImmutable::parse((string) $s)->setTimezone($user->timezone ?? config('app.timezone'))->toDateString())->unique()->count();
    }

    /**
     * Best result per exam the learner sat.
     *
     * @param  Collection<int, QuizAttempt>  $attempts
     * @return list<array{title: string, best_percent: int, passed: bool, attempts: int}>
     */
    private function exams(Collection $attempts): array
    {
        return $attempts->filter(fn (QuizAttempt $a): bool => $a->quiz && $a->quiz->isExam())->groupBy('quiz_id')
            ->map(fn (Collection $group): array => [
                'title' => (string) $group->first()->quiz->tr('title'),
                'best_percent' => (int) $group->max('score_percent'),
                'passed' => $group->contains('passed', true),
                'attempts' => $group->count(),
            ])->values()->all();
    }

    /**
     * Live classes held in these cohorts in the period, and how many of them the learners attended.
     *
     * @param  Collection<int, int>  $userIds
     * @param  Collection<int, int>  $cohortIds
     * @return array{attended: int, held: int, rate: ?int}
     */
    private function attendance(Collection $userIds, Collection $cohortIds, \DateTimeInterface $since): array
    {
        $sessionIds = DB::table('live_sessions')->whereIn('cohort_id', $cohortIds)->whereBetween('starts_at', [$since, now()])
            ->where('status', '!=', 'cancelled')->pluck('id');
        $held = $sessionIds->count() * max(1, $userIds->count());
        $attended = DB::table('session_attendances')->whereIn('live_session_id', $sessionIds)->whereIn('user_id', $userIds)->count();

        return ['attended' => $attended, 'held' => $sessionIds->isEmpty() ? 0 : $held, 'rate' => $sessionIds->isEmpty() ? null : (int) round($attended * 100 / $held)];
    }

    /**
     * Lessons completed per week for the last WEEKS weeks, oldest first.
     *
     * @param  Collection<int, int>  $enrollmentIds
     * @return list<array{week_start: string, lessons: int}>
     */
    private function weekly(Collection $enrollmentIds): array
    {
        $start = CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY)->subWeeks(self::WEEKS - 1);
        $stamps = DB::table('lesson_progress')->whereIn('enrollment_id', $enrollmentIds)->where('completed_at', '>=', $start)->pluck('completed_at');

        $weeks = [];
        for ($i = 0; $i < self::WEEKS; $i++) {
            $weeks[$start->addWeeks($i)->toDateString()] = 0;
        }
        foreach ($stamps as $stamp) {
            $key = CarbonImmutable::parse((string) $stamp)->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
            if (isset($weeks[$key])) {
                $weeks[$key]++;
            }
        }

        return collect($weeks)->map(fn (int $n, string $week): array => ['week_start' => $week, 'lessons' => $n])->values()->all();
    }

    /**
     * Next steps: continue the current lesson, clear the review queue, revisit the weakest lesson.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @return list<array{type: string, label: string, enrollment_id?: int, lesson_id?: int}>
     */
    private function recommendations(User $user, Collection $enrollments): array
    {
        $out = [];
        foreach ($enrollments->where('status', EnrollmentStatus::Active) as $enrollment) {
            $path = $this->paths->forEnrollment($enrollment);
            if ($path['current_lesson_id']) {
                $out[] = ['type' => 'continue', 'label' => __('Continue :course', ['course' => $enrollment->course->tr('title')]),
                    'enrollment_id' => $enrollment->id, 'lesson_id' => (int) $path['current_lesson_id']];
                break;
            }
        }

        $due = DB::table('review_items')->where('user_id', $user->id)->where('due_on', '<=', now()->toDateString())->count();
        if ($due > 0) {
            $out[] = ['type' => 'review', 'label' => trans_choice(':count phrase is due for review|:count phrases are due for review', $due)];
        }

        $weak = $this->weakSpots->forUser($user)[0] ?? null;
        if ($weak) {
            $out[] = ['type' => 'weak_spot', 'label' => __('Go over “:lesson” again', ['lesson' => $weak['lesson']]),
                'enrollment_id' => $weak['enrollment_id'], 'lesson_id' => $weak['lesson_id']];
        }

        return $out;
    }
}
