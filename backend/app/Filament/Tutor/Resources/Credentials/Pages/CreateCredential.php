<?php

namespace App\Filament\Tutor\Resources\Credentials\Pages;

use App\Filament\Tutor\Resources\Credentials\CredentialResource;
use App\Filament\Tutor\TutorScope;
use App\Models\TutorCredential;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCredential extends CreateRecord
{
    protected static string $resource = CredentialResource::class;

    /**
     * Always for the signed-in tutor and always pending: only staff verify.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $credential = new TutorCredential($data);
        $credential->tutor_id = TutorScope::user()->id;
        $credential->save();

        return $credential;
    }
}
