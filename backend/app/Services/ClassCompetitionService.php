<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\ClassCompetition;
use App\Models\Cohort;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Class competitions (F-083): teachers pit their classes against each other on points earned in a time window.
 * The score is points per enrolled learner, so a small class is not shut out; no learner is ever named.
 */
class ClassCompetitionService
{
    /**
     * @param  list<int>  $cohortIds
     */
    public function create(User $teacher, string $title, string $startsAt, string $endsAt, array $cohortIds): ClassCompetition
    {
        $cohortIds = array_values(array_unique(array_map('intval', $cohortIds)));

        if (count($cohortIds) < 2) {
            throw ValidationException::withMessages(['cohorts' => __('Choose at least two classes.')]);
        }

        $allowed = Cohort::query()->whereIn('id', $cohortIds)
            ->when($teacher->role !== UserRole::Admin, fn ($q) => $q->where('tutor_id', $teacher->id))
            ->count();
        if ($allowed !== count($cohortIds)) {
            throw ValidationException::withMessages(['cohorts' => __('You can only choose your own classes.')]);
        }

        return DB::transaction(function () use ($teacher, $title, $startsAt, $endsAt, $cohortIds): ClassCompetition {
            $competition = new ClassCompetition(['title' => $title, 'starts_at' => $startsAt, 'ends_at' => $endsAt]);
            $competition->created_by = $teacher->id;
            $competition->save();
            $competition->cohorts()->sync($cohortIds);

            return $competition;
        });
    }

    /**
     * Classes ordered by points per learner within the window. Ties share a rank.
     *
     * @return list<array{cohort_id: int, name: string, learners: int, points: int, score: float, rank: int}>
     */
    public function standings(ClassCompetition $competition): array
    {
        $cohorts = $competition->cohorts()->with('course')->get();
        $rows = $cohorts->map(function (Cohort $cohort) use ($competition): array {
            $learners = DB::table('enrollments')->where('cohort_id', $cohort->id)->where('status', EnrollmentStatus::Active->value)->pluck('user_id');
            $points = (int) DB::table('point_events')->whereIn('user_id', $learners)
                ->whereBetween('created_at', [$competition->starts_at, $competition->ends_at])->sum('points');

            return [
                'cohort_id' => $cohort->id,
                'name' => $cohort->name,
                'learners' => $learners->count(),
                'points' => $points,
                'score' => $learners->isEmpty() ? 0.0 : round($points / $learners->count(), 1),
            ];
        })->sortByDesc('score')->values();

        $rank = 0;
        $previous = null;

        return $rows->map(function (array $row, int $i) use (&$rank, &$previous): array {
            if ($row['score'] !== $previous) {
                $rank = $i + 1;
                $previous = $row['score'];
            }

            return $row + ['rank' => $rank];
        })->all();
    }

    /**
     * Visible competitions that include one of the learner's classes, each with its standings and which class is theirs.
     *
     * @return list<array{id: int, title: string, starts_at: string, ends_at: string, finished: bool, my_cohort_id: int, standings: list<array{cohort_id: int, name: string, learners: int, points: int, score: float, rank: int}>}>
     */
    public function forLearner(User $user, ?int $cohortId = null): array
    {
        $myCohorts = DB::table('enrollments')->where('user_id', $user->id)->where('status', EnrollmentStatus::Active->value)
            ->when($cohortId, fn ($q) => $q->where('cohort_id', $cohortId))
            ->pluck('cohort_id');

        /** @var Collection<int, ClassCompetition> $competitions */
        $competitions = ClassCompetition::query()->visible()
            ->whereHas('cohorts', fn ($q) => $q->whereIn('cohorts.id', $myCohorts))
            ->with('cohorts')->orderByDesc('starts_at')->get();

        return $competitions->map(fn (ClassCompetition $c): array => [
            'id' => $c->id,
            'title' => $c->title,
            'starts_at' => $c->starts_at->toIso8601String(),
            'ends_at' => $c->ends_at->toIso8601String(),
            'finished' => $c->isFinished(),
            'my_cohort_id' => (int) $c->cohorts->pluck('id')->intersect($myCohorts)->first(),
            'standings' => $this->standings($c),
        ])->values()->all();
    }
}
