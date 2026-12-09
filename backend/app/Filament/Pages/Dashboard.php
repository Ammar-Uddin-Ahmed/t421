<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Admin dashboard: KPI cards across the top, then a three-column grid of charts and tables.
 */
class Dashboard extends BaseDashboard
{
    public function getSubheading(): string|Htmlable|null
    {
        return __('Sales, learners and classes at a glance.');
    }

    /** @return int|array<string, ?int> */
    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 3];
    }
}
