<?php

namespace App\Filament\Scholar\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;

/** F-094 scholar dashboard: what is waiting for this scholar, and how the board's review work is going. */
class Dashboard extends BaseDashboard
{
    public function getHeading(): string|Htmlable
    {
        $profile = auth()->user()?->scholarProfile;

        return __('As-salamu alaykum, :name', ['name' => $profile?->display_name ?? auth()->user()?->name]);
    }

    /** The greeting and the key figures share one band: the seal shows how much waits for this scholar. */
    public function getHeader(): ?View
    {
        return view('filament.scholar.dashboard-header', ['heading' => $this->getHeading(), 'subheading' => $this->getSubheading()]);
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
