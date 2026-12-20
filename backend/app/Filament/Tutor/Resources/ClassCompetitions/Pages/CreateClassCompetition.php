<?php

namespace App\Filament\Tutor\Resources\ClassCompetitions\Pages;

use App\Filament\Tutor\Resources\ClassCompetitions\ClassCompetitionResource;
use App\Filament\Tutor\TutorScope;
use App\Services\ClassCompetitionService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateClassCompetition extends CreateRecord
{
    protected static string $resource = ClassCompetitionResource::class;

    /**
     * Created through the service, which checks that every class belongs to the signed-in tutor.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ClassCompetitionService::class)->create(
            TutorScope::user(),
            $data['title'],
            (string) $data['starts_at'],
            (string) $data['ends_at'],
            array_map('intval', $data['cohorts']),
        );
    }
}
