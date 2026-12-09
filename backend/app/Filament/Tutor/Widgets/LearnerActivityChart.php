<?php

namespace App\Filament\Tutor\Widgets;

use App\Filament\Support\ChartPalette;
use App\Filament\Tutor\TutorScope;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Weekly lesson completions and quiz attempts by learners in the tutor's own cohorts.
 * Quiz attempts count only for quizzes of the course the learner is enrolled in through one of those cohorts.
 */
class LearnerActivityChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected ?string $maxHeight = '300px';

    public const WEEKS = 8;

    public function getHeading(): string|Htmlable|null
    {
        return __('Learner activity');
    }

    public function getDescription(): string|Htmlable|null
    {
        return __('Lessons completed and quizzes taken in my cohorts, last 8 weeks.');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $activity = static::activity(TutorScope::cohortQuery()->pluck('id'));

        return [
            'datasets' => [
                [
                    'label' => __('Lessons completed'),
                    'data' => $activity['lessons'],
                    'backgroundColor' => ChartPalette::TEAL,
                    'borderRadius' => 6,
                    'maxBarThickness' => 26,
                ],
                [
                    'label' => __('Quiz attempts'),
                    'data' => $activity['quizzes'],
                    'backgroundColor' => ChartPalette::GOLD,
                    'borderRadius' => 6,
                    'maxBarThickness' => 26,
                ],
            ],
            'labels' => $activity['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return ChartPalette::axisOptions(__('Week starting'), __('Count'), integerTicks: true);
    }

    /**
     * @param  Collection<int, int>  $cohortIds
     * @return array{labels: list<string>, lessons: list<float>, quizzes: list<float>}
     */
    public static function activity(Collection $cohortIds): array
    {
        $buckets = ChartPalette::buckets('week', self::WEEKS);
        $start = $buckets->first();

        $lessons = DB::table('lesson_progress')
            ->join('enrollments', 'enrollments.id', '=', 'lesson_progress.enrollment_id')
            ->whereIn('enrollments.cohort_id', $cohortIds)
            ->where('lesson_progress.completed_at', '>=', $start)
            ->pluck('lesson_progress.completed_at');

        $quizzes = DB::table('quiz_attempts')
            ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->join('lessons', 'lessons.id', '=', 'quizzes.lesson_id')
            ->join('course_modules', 'course_modules.id', '=', 'lessons.course_module_id')
            ->join('enrollments', fn ($join) => $join
                ->on('enrollments.user_id', '=', 'quiz_attempts.user_id')
                ->on('enrollments.course_id', '=', 'course_modules.course_id'))
            ->whereIn('enrollments.cohort_id', $cohortIds)
            ->where('quiz_attempts.created_at', '>=', $start)
            ->distinct()
            ->get(['quiz_attempts.id', 'quiz_attempts.created_at'])
            ->pluck('created_at');

        $toDate = fn (mixed $value): ?Carbon => $value === null ? null : Carbon::parse($value);

        return [
            'labels' => $buckets->map(fn (Carbon $date): string => ChartPalette::bucketLabel($date, 'week'))->values()->all(),
            'lessons' => ChartPalette::fill($lessons, $toDate, null, $buckets, 'week'),
            'quizzes' => ChartPalette::fill($quizzes, $toDate, null, $buckets, 'week'),
        ];
    }
}
