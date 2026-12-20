<?php

namespace App\Filament\Resources\ContentSources\Pages;

use App\Filament\Resources\ContentSources\ContentSourceResource;
use Filament\Resources\Pages\ListRecords;

class ListContentSources extends ListRecords
{
    protected static string $resource = ContentSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [ContentSourceResource::proposeAction()];
    }
}
