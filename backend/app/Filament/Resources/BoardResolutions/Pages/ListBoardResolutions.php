<?php

namespace App\Filament\Resources\BoardResolutions\Pages;

use App\Filament\Resources\BoardResolutions\BoardResolutionResource;
use Filament\Resources\Pages\ListRecords;

class ListBoardResolutions extends ListRecords
{
    protected static string $resource = BoardResolutionResource::class;

    protected function getHeaderActions(): array
    {
        return [BoardResolutionResource::recordAction()];
    }
}
