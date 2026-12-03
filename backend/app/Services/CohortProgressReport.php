<?php

namespace App\Services;

use App\Models\Cohort;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Read-only progress summary of one cohort for its tutor (the /teach pages). Uses existing data only:
 * enrollments, lesson_progress, point_events and student_profiles.
 */
class CohortProgressReport
{
    public const ON_TRACK = 'on_track';

    public const SLOWING = 'slowing';

    public const NEEDS_NUDGE = 'needs_nudge';

    /** Days without activity after which a learner counts as slowing. */
    public const SLOWING_AFTER_DAYS = 3;

    /** Days without activity after which a learner needs a nudge (matches the design: "No activity for 5 days"). */
    public const NUDGE_AFTER_DAYS = 5;

    /**
     * The single status rule. Activity is a completed lesson or a point event. A learner who has never been
     * active is measured from the day they enrolled. Under 3 whole days idle: on track; 3 to 4: slowing; 5 or more: needs a nudge.
     */
    public function statusFor(?CarbonInterface $lastActivity, CarbonInterface $enrolledAt, ?CarbonInterface $now = null): string
    {
        $now ??= now();
        $idleDays = (int) floor(($lastActivity ?? $enrolledAt)->diffInDays($now, true));

        return match (true) {
            $idleDays >= self::NUDGE_AFTER_DAYS => self::NEEDS_NUDGE,
            $idleDays >= self::SLOWING_AFTER_DAYS => self::SLOWING,
            default => self::ON_TRACK,
        };
    }

    /** "First L." as on the leaderboard (learners' full names are not shown to the tutor view). */
    public function displayName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [$name];
        $lastInitial = count($parts) > 1 ? ' '.Str::upper(mb_substr(end($parts), 0, 1)).'.' : '';

        return $parts[0].$lastInitial;
    }

    /**
     * @return array{learners: int, active_this_week: int, average_progress: int, needs_nudge: int, rows: list<array{name: string, initials: string, lessons_done: int, progress: int, points: int, last_activity: ?Carbon, status: string}>}
     */
    public function forCohort(Cohort $cohort): array
    {
        $now = now();
        $enrollments = $cohort->activeEnrollments()->with('user:id,name')->get();
        $userIds = $enrollments->pluck('user_id')->all();

        $lessonStats = DB::table('lesson_progress')->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->groupBy('enrollment_id')->selectRaw('enrollment_id, COUNT(*) as done, MAX(completed_at) as last_at')->get()->keyBy('enrollment_id');
        $pointStats = DB::table('point_events')->whereIn('user_id', $userIds)
            ->groupBy('user_id')->selectRaw('user_id, MAX(created_at) as last_at')->get()->keyBy('user_id');
        $points = DB::table('student_profiles')->whereIn('user_id', $userIds)->pluck('total_points', 'user_id');

        $rows = $enrollments->map(function ($enrollment) use ($lessonStats, $pointStats, $points, $now): array {
            /** @var User $user */
            $user = $enrollment->user;
            $latest = collect([$lessonStats[$enrollment->id]->last_at ?? null, $pointStats[$user->id]->last_at ?? null])
                ->filter()->map(fn ($value) => Carbon::parse($value))->max();
            $name = $this->displayName($user->name);

            return [
                'name' => $name,
                'initials' => mb_strtoupper(mb_substr($name, 0, 1).mb_substr(trim(rtrim($name, '.')), -1)),
                'lessons_done' => (int) ($lessonStats[$enrollment->id]->done ?? 0),
                'progress' => (int) $enrollment->progress_percent,
                'points' => (int) ($points[$user->id] ?? 0),
                'last_activity' => $latest,
                'status' => $this->statusFor($latest, $enrollment->enrolled_at ?? $enrollment->created_at, $now),
            ];
        })->sortBy('name')->values();

        return [
            'learners' => $rows->count(),
            'active_this_week' => $rows->filter(fn (array $row): bool => $row['last_activity'] !== null && $row['last_activity']->gte($now->copy()->subDays(7)))->count(),
            'average_progress' => $rows->isEmpty() ? 0 : (int) round($rows->avg('progress')),
            'needs_nudge' => $rows->where('status', self::NEEDS_NUDGE)->count(),
            'rows' => $rows->all(),
        ];
    }
}
