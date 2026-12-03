<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Points, levels and streaks. Rewards are one-time per subject (a lesson or a quiz),
 * enforced by the unique key on `point_events`, so replaying a request cannot farm points.
 */
class GamificationService
{
    public const LESSON_COMPLETED = 'lesson_completed';

    public const QUIZ_PASSED = 'quiz_passed';

    public function awardForLesson(User $user, Lesson $lesson): int
    {
        return $this->award($user, self::LESSON_COMPLETED, (int) config('lisan.gamification.lesson_points'), $lesson, 'lesson');
    }

    public function awardForQuiz(User $user, Quiz $quiz): int
    {
        return $this->award($user, self::QUIZ_PASSED, $quiz->points_reward, $quiz, 'quiz');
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

    /** Count today as an active day: consecutive days extend the streak, a gap restarts it. */
    public function recordActivity(User $user): StudentProfile
    {
        $profile = $this->profileFor($user);
        $today = now($user->timezone)->toDateString();
        $yesterday = now($user->timezone)->subDay()->toDateString();
        $last = $profile->last_activity_on?->toDateString();

        if ($last === $today) {
            return $profile;
        }

        $streak = $last === $yesterday ? $profile->current_streak + 1 : 1;

        $profile->update([
            'current_streak' => $streak,
            'longest_streak' => max($profile->longest_streak, $streak),
            'last_activity_on' => $today,
        ]);

        return $profile;
    }

    /** @return array{points: int, level: int, level_progress_percent: int, points_to_next_level: int, current_streak: int, longest_streak: int} */
    public function summary(User $user): array
    {
        $profile = $this->profileFor($user)->refresh();
        $step = max(1, (int) config('lisan.gamification.level_step'));
        $level = intdiv($profile->total_points, $step) + 1;
        $intoLevel = $profile->total_points % $step;

        // A streak that was not continued yesterday or today is already broken.
        $lastActive = $profile->last_activity_on?->toDateString();
        $alive = $lastActive === now($user->timezone)->toDateString()
            || $lastActive === now($user->timezone)->subDay()->toDateString();

        return [
            'points' => $profile->total_points,
            'level' => $level,
            'level_progress_percent' => (int) round($intoLevel / $step * 100),
            'points_to_next_level' => $step - $intoLevel,
            'current_streak' => $alive ? $profile->current_streak : 0,
            'longest_streak' => $profile->longest_streak,
        ];
    }

    /**
     * Top learners by points (all time or the last 7 days). Learners who opted out are never listed,
     * and names are shortened to "First L." so the board is safe to show to other children.
     *
     * @return array<int, array{rank: int, name: string, points: int, level: int, is_me: bool}>
     */
    public function leaderboard(User $me, bool $weekly = false): array
    {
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
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];
        $first = $parts[0];
        $lastInitial = count($parts) > 1 ? ' '.Str::upper(mb_substr(end($parts), 0, 1)).'.' : '';

        return $first.$lastInitial;
    }

    private function profileFor(User $user): StudentProfile
    {
        return $user->studentProfile ?? $user->studentProfile()->firstOrCreate([]);
    }
}
