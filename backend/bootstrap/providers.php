<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\ScholarPanelProvider;
use App\Providers\Filament\TutorPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    TutorPanelProvider::class,
    ScholarPanelProvider::class,
];
