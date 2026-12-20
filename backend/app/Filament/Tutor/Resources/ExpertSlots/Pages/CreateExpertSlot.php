<?php

namespace App\Filament\Tutor\Resources\ExpertSlots\Pages;

use App\Filament\Tutor\Resources\ExpertSlots\ExpertSlotResource;
use App\Filament\Tutor\TutorScope;
use App\Services\ExpertBookingService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CreateExpertSlot extends CreateRecord
{
    protected static string $resource = ExpertSlotResource::class;

    /**
     * Offered through the service, which checks the time, the length and clashes with the teacher's other times.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ExpertBookingService::class)->offer(
            TutorScope::user(),
            Carbon::parse($data['starts_at']),
            (int) $data['duration_minutes'],
            $data['app'] ?: null,
            (int) ($data['weeks'] ?? 1),
        )[0];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
