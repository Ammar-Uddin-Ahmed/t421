<?php

namespace App\Filament\Scholar\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/** F-094 scholar dashboard: what is waiting for this scholar, and how the board's review work is going. */
class Dashboard extends BaseDashboard
{
    public function getHeading(): string|Htmlable
    {
        $profile = auth()->user()?->scholarProfile;

        return __('As-salamu alaykum, :name', ['name' => $profile?->display_name ?? auth()->user()?->name]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('Content waiting for your review, questions from learners and error reports.');
    }

    /** @return int|array<string, ?int> */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 2];
    }
}
