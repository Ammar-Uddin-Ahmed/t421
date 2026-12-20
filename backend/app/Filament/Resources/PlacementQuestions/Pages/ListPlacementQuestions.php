<?php

namespace App\Filament\Resources\PlacementQuestions\Pages;

use App\Filament\Resources\PlacementQuestions\PlacementQuestionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlacementQuestions extends ListRecords
{
    protected static string $resource = PlacementQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
