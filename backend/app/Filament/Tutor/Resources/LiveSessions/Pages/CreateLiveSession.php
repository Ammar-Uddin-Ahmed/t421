<?php

namespace App\Filament\Tutor\Resources\LiveSessions\Pages;

use App\Filament\Tutor\Resources\LiveSessions\LiveSessionResource;
use App\Filament\Tutor\TutorScope;
use App\Services\LiveSessionService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CreateLiveSession extends CreateRecord
{
    protected static string $resource = LiveSessionResource::class;

    /**
     * Schedules the session via LiveSessionService for one of the tutor's own cohorts.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $cohort = TutorScope::cohortQuery()->findOrFail($data['cohort_id']);

        $session = app(LiveSessionService::class)->schedule(
            $cohort,
            Carbon::parse($data['starts_at']),
            $data['title'] ?? null,
            isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
        );

        if (filled($data['agenda'] ?? null)) {
            $session->update(['agenda' => $data['agenda']]);
        }

        return $session;
    }
}
