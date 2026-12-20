<?php

namespace App\Filament\Tutor\Resources\Assignments\Pages;

use App\Filament\Tutor\Resources\Assignments\AssignmentResource;
use App\Filament\Tutor\TutorScope;
use Filament\Resources\Pages\CreateRecord;

class CreateAssignment extends CreateRecord
{
    protected static string $resource = AssignmentResource::class;

    /**
     * Only for one of the tutor's own cohorts; the author is always the signed-in tutor.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        TutorScope::cohortQuery()->findOrFail($data['cohort_id']);

        return [...$data, 'created_by' => TutorScope::user()->id];
    }
}
