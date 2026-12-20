<?php

namespace App\Providers\Filament;

use App\Filament\Scholar\Pages\Dashboard;
use App\Filament\Scholar\Pages\QaidaReviews;
use App\Filament\Support\LisanPanel;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * Scholar portal (F-109): review queue, content reports and learners' questions. Only verified scholars can enter
 * (User::canAccessPanel), sign-in needs MFA like every staff role (D-2), and the portal holds no content of its own.
 */
class ScholarPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return LisanPanel::configure($panel, 'scholar')
            ->id('scholar')
            ->path('scholar')
            ->brandName('Lisan · Scholar')
            ->discoverResources(in: app_path('Filament/Scholar/Resources'), for: 'App\Filament\Scholar\Resources')
            ->pages([Dashboard::class, QaidaReviews::class])
            ->discoverWidgets(in: app_path('Filament/Scholar/Widgets'), for: 'App\Filament\Scholar\Widgets');
    }
}
