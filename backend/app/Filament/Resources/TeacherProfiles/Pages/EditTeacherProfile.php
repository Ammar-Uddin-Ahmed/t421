<?php

namespace App\Filament\Resources\TeacherProfiles\Pages;

use App\Filament\Resources\TeacherProfiles\TeacherProfileResource;
use Filament\Resources\Pages\EditRecord;

class EditTeacherProfile extends EditRecord
{
    protected static string $resource = TeacherProfileResource::class;

    public function getTitle(): string
    {
        return __('Teacher').': '.$this->getRecord()->user?->name;
    }

    protected function getHeaderActions(): array
    {
        return TeacherProfileResource::statusActions();
    }
}
