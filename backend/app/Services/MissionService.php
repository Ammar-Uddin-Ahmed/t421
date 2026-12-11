<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\ChildProfile;
use App\Models\Cohort;
use App\Models\Mission;
use App\Models\MissionTeam;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-114 missions: time-boxed, digital-only challenges set by a teacher for a class (cooperative, or in teams the teacher
 * picks) or by a parent for the family (cooperative only). Builds on F-082 family challenges and F-083 class competitions
 * and keeps their safety rules: no prizes, no chat, no contact between learners, no list of children. Learners see the
 * shared total, their own team's name and total, and their own contribution, never other members' names or scores.
 */
class MissionService
{
    public const MAX_DAYS = 60;

    public const MAX_TEAMS = 8;

    /**
     * @param  array{title: string, metric: string, goal: int, starts_at: string, ends_at: string, season?: ?string}  $data
     * @param  list<array{name: string, user_ids: list<int>}>  $teams  empty for a cooperative mission
     */
    public function createForCohort(User $teacher, Cohort $cohort, array $data, array $teams = []): Mission
    {
        if ($teacher->role !== UserRole::Admin && $cohort->tutor_id !== $teacher->id) {
            throw ValidationException::withMessages(['cohort_id' => __('You can only set missions for your own classes.')]);
        }

        $this->validate($data);
        $learners = $cohort->activeEnrollments()->pluck('user_id')->map(fn ($id): int => (int) $id)->all();

        if (count($teams) === 1 || count($teams) > self::MAX_TEAMS) {
            throw ValidationException::withMessages(['teams' => __('Make between 2 and :max teams, or none for a shared goal.', ['max' => self::MAX_TEAMS])]);
        }
        $seen = [];
        foreach ($teams as $team) {
            if (trim($team['name']) === '' || mb_strlen($team['name']) > 40) {
                throw ValidationException::withMessages(['teams' => __('Give every team a short name.')]);
            }
            foreach ($team['user_ids'] as $id) {
                if (! in_array((int) $id, $learners, true) || isset($seen[(int) $id])) {
                    throw ValidationException::withMessages(['teams' => __('Each learner of the class can be in one team only.')]);
                }
                $seen[(int) $id] = true;
            }
        }

        return DB::transaction(function () use ($teacher, $cohort, $data, $teams): Mission {
            $mission = new Mission($this->attributes($data) + ['cohort_id' => $cohort->id, 'mode' => $teams === [] ? Mission::COOPERATIVE : Mission::TEAMS]);
            $mission->created_by = $teacher->id;
            $mission->save();

            foreach ($teams as $team) {
                /** @var MissionTeam $row */
                $row = $mission->teams()->create(['name' => trim($team['name'])]);
                $row->members()->sync(array_map('intval', $team['user_ids']));
            }

            return $mission;
        });
    }

    /** @param array{title: string, metric: string, goal: int, starts_at: string, ends_at: string, season?: ?string} $data */
    public function createForFamily(User $guardian, array $data): Mission
    {
        $this->validate($data);

        $mission = new Mission($this->attributes($data) + ['guardian_id' => $guardian->id, 'mode' => Mission::COOPERATIVE]);
        $mission->created_by = $guardian->id;
        $mission->save();

        return $mission;
    }

    /**
     * Progress towards the goal: the shared total, and per team when the mission has teams.
     *
     * @return array{total: int, goal: int, percent: int, reached: bool, teams: list<array{id: int, name: string, total: int, percent: int}>}
     */
    public function progress(Mission $mission): array
    {
        $participants = $this->participants($mission);
        $counts = $this->countsByUser($mission, $participants);
        $total = $mission->metric === Mission::METRIC_ACTIVE_DAYS ? $this->sharedActiveDays($mission, $participants) : (int) array_sum($counts);

        $teams = $mission->teams()->with('members:id')->get()->map(function (MissionTeam $team) use ($counts, $mission): array {
            $teamTotal = (int) collect($team->members->pluck('id'))->sum(fn ($id) => $counts[$id] ?? 0);

            return ['id' => $team->id, 'name' => $team->name, 'total' => $teamTotal, 'percent' => min(100, (int) round($teamTotal * 100 / max(1, $mission->goal)))];
        })->values()->all();

        return [
            'total' => $total,
            'goal' => $mission->goal,
            'percent' => min(100, (int) round($total * 100 / max(1, $mission->goal))),
            'reached' => $total >= $mission->goal,
            'teams' => $teams,
        ];
    }

    /**
     * Missions for the learner's classes and family, with the learner's own part.
     *
     * @return list<array<string, mixed>>
     */
    public function forLearner(User $user): array
    {
        $cohortIds = DB::table('enrollments')->where('user_id', $user->id)->where('status', EnrollmentStatus::Active->value)->pluck('cohort_id');
        $guardianIds = ChildProfile::query()->where('learner_id', $user->id)->get()->filter->hasActiveConsent()->pluck('guardian_id');

        $missions = Mission::query()->visible()
            ->where(fn ($q) => $q->whereIn('cohort_id', $cohortIds)->orWhereIn('guardian_id', $guardianIds->push($user->id)))
            ->with('cohort')->orderByDesc('starts_at')->get();

        return $missions->map(fn (Mission $m): array => $this->present($m, $user))->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function forCohort(Cohort $cohort): array
    {
        return Mission::query()->where('cohort_id', $cohort->id)->orderByDesc('starts_at')->get()
            ->map(fn (Mission $m): array => $this->present($m, null))->values()->all();
    }

    /** @return array<string, mixed> */
    public function present(Mission $mission, ?User $viewer): array
    {
        $progress = $this->progress($mission);
        $myTeam = $viewer ? $mission->teams()->whereHas('members', fn ($q) => $q->whereKey($viewer->id))->first() : null;

        return [
            'id' => $mission->id,
            'title' => $mission->title,
            'mode' => $mission->mode,
            'metric' => $mission->metric,
            'season' => $mission->season,
            'goal' => $mission->goal,
            'starts_at' => $mission->starts_at->toIso8601String(),
            'ends_at' => $mission->ends_at->toIso8601String(),
            'finished' => $mission->isFinished(),
            'class' => $mission->cohort?->name,
            'family' => $mission->guardian_id !== null,
            'progress' => $progress,
            'my_team' => $myTeam ? collect($progress['teams'])->firstWhere('id', $myTeam->id) : null,
            'my_contribution' => $viewer ? ($this->countsByUser($mission, collect([$viewer->id]))[$viewer->id] ?? 0) : null,
        ];
    }

    /** @param array{title: string, metric: string, goal: int, starts_at: string, ends_at: string, season?: ?string} $data */
    private function validate(array $data): void
    {
        $starts = CarbonImmutable::parse($data['starts_at']);
        $ends = CarbonImmutable::parse($data['ends_at']);

        if (! in_array($data['metric'], [Mission::METRIC_LESSONS, Mission::METRIC_ACTIVE_DAYS], true)) {
            throw ValidationException::withMessages(['metric' => __('Choose lessons or learning days.')]);
        }
        if ($data['goal'] < 1 || $data['goal'] > 1000) {
            throw ValidationException::withMessages(['goal' => __('Choose a goal between 1 and 1000.')]);
        }
        if ($ends->lte($starts) || $starts->diffInDays($ends) > self::MAX_DAYS) {
            throw ValidationException::withMessages(['ends_at' => __('A mission ends after it starts and lasts at most :days days.', ['days' => self::MAX_DAYS])]);
        }
        if (($data['season'] ?? null) !== null && ! in_array($data['season'], Mission::SEASONS, true)) {
            throw ValidationException::withMessages(['season' => __('Unknown season.')]);
        }
    }

    /**
     * @param  array{title: string, metric: string, goal: int, starts_at: string, ends_at: string, season?: ?string}  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'title' => trim($data['title']),
            'metric' => $data['metric'],
            'goal' => $data['goal'],
            'season' => $data['season'] ?? null,
            'starts_at' => CarbonImmutable::parse($data['starts_at']),
            'ends_at' => CarbonImmutable::parse($data['ends_at']),
        ];
    }

    /** @return Collection<int, int> user ids whose learning counts */
    private function participants(Mission $mission): Collection
    {
        if ($mission->cohort_id) {
            return DB::table('enrollments')->where('cohort_id', $mission->cohort_id)->where('status', EnrollmentStatus::Active->value)
                ->pluck('user_id')->map(fn ($id): int => (int) $id);
        }

        // Family: the parent and the learner accounts of children with active consent.
        $children = ChildProfile::query()->where('guardian_id', $mission->guardian_id)->whereNotNull('learner_id')->get()
            ->filter(fn (ChildProfile $c): bool => $c->hasActiveConsent())->pluck('learner_id');

        return $children->push($mission->guardian_id)->map(fn ($id): int => (int) $id)->unique()->values();
    }

    /**
     * Each participant's count in the window: lessons completed, or days with learning.
     *
     * @param  Collection<int, int>  $userIds
     * @return array<int, int>
     */
    private function countsByUser(Mission $mission, Collection $userIds): array
    {
        $rows = DB::table('lesson_progress')->join('enrollments', 'enrollments.id', '=', 'lesson_progress.enrollment_id')
            ->whereIn('enrollments.user_id', $userIds)
            ->when($mission->cohort_id, fn ($q) => $q->where('enrollments.cohort_id', $mission->cohort_id))
            ->whereBetween('lesson_progress.completed_at', [$mission->starts_at, $mission->ends_at])
            ->get(['enrollments.user_id', 'lesson_progress.completed_at']);

        $counts = [];
        foreach ($rows->groupBy('user_id') as $userId => $group) {
            $counts[(int) $userId] = $mission->metric === Mission::METRIC_ACTIVE_DAYS
                ? $group->map(fn ($r): string => CarbonImmutable::parse((string) $r->completed_at)->toDateString())->unique()->count()
                : $group->count();
        }

        return $counts;
    }

    /** @param Collection<int, int> $userIds */
    private function sharedActiveDays(Mission $mission, Collection $userIds): int
    {
        return DB::table('lesson_progress')->join('enrollments', 'enrollments.id', '=', 'lesson_progress.enrollment_id')
            ->whereIn('enrollments.user_id', $userIds)
            ->when($mission->cohort_id, fn ($q) => $q->where('enrollments.cohort_id', $mission->cohort_id))
            ->whereBetween('lesson_progress.completed_at', [$mission->starts_at, $mission->ends_at])
            ->pluck('lesson_progress.completed_at')
            ->map(fn ($s): string => CarbonImmutable::parse((string) $s)->toDateString())->unique()->count();
    }
}
