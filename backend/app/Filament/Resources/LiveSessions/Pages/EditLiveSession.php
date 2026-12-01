<?php

namespace App\Filament\Resources\LiveSessions\Pages;

use App\Filament\Resources\LiveSessions\LiveSessionResource;
use App\Filament\Support\LiveSessionActions;
use Filament\Actions\DeleteAction;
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
            DeleteAction::make(),
        ];
    }
}
