<?php

namespace App\Filament\Resources\LiveSessions\Pages;

use App\Filament\Resources\LiveSessions\LiveSessionResource;
use App\Models\Cohort;
use App\Services\LiveSessionService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CreateLiveSession extends CreateRecord
{
    protected static string $resource = LiveSessionResource::class;

    /**
     * Sessions are scheduled through LiveSessionService so the video room is provisioned.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $session = app(LiveSessionService::class)->schedule(
            Cohort::query()->findOrFail($data['cohort_id']),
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
