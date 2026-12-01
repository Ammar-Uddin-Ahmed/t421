<?php

namespace App\Filament\Tutor\Resources\LiveSessions\Pages;

use App\Filament\Support\LiveSessionActions;
use App\Filament\Tutor\Resources\LiveSessions\LiveSessionResource;
use Filament\Resources\Pages\EditRecord;

class EditLiveSession extends EditRecord
{
    protected static string $resource = LiveSessionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LiveSessionActions::join(),
            LiveSessionActions::start(),
            LiveSessionActions::end(),
            LiveSessionActions::reopen(),
        ];
    }
}
