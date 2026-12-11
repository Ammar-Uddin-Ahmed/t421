<?php

namespace App\Filament\Resources\TeacherRatings\Pages;

use App\Filament\Resources\TeacherRatings\TeacherRatingResource;
use App\Filament\Resources\TeacherRatings\Widgets\TeacherAverages;
use Filament\Resources\Pages\ListRecords;

class ListTeacherRatings extends ListRecords
{
    protected static string $resource = TeacherRatingResource::class;

    protected function getHeaderWidgets(): array
    {
        return [TeacherAverages::class];
    }
}
