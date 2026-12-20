<?php

namespace App\Filament\Widgets;

use App\Enums\EnrollmentStatus;
use App\Filament\Support\ChartPalette;
use App\Models\Enrollment;
use App\Models\Track;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Active and completed enrolments split by track (Lisan Pro / Lisan Quran). Aggregate counts only.
 */
class EnrollmentsByTrackChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 1];

    protected ?string $maxHeight = '300px';

    public function getHeading(): string|Htmlable|null
    {
        return __('Enrollments by track');
    }

    public function getDescription(): string|Htmlable|null
    {
        return __('Active and completed enrollments.');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = Enrollment::query()
            ->join('courses', 'courses.id', '=', 'enrollments.course_id')
            ->whereIn('enrollments.status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->groupBy('courses.track_id')
            ->selectRaw('courses.track_id as track_id, count(*) as aggregate')
            ->pluck('aggregate', 'track_id');

        $tracks = Track::query()->orderBy('sort')->get();

        return [
            'datasets' => [
                [
                    'label' => __('Enrollments'),
                    'data' => $tracks->map(fn (Track $track): int => (int) ($counts[$track->id] ?? 0))->all(),
                    'backgroundColor' => $tracks->values()->map(fn (Track $track, int $i): string => ChartPalette::forTrack($track->code, $i))->all(),
                    'borderColor' => '#ffffff',
                    'borderWidth' => 3,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => $tracks->map(fn (Track $track): string => (string) $track->tr('name'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        $rtl = ChartPalette::isRtl();

        return [
            'maintainAspectRatio' => false,
            'cutout' => '68%',
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'rtl' => $rtl,
                    'labels' => ['usePointStyle' => true, 'pointStyle' => 'circle', 'padding' => 16],
                ],
                'tooltip' => ['rtl' => $rtl],
            ],
        ];
    }
}
