<?php

namespace App\Filament\Resources\ScholarProfiles\Pages;

use App\Filament\Resources\ScholarProfiles\ScholarProfileResource;
use Filament\Resources\Pages\ListRecords;

class ListScholarProfiles extends ListRecords
{
    protected static string $resource = ScholarProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [ScholarProfileResource::registerAction()];
    }
}
