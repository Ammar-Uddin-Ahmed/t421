<?php

namespace App\Filament\Tutor\Pages;

use App\Enums\LiveSessionStatus;
use App\Filament\Support\LisanPanel;
use App\Filament\Tutor\TutorScope;
use App\Models\LiveSession;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tutor dashboard with a time-of-day greeting in the tutor's own timezone.
 */
class Dashboard extends BaseDashboard
{
    public function getHeading(): string|Htmlable
    {
        $user = TutorScope::user();
        $firstName = (string) strtok(trim($user->name), ' ');
        $hour = now($user->timezone ?: config('app.timezone'))->hour;

        $greeting = match (true) {
            $hour < 12 => __('Good morning, :name', ['name' => $firstName]),
            $hour < 17 => __('Good afternoon, :name', ['name' => $firstName]),
            default => __('Good evening, :name', ['name' => $firstName]),
        };

        $timezone = $user->timezone ?: config('app.timezone');
        $left = TutorScope::liveSessions(LiveSession::query())
            ->where(fn (Builder $query) => $query
                ->where('status', LiveSessionStatus::Live)
                ->orWhere(fn (Builder $scheduled) => $scheduled
                    ->where('status', LiveSessionStatus::Scheduled)
                    ->whereBetween('starts_at', [now(), now($timezone)->endOfDay()->utc()])))
            ->count();

        return LisanPanel::twoTone($greeting.'.', match ($left) {
            0 => __('No more classes today.'),
            1 => __('One more class today.'),
            default => __(':count more classes today.', ['count' => $left]),
        });
    }

    /** The greeting band also holds the next class, with its start and join buttons. */
    public function getHeader(): ?View
    {
        return view('filament.tutor.dashboard-header', ['heading' => $this->getHeading(), 'subheading' => $this->getSubheading()]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('Your cohorts, classes and learner activity this week.');
    }

    /** @return array<string> The theme lets the KPI strip rise over the page band. */
    public function getPageClasses(): array
    {
        return ['lisan-dashboard'];
    }

    /** @return int|array<string, ?int> */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 2];
    }
}
