<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Resources\Cohorts\CohortResource;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class CohortsRelationManager extends RelationManager
{
    protected static string $relationship = 'cohorts';

    protected static ?string $relatedResource = CohortResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
