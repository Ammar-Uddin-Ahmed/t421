<?php

namespace App\Providers\Filament;

use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\LisanPanel;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return LisanPanel::configure($panel)
            ->default()
            ->id('admin')
            ->path('admin')
            ->navigationGroups(AdminNavigationGroup::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets');
    }
}
