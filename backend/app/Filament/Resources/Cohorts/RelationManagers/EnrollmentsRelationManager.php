<?php

namespace App\Filament\Resources\Cohorts\RelationManagers;

use App\Filament\Resources\Enrollments\EnrollmentResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    protected static ?string $relatedResource = EnrollmentResource::class;

    public function table(Table $table): Table
    {
        return $table;
    }
}
