<?php

namespace App\Filament\Tutor\Widgets;

use App\Enums\CohortStatus;
use App\Enums\EnrollmentStatus;
use App\Filament\Tutor\Resources\Cohorts\CohortResource;
use App\Filament\Tutor\TutorScope;
use App\Models\Cohort;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Average course progress per cohort for the tutor's own current cohorts. Aggregates only, no learner ranking.
 */
class CohortProgress extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 1];

    protected string $view = 'filament.tutor.widgets.cohort-progress';

    /**
     * @return list<array{name: string, app: string, course: string, learners: int, capacity: int, progress: int, url: string}>
     */
    public function getCohorts(): array
    {
        $learning = [EnrollmentStatus::Active, EnrollmentStatus::Completed];

        return TutorScope::cohortQuery()
            ->with('course.track')
            ->whereIn('status', [CohortStatus::Open, CohortStatus::Full, CohortStatus::Running])
            ->withCount(['enrollments as learners_count' => fn (Builder $query) => $query->whereIn('status', $learning)])
            ->withAvg(['enrollments as progress_avg' => fn (Builder $query) => $query->whereIn('status', $learning)], 'progress_percent')
            ->orderByDesc('starts_on')
            ->limit(6)
            ->get()
            ->map(fn (Cohort $cohort): array => [
                'name' => (string) $cohort->name,
                'app' => (string) $cohort->course?->track?->code,
                'course' => (string) $cohort->course?->tr('title'),
                'learners' => (int) $cohort->learners_count,
                'capacity' => (int) $cohort->capacity,
                'progress' => (int) round((float) $cohort->progress_avg),
                'url' => CohortResource::getUrl('view', ['record' => $cohort]),
            ])
            ->all();
    }
}
