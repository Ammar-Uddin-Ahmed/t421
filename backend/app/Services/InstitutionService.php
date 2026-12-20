<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Cohort;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Collection;

/** F-072 institution portal: which institutions a user can see and how their cohorts are doing. */
class InstitutionService
{
    /** @return Collection<int, Institution> */
    public function forUser(User $user): Collection
    {
        return $user->institutions()->where('is_active', true)->wherePivot('role', 'admin')->orderBy('name_en')->get();
    }

    public function canView(User $user, Institution $institution): bool
    {
        return $institution->is_active && $this->forUser($user)->contains('id', $institution->id);
    }

    /**
     * @return array{cohorts: list<array{id: int, name: string, course: string, tutor: ?string, starts_on: ?string,
     *     learners: int, completed: int, average_progress: int, codes: list<array{code: string, label: string}>}>,
     *     totals: array{cohorts: int, learners: int, completed: int}}
     */
    public function report(Institution $institution): array
    {
        $cohorts = $institution->cohorts()->with(['course', 'tutor'])
            ->withCount([
                'enrollments as learners_count' => fn ($q) => $q->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed]),
                'enrollments as completed_count' => fn ($q) => $q->where('status', EnrollmentStatus::Completed),
            ])
            ->withAvg(['enrollments as progress_avg' => fn ($q) => $q->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])], 'progress_percent')
            ->orderByDesc('starts_on')->get();

        $rows = $cohorts->map(fn (Cohort $cohort): array => [
            'id' => $cohort->id,
            'name' => $cohort->name,
            'course' => $cohort->course->tr('title'),
            'tutor' => $cohort->tutor?->name,
            'starts_on' => $cohort->starts_on?->toDateString(),
            'learners' => (int) $cohort->learners_count,
            'completed' => (int) $cohort->completed_count,
            'average_progress' => (int) round((float) $cohort->progress_avg),
            'codes' => $this->codesFor($cohort->course->curriculum_codes ?? [], $institution->curriculum_board),
        ])->values()->all();

        return [
            'cohorts' => $rows,
            'totals' => [
                'cohorts' => count($rows),
                'learners' => array_sum(array_column($rows, 'learners')),
                'completed' => array_sum(array_column($rows, 'completed')),
            ],
        ];
    }

    /**
     * Curriculum codes of a course for one board.
     *
     * @param  list<array{board?: string, code?: string, label?: string}>  $codes
     * @return list<array{code: string, label: string}>
     */
    public function codesFor(array $codes, ?string $board): array
    {
        return collect($codes)->filter(fn (array $c): bool => $board !== null && ($c['board'] ?? null) === $board && filled($c['code'] ?? null))
            ->map(fn (array $c): array => ['code' => (string) $c['code'], 'label' => (string) ($c['label'] ?? '')])->values()->all();
    }
}
