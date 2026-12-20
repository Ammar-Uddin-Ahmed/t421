<?php

namespace App\Filament\Resources\ContentDraftRequests\Pages;

use App\Filament\Resources\ContentDraftRequests\ContentDraftRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListContentDraftRequests extends ListRecords
{
    protected static string $resource = ContentDraftRequestResource::class;
}
