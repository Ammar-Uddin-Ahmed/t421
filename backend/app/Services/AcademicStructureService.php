<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\AcademicYear;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\GradeProgramme;
use App\Models\Institution;
use App\Models\LearnerProgression;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * F-112 academic structure of an institution: academic years, grade programmes in progression order, and classrooms
 * (the institution's cohorts, each in one year and one programme). At the end of a year the institution's staff record a
 * decision per learner: promoted to the next programme, retained, or graduated from the last one. Learners are shown by
 * short name only ("First L."), as in the tutor view.
 */
class AcademicStructureService
{
    /** Average progress at or above which promotion is suggested. Staff decide; this is only the default choice. */
    public const SUGGEST_PROMOTION_AT = 60;

    public function __construct(private CohortProgressReport $names) {}

    /**
     * @return array{years: list<array{id: int, name: string, is_current: bool, starts_on: string, ends_on: string,
     *     classrooms: list<array{id: int, name: string, programme: ?string, course: string, learners: int, average_progress: int}>}>,
     *     programmes: list<array{id: int, name: string, sort: int, classrooms: int}>}
     */
    public function overview(Institution $institution): array
    {
        $years = $institution->academicYears()->with(['cohorts' => fn ($q) => $q->with(['course', 'gradeProgramme'])
            ->withCount(['enrollments as learners_count' => fn ($e) => $e->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])])
            ->withAvg(['enrollments as progress_avg' => fn ($e) => $e->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])], 'progress_percent')
            ->orderBy('name')])->get();

        return [
            'years' => $years->map(fn (AcademicYear $year): array => [
                'id' => $year->id,
                'name' => $year->name,
                'is_current' => $year->is_current,
                'starts_on' => $year->starts_on->toDateString(),
                'ends_on' => $year->ends_on->toDateString(),
                'classrooms' => $year->cohorts->map(fn (Cohort $c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'programme' => $c->gradeProgramme?->tr('name'),
                    'course' => $c->course->tr('title'),
                    'learners' => (int) $c->learners_count,
                    'average_progress' => (int) round((float) $c->progress_avg),
                ])->values()->all(),
            ])->values()->all(),
            'programmes' => $institution->gradeProgrammes()->withCount('cohorts')->get()->map(fn (GradeProgramme $p): array => [
                'id' => $p->id, 'name' => $p->tr('name'), 'sort' => $p->sort, 'classrooms' => (int) $p->cohorts_count,
            ])->values()->all(),
        ];
    }

    /**
     * Learners of the year's classrooms with their programme, progress, suggested and recorded decision.
     *
     * @return list<array{user_id: int, name: string, cohort: string, programme_id: ?int, programme: ?string, progress: int, suggested: string, decision: ?string}>
     */
    public function candidates(AcademicYear $year): array
    {
        $recorded = LearnerProgression::query()->where('academic_year_id', $year->id)->pluck('decision', 'user_id');

        return Enrollment::query()->whereIn('cohort_id', $year->cohorts()->pluck('id'))
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->with(['user:id,name', 'cohort.gradeProgramme'])->get()
            ->map(function (Enrollment $e) use ($recorded): array {
                $programme = $e->cohort->gradeProgramme;
                $progress = (int) $e->progress_percent;

                return [
                    'user_id' => $e->user_id,
                    'name' => $this->names->displayName($e->user->name),
                    'cohort' => $e->cohort->name,
                    'programme_id' => $programme?->id,
                    'programme' => $programme?->tr('name'),
                    'progress' => $progress,
                    'suggested' => $progress >= self::SUGGEST_PROMOTION_AT
                        ? ($programme?->next() ? LearnerProgression::PROMOTED : LearnerProgression::GRADUATED)
                        : LearnerProgression::RETAINED,
                    'decision' => $recorded[$e->user_id] ?? null,
                ];
            })->unique('user_id')->sortBy('name')->values()->all();
    }

    /**
     * Records end-of-year decisions. Only learners of the year's classrooms can be decided on; a decision can be changed.
     *
     * @param  array<int|string, string>  $decisions  user id => promoted | retained | graduated
     * @return int number of decisions saved
     */
    public function recordDecisions(User $actor, AcademicYear $year, array $decisions): int
    {
        $candidates = collect($this->candidates($year))->keyBy('user_id');
        $valid = [LearnerProgression::PROMOTED, LearnerProgression::RETAINED, LearnerProgression::GRADUATED];

        foreach ($decisions as $userId => $decision) {
            if (! $candidates->has((int) $userId) || ! in_array($decision, $valid, true)) {
                throw ValidationException::withMessages(['decisions' => __('Choose a decision for learners of this year only.')]);
            }
        }

        return DB::transaction(function () use ($actor, $year, $decisions, $candidates): int {
            foreach ($decisions as $userId => $decision) {
                $row = $candidates[(int) $userId];
                $from = $row['programme_id'] ? GradeProgramme::query()->find($row['programme_id']) : null;
                $to = match ($decision) {
                    LearnerProgression::PROMOTED => $from?->next(),
                    LearnerProgression::RETAINED => $from,
                    default => null,
                };
                if ($decision === LearnerProgression::PROMOTED && $from !== null && $to === null) {
                    $decision = LearnerProgression::GRADUATED;
                }

                LearnerProgression::query()->updateOrCreate(
                    ['academic_year_id' => $year->id, 'user_id' => (int) $userId],
                    ['institution_id' => $year->institution_id, 'from_programme_id' => $from?->id, 'to_programme_id' => $to?->id, 'decision' => $decision, 'decided_by' => $actor->id],
                );
            }

            return count($decisions);
        });
    }
}
