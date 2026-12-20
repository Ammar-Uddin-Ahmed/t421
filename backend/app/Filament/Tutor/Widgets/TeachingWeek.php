<?php

namespace App\Filament\Tutor\Widgets;

use App\Enums\LiveSessionStatus;
use App\Filament\Tutor\Resources\LiveSessions\LiveSessionResource;
use App\Filament\Tutor\TutorScope;
use App\Models\LiveSession;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

/** This week's classes, day by day, in the tutor's own timezone. */
class TeachingWeek extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.tutor.widgets.teaching-week';

    /** @return list<array{date: Carbon, today: bool, classes: list<array{time: string, name: string, cohort: ?string, app: ?string}>}> */
    public function getDays(): array
    {
        $timezone = TutorScope::user()->timezone ?: config('app.timezone');
        $start = now($timezone)->startOfWeek();
        $sessions = TutorScope::liveSessions(LiveSession::query())
            ->with('cohort.course.track')
            ->where('status', '!=', LiveSessionStatus::Cancelled)
            ->whereBetween('starts_at', [$start->copy()->utc(), $start->copy()->endOfWeek()->utc()])
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (LiveSession $session): string => $session->starts_at->copy()->setTimezone($timezone)->toDateString());

        return collect(range(0, 6))->map(function (int $i) use ($start, $sessions, $timezone): array {
            $date = $start->copy()->addDays($i);

            return [
                'date' => $date,
                'today' => $date->isSameDay(now($timezone)),
                'classes' => $sessions->get($date->toDateString(), collect())->map(fn (LiveSession $session): array => [
                    'time' => $session->starts_at->copy()->setTimezone($timezone)->format('H:i'),
                    'name' => (string) ($session->cohort?->course?->tr('title') ?: $session->title),
                    'cohort' => $session->cohort?->name,
                    'app' => $session->cohort?->course?->track?->code,
                ])->values()->all(),
            ];
        })->all();
    }

    public function sessionsUrl(): string
    {
        return LiveSessionResource::getUrl('index');
    }
}
