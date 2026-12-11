<?php

namespace App\Filament\Tutor\Resources\ClassCompetitions\Pages;

use App\Filament\Tutor\Resources\ClassCompetitions\ClassCompetitionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClassCompetitions extends ListRecords
{
    protected static string $resource = ClassCompetitionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
