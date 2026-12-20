<?php

namespace App\Filament\Pages;

use App\Filament\Support\LisanPanel;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Admin dashboard: KPI cards across the top, then a three-column grid of charts and tables.
 */
class Dashboard extends BaseDashboard
{
    public function getHeading(): string|Htmlable
    {
        return LisanPanel::twoTone(__('Two apps, one academy.'), __('Here is today.'));
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('Sales, learners and classes at a glance.');
    }

    /** @return array<string> The theme lets the KPI strip rise over the page band. */
    public function getPageClasses(): array
    {
        return ['lisan-dashboard'];
    }

    /** @return int|array<string, ?int> */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 3];
    }
}
