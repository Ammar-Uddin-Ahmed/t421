<?php

namespace App\Filament\Tutor\Widgets;

use App\Enums\LiveSessionStatus;
use App\Filament\Support\LiveSessionActions;
use App\Filament\Tutor\TutorScope;
use App\Models\LiveSession;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;
use Livewire\Attributes\Computed;

/**
 * The tutor's live class, or else the next scheduled one, shown in the dashboard band with the same start and join actions
 * as the sessions list. Placed by the dashboard header, so it is not discovered as a grid widget.
 */
class NextClass extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions, InteractsWithSchemas;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected string $view = 'filament.tutor.widgets.next-class';

    #[Computed]
    public function nextSession(): ?LiveSession
    {
        $sessions = TutorScope::liveSessions(LiveSession::query())->with('cohort.course.track')->orderBy('starts_at');

        return (clone $sessions)->where('status', LiveSessionStatus::Live)->first()
            ?? $sessions->where('status', LiveSessionStatus::Scheduled)->where('starts_at', '>=', now()->subHours(2))->first();
    }

    public function startAction(): Action
    {
        return LiveSessionActions::start()
            ->label(__('Start class'))
            ->color('primary')
            ->record(fn (): ?LiveSession => $this->nextSession)
            ->after(function (): void {
                unset($this->nextSession);
            });
    }

    public function joinAction(): Action
    {
        return LiveSessionActions::join()->record(fn (): ?LiveSession => $this->nextSession);
    }

    /** "Today 19:00", "Tomorrow 10:00" or "Sat 19 Dec 11:00", in the tutor's own timezone. */
    public function when(LiveSession $session): string
    {
        $timezone = TutorScope::user()->timezone ?: config('app.timezone');
        $at = $session->starts_at->copy()->setTimezone($timezone);

        return match (true) {
            $at->isSameDay(now($timezone)) => __('Today :time', ['time' => $at->format('H:i')]),
            $at->isSameDay(now($timezone)->addDay()) => __('Tomorrow :time', ['time' => $at->format('H:i')]),
            default => $at->translatedFormat('D j M H:i'),
        };
    }
}
