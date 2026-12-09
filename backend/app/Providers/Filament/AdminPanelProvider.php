<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\LisanPanel;
use Filament\Navigation\NavigationGroup;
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
            // Labels are closures so they are translated per request (the enum form resolves them once, at boot, in English).
            ->navigationGroups(collect(AdminNavigationGroup::cases())->mapWithKeys(fn (AdminNavigationGroup $group): array => [
                $group->name => NavigationGroup::make()->label(fn (): string => $group->getLabel()),
            ])->all())
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets');
    }
}
