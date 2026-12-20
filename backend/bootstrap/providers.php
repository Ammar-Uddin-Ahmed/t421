<?php

use App\Providers\AiServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\ScholarPanelProvider;
use App\Providers\Filament\TutorPanelProvider;
use App\Providers\SpeechServiceProvider;

return [
    AppServiceProvider::class,
    AiServiceProvider::class,
    AdminPanelProvider::class,
    TutorPanelProvider::class,
    ScholarPanelProvider::class,
    SpeechServiceProvider::class,
];
