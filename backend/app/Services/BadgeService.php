<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Support\Facades\DB;

/**
 * Badges (F-080): milestones for learning effort, never for worship or Quran text, and never taken away.
 * Earned badges are checked when the learner looks at them, so no job or event wiring is needed.
 */
class BadgeService
{
    /**
     * The catalogue, in display order. Titles and descriptions are translation keys (lang/ar.json; mobile i18n by code).
     *
     * @return array<string, array{title: string, description: string}>
     */
    public static function catalogue(): array
    {
        return [
            'first_lesson' => ['title' => 'First step', 'description' => 'Finish your first lesson.'],
            'five_lessons' => ['title' => 'Steady learner', 'description' => 'Finish five lessons.'],
            'first_quiz' => ['title' => 'Quiz passed', 'description' => 'Pass a quiz.'],
            'week_streak' => ['title' => 'One good week', 'description' => 'Learn seven days in a row.'],
            'month_streak' => ['title' => 'A month of learning', 'description' => 'Learn thirty days in a row.'],
            'first_assignment' => ['title' => 'Homework handed in', 'description' => 'Hand in an assignment.'],
            'first_game' => ['title' => 'Word matcher', 'description' => 'Play a word-match game.'],
            'course_complete' => ['title' => 'Course complete', 'description' => 'Earn a course certificate.'],
        ];
    }

    /**
     * Every badge with whether the learner has it. Newly met milestones are stored first.
     *
     * @return list<array{code: string, title: string, description: string, earned: bool, awarded_at: ?string}>
     */
    public function forUser(User $user): array
    {
        $this->sync($user);
        $earned = UserBadge::query()->where('user_id', $user->id)->pluck('awarded_at', 'code');

        return collect(self::catalogue())->map(fn (array $badge, string $code): array => [
            'code' => $code,
            'title' => __($badge['title']),
            'description' => __($badge['description']),
            'earned' => $earned->has($code),
            'awarded_at' => $earned->has($code) ? (string) $earned[$code] : null,
        ])->values()->all();
    }

    /**
     * Stores badges whose milestone is met and not yet recorded.
     *
     * @return list<string> codes awarded by this call
     */
    public function sync(User $user): array
    {
        $have = UserBadge::query()->where('user_id', $user->id)->pluck('code')->all();
        $new = array_values(array_diff($this->met($user), $have));

        if ($new !== []) {
            UserBadge::query()->insertOrIgnore(array_map(
                fn (string $code): array => ['user_id' => $user->id, 'code' => $code, 'awarded_at' => now()],
                $new,
            ));
        }

        return $new;
    }

    /** @return list<string> */
    private function met(User $user): array
    {
        $lessons = DB::table('lesson_progress')
            ->join('enrollments', 'enrollments.id', '=', 'lesson_progress.enrollment_id')
            ->where('enrollments.user_id', $user->id)
            ->count();
        $longest = (int) ($user->studentProfile?->longest_streak ?? 0);

        $checks = [
            'first_lesson' => $lessons >= 1,
            'five_lessons' => $lessons >= 5,
            'first_quiz' => DB::table('point_events')->where('user_id', $user->id)->where('reason', GamificationService::QUIZ_PASSED)->exists(),
            'week_streak' => $longest >= 7,
            'month_streak' => $longest >= 30,
            'first_assignment' => DB::table('assignment_submissions')->where('user_id', $user->id)->exists(),
            'first_game' => DB::table('game_results')->where('user_id', $user->id)->exists(),
            'course_complete' => DB::table('certificates')
                ->join('enrollments', 'enrollments.id', '=', 'certificates.enrollment_id')
                ->where('enrollments.user_id', $user->id)->exists(),
        ];

        return array_keys(array_filter($checks));
    }
}
