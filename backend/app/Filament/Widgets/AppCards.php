<?php

namespace App\Filament\Widgets;

use App\Enums\CohortStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LiveSessionStatus;
use App\Filament\Resources\Courses\CourseResource;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\LiveSession;
use App\Models\Track;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

/** One card for each app (Lisan Pro, Lisan Quran) with its own enrolments, cohorts and classes. Aggregate counts only. */
class AppCards extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.admin.widgets.app-cards';

    /** @return list<array{code: string, name: string, arabic: string, tagline: string, url: string, figures: array<string, int>}> */
    public function getApps(): array
    {
        return Track::query()->whereIn('code', [Track::PRO, Track::QURAN])->orderBy('sort')->get()
            ->map(function (Track $track): array {
                $ofTrack = fn (Builder $query): Builder => $query->where('track_id', $track->id);

                return [
                    'code' => (string) $track->code,
                    'name' => (string) $track->tr('name'),
                    'arabic' => (string) $track->name_ar,
                    'tagline' => (string) $track->tr('tagline'),
                    'url' => CourseResource::getUrl('index', ['tab' => $track->code]),
                    'figures' => [
                        __('Active enrollments') => Enrollment::query()
                            ->where('status', EnrollmentStatus::Active)->whereHas('course', $ofTrack)->count(),
                        __('Active cohorts') => Cohort::query()
                            ->whereIn('status', [CohortStatus::Open, CohortStatus::Full, CohortStatus::Running])->whereHas('course', $ofTrack)->count(),
                        __('Live classes, 7 days') => LiveSession::query()
                            ->where('status', LiveSessionStatus::Scheduled)->whereBetween('starts_at', [now(), now()->addDays(7)])
                            ->whereHas('cohort.course', $ofTrack)->count(),
                    ],
                ];
            })
            ->all();
    }
}
