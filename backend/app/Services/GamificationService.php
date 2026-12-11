<?php

namespace App\Services;

use App\Enums\AgeBand;
use App\Enums\AppScope;
use App\Enums\EnrollmentStatus;
use App\Enums\LearnerType;
use App\Enums\UserRole;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\Quiz;
use App\Models\StudentProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Points, levels and streaks. Rewards are one-time per subject (a lesson or a quiz),
 * enforced by the unique key on `point_events`, so replaying a request cannot farm points.
 */
class GamificationService
{
    public const LESSON_COMPLETED = 'lesson_completed';

    public const QUIZ_PASSED = 'quiz_passed';

    public const PHRASE_COMPLETED = 'phrase_completed';

    public function awardForLesson(User $user, Lesson $lesson): int
    {
        return $this->award($user, self::LESSON_COMPLETED, (int) config('lisan.gamification.lesson_points'), $lesson, 'lesson');
    }

    public function awardForQuiz(User $user, Quiz $quiz): int
    {
        return $this->award($user, self::QUIZ_PASSED, $quiz->points_reward, $quiz, 'quiz');
    }

    public function awardForPhrase(User $user, LessonPhrase $phrase): int
    {
        return $this->award($user, self::PHRASE_COMPLETED, (int) config('lisan.gamification.phrase_points'), $phrase, 'phrase');
    }

    /** Points granted by this call: 0 when the reward was already given before. */
    private function award(User $user, string $reason, int $points, Model $subject, string $subjectType): int
    {
        if ($points <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($user, $reason, $points, $subject, $subjectType): int {
            $inserted = DB::table('point_events')->insertOrIgnore([
                'user_id' => $user->id,
                'reason' => $reason,
                'subject_type' => $subjectType,
                'subject_id' => $subject->getKey(),
                'points' => $points,
                'created_at' => now(),
            ]);

            if ($inserted === 0) {
                return 0;
            }

            $this->profileFor($user)->increment('total_points', $points);

            return $points;
        });
    }

    /**
     * Count today as an active day. Consecutive days extend the streak. After missed days, grace days
     * (one `streak_grace_uses` row per missed day) keep the streak when the week's allowance covers every one of them;
     * otherwise the streak restarts at 1.
     */
    public function recordActivity(User $user): StudentProfile
    {
        $profile = $this->profileFor($user);
        $today = CarbonImmutable::now($user->timezone)->startOfDay();
        $last = $profile->last_activity_on?->toDateString();

        if ($last === $today->toDateString()) {
            return $profile;
        }

        $continues = false;
        if ($last !== null) {
            $uncovered = $this->uncoveredMissedDays($user, $profile, $this->missedDays($last, $today));
            $continues = $uncovered !== null;

            if ($continues && $uncovered !== []) {
                DB::table('streak_grace_uses')->insertOrIgnore(array_map(
                    fn (string $day): array => ['user_id' => $user->id, 'used_on' => $day, 'created_at' => now()],
                    $uncovered,
                ));
            }
        }

        $streak = $continues ? $profile->current_streak + 1 : 1;

        $profile->update([
            'current_streak' => $streak,
            'longest_streak' => max($profile->longest_streak, $streak),
            'last_activity_on' => $today->toDateString(),
        ]);

        return $profile;
    }

    /**
     * Phrases finished today (learner's timezone) against the daily goal.
     *
     * @return array{target: int, done: int, remaining: int, date: string}
     */
    public function dailyGoal(User $user): array
    {
        $date = now($user->timezone)->toDateString();
        $target = (int) ($this->profileFor($user)->daily_goal ?? 3);
        $done = DB::table('phrase_progress')->where('user_id', $user->id)->where('completed_on', $date)->distinct()->count('lesson_phrase_id');

        return ['target' => $target, 'done' => $done, 'remaining' => max(0, $target - $done), 'date' => $date];
    }

    /**
     * The streak and the current Monday-to-Sunday week.
     *
     * `week` states: `done` (the learner was active that day), `grace` (a grace day covered it), `today` (today, not active yet),
     * `future`, and `missed` (a past day with neither). "Active" is derived, there is no per-day activity table: the union by local date of
     * point_events, lesson_progress (the learner's enrollments), quiz_attempts and phrase_progress, plus the streak's last active day.
     *
     * @return array{points: int, level: int, level_progress_percent: int, points_to_next_level: int, current_streak: int, longest_streak: int, week: array<int, array{date: string, state: string}>}
     */
    public function summary(User $user): array
    {
        $profile = $this->profileFor($user)->refresh();
        $step = max(1, (int) config('lisan.gamification.level_step'));
        $level = intdiv($profile->total_points, $step) + 1;
        $intoLevel = $profile->total_points % $step;

        // A streak is alive when it was continued today or yesterday, or when the days missed since can still be covered by grace days.
        $today = CarbonImmutable::now($user->timezone)->startOfDay();
        $last = $profile->last_activity_on?->toDateString();
        $alive = $last !== null
            && ($last === $today->toDateString() || $this->uncoveredMissedDays($user, $profile, $this->missedDays($last, $today)) !== null);

        return [
            'points' => $profile->total_points,
            'level' => $level,
            'level_progress_percent' => (int) round($intoLevel / $step * 100),
            'points_to_next_level' => $step - $intoLevel,
            'current_streak' => $alive ? $profile->current_streak : 0,
            'longest_streak' => $profile->longest_streak,
            'week' => $this->week($user, $profile, $today),
        ];
    }

    /**
     * The summary's week shaped for the streak card: a label, a day initial, a ui state and screen-reader words per day,
     * plus the sentence about grace days (null unless the week actually contains one). A missed day looks like an upcoming one: never red.
     *
     * @param  array<int, array{date: string, state: string}>  $week
     * @return array{days: array<int, array{label: string, initial: string, state: string, text: string}>, graceSentence: string|null}
     */
    public function weekCard(array $week, string $locale): array
    {
        $days = [];
        $graceDays = [];

        foreach ($week as $entry) {
            $date = CarbonImmutable::parse($entry['date'])->locale($locale);
            $short = $date->translatedFormat('D');
            [$ui, $label, $text] = match ($entry['state']) {
                'done' => ['done', $short, __('Done')],
                'grace' => ['grace', __('Grace day'), __('Grace day')],
                'today' => ['today', __('Today'), __('Today')],
                'missed' => ['upcoming', $short, __('No activity')],
                default => ['upcoming', $short, __('Upcoming')],
            };
            if ($entry['state'] === 'grace') {
                $graceDays[] = $date->translatedFormat('l');
            }
            $days[] = ['label' => $label, 'initial' => mb_substr($short, 0, 1), 'state' => $ui, 'text' => $text];
        }

        $sentence = match (count($graceDays)) {
            0 => null,
            1 => __(':day used a grace day, so your streak is safe.', ['day' => $graceDays[0]]),
            default => __(':days used grace days, so your streak is safe.', ['days' => implode($locale === 'ar' ? '، ' : ', ', $graceDays)]),
        };

        return ['days' => $days, 'graceSentence' => $sentence];
    }

    /**
     * The days strictly between the last active day and today.
     *
     * @return array<int, string> Y-m-d
     */
    private function missedDays(string $last, CarbonImmutable $today): array
    {
        $days = [];
        for ($day = CarbonImmutable::parse($last, $today->getTimezone())->addDay(); $day->lt($today); $day = $day->addDay()) {
            $days[] = $day->toDateString();
            if (count($days) > 60) {
                break;
            }
        }

        return $days;
    }

    /**
     * The missed days that still need a new grace row, or null when the gap cannot be covered (grace off, or a week's allowance is short).
     * A day that already has a grace row is covered without spending again. The allowance is counted per Monday-to-Sunday week of each missed day.
     *
     * @param  array<int, string>  $missed
     * @return array<int, string>|null
     */
    private function uncoveredMissedDays(User $user, StudentProfile $profile, array $missed): ?array
    {
        if ($missed === []) {
            return [];
        }

        if (! $profile->grace_days_enabled) {
            return null;
        }

        $allowance = (int) config('lisan.gamification.grace_days_per_week');
        $tz = $user->timezone;
        $weekOf = fn (string $day): string => CarbonImmutable::parse($day, $tz)->startOfWeek(CarbonImmutable::MONDAY)->toDateString();

        $weeks = array_map($weekOf, $missed);
        $usedRows = DB::table('streak_grace_uses')->where('user_id', $user->id)
            ->whereBetween('used_on', [min($weeks), CarbonImmutable::parse(max($weeks), $tz)->addDays(6)->toDateString()])
            ->pluck('used_on')->map(fn ($d): string => substr((string) $d, 0, 10))->all();

        $usedPerWeek = array_count_values(array_map($weekOf, $usedRows));
        $needed = array_values(array_diff($missed, $usedRows));
        $neededPerWeek = array_count_values(array_map($weekOf, $needed));

        foreach ($neededPerWeek as $week => $count) {
            if (($usedPerWeek[$week] ?? 0) + $count > $allowance) {
                return null;
            }
        }

        return $needed;
    }

    /** @return array<int, array{date: string, state: string}> */
    private function week(User $user, StudentProfile $profile, CarbonImmutable $today): array
    {
        $monday = $today->startOfWeek(CarbonImmutable::MONDAY);
        $sunday = $monday->addDays(6);

        $active = $this->activeDates($user, $monday, $sunday->endOfDay());
        $last = $profile->last_activity_on?->toDateString();
        if ($last !== null) {
            $active[$last] = true;
        }

        $grace = DB::table('streak_grace_uses')->where('user_id', $user->id)
            ->whereBetween('used_on', [$monday->toDateString(), $sunday->toDateString()])
            ->pluck('used_on')->map(fn ($d): string => substr((string) $d, 0, 10))->flip()->all();

        $week = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $monday->addDays($i);
            $date = $day->toDateString();
            $state = match (true) {
                isset($active[$date]) => 'done',
                isset($grace[$date]) => 'grace',
                $day->isSameDay($today) => 'today',
                $day->gt($today) => 'future',
                default => 'missed',
            };
            $week[] = ['date' => $date, 'state' => $state];
        }

        return $week;
    }

    /**
     * Local dates with learning activity between two moments, from the union of the tables that record it.
     *
     * @return array<string, true>
     */
    private function activeDates(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $appTz = config('app.timezone');
        $fromApp = $from->setTimezone($appTz);
        $toApp = $to->setTimezone($appTz);
        $dates = [];

        $stamps = [
            DB::table('point_events')->where('user_id', $user->id)->whereBetween('created_at', [$fromApp, $toApp])->pluck('created_at'),
            DB::table('lesson_progress')
                ->join('enrollments', 'enrollments.id', '=', 'lesson_progress.enrollment_id')
                ->where('enrollments.user_id', $user->id)
                ->whereBetween('lesson_progress.completed_at', [$fromApp, $toApp])->pluck('lesson_progress.completed_at'),
            DB::table('quiz_attempts')->where('user_id', $user->id)->whereBetween('created_at', [$fromApp, $toApp])->pluck('created_at'),
        ];

        foreach ($stamps as $column) {
            foreach ($column as $stamp) {
                $dates[CarbonImmutable::parse((string) $stamp, $appTz)->setTimezone($user->timezone)->toDateString()] = true;
            }
        }

        $phraseDays = DB::table('phrase_progress')->where('user_id', $user->id)
            ->whereBetween('completed_on', [$from->toDateString(), $to->toDateString()])->pluck('completed_on');
        foreach ($phraseDays as $day) {
            $dates[substr((string) $day, 0, 10)] = true;
        }

        return $dates;
    }

    /**
     * Top learners by points (all time or the last 7 days). Learners who opted out are never listed,
     * and names are shortened to "First L." so the board is safe to show to other children.
     *
     * @return array<int, array{rank: int, name: string, points: int, level: int, is_me: bool}>
     */
    public function leaderboard(User $me, bool $weekly = false, ?string $trackCode = null): array
    {
        // F-081: a child account gets no leaderboard at all (age banding: only adults are ranked, among adults).
        if ($me->isMinor()) {
            return [];
        }

        $size = (int) config('lisan.gamification.leaderboard_size');

        $points = $weekly
            ? DB::table('point_events')->where('created_at', '>=', now()->subDays(7))->groupBy('user_id')->selectRaw('user_id, SUM(points) as points')
            : DB::table('student_profiles')->where('total_points', '>', 0)->selectRaw('user_id, total_points as points');

        $rows = DB::query()->fromSub($points, 'scores')
            ->join('student_profiles', 'student_profiles.user_id', '=', 'scores.user_id')
            ->join('users', 'users.id', '=', 'scores.user_id')
            ->where('student_profiles.show_on_leaderboard', true)
            ->where('users.is_active', true)
            ->where('users.role', UserRole::Student->value)
            // Safety: learners in a child age band, or who said they are a child, are never listed, whatever their setting says.
            ->where(fn ($q) => $q->whereNull('student_profiles.age_band')->orWhereNotIn('student_profiles.age_band', AgeBand::childValues()))
            ->where(fn ($q) => $q->whereNull('student_profiles.learner_type')->orWhere('student_profiles.learner_type', '!=', LearnerType::Child->value))
            // Leaderboards are kept per app (plan 20 s2): on a single-app site only learners of that app's track are ranked.
            ->when($trackCode, fn ($q) => $q->whereExists(fn ($e) => $e->selectRaw('1')
                ->from('enrollments')
                ->join('courses', 'courses.id', '=', 'enrollments.course_id')
                ->whereColumn('enrollments.user_id', 'users.id')
                ->where('enrollments.status', EnrollmentStatus::Active->value)
                // F-104: learners of any course this app shows (its own and those for both apps).
                ->whereIn('courses.app_scope', AppScope::valuesFor($trackCode) ?? [$trackCode])))
            ->orderByDesc('scores.points')
            ->orderBy('users.id')
            ->limit($size)
            ->get(['users.id as user_id', 'users.name', 'scores.points', 'student_profiles.total_points']);

        $step = max(1, (int) config('lisan.gamification.level_step'));

        return $rows->values()->map(fn ($row, int $i): array => [
            'rank' => $i + 1,
            'name' => $this->displayName($row->name),
            'points' => (int) $row->points,
            'level' => intdiv((int) $row->total_points, $step) + 1,
            'is_me' => (int) $row->user_id === $me->id,
        ])->all();
    }

    private function displayName(string $name): string
    {
        return User::shortDisplayName($name);
    }

    private function profileFor(User $user): StudentProfile
    {
        return $user->studentProfile ?? $user->studentProfile()->firstOrCreate([]);
    }
}
