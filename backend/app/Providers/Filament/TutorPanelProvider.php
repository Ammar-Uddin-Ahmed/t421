<?php

namespace App\Providers\Filament;

use App\Filament\Support\LisanPanel;
use App\Filament\Tutor\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class TutorPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return LisanPanel::configure($panel, 'tutor')
            ->id('tutor')
            ->path('tutor')
            ->brandName('Lisan · Tutor')
            ->discoverResources(in: app_path('Filament/Tutor/Resources'), for: 'App\Filament\Tutor\Resources')
            ->discoverPages(in: app_path('Filament/Tutor/Pages'), for: 'App\Filament\Tutor\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Tutor/Widgets'), for: 'App\Filament\Tutor\Widgets');
    }
}
