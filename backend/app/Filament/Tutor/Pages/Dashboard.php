<?php

namespace App\Filament\Tutor\Pages;

use App\Filament\Tutor\TutorScope;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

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

        return $greeting;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('Your cohorts, classes and learner activity this week.');
    }

    /** @return int|array<string, ?int> */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 3];
    }
}
