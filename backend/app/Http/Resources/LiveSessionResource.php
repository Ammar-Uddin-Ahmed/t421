<?php

namespace App\Http\Resources;

use App\Models\LiveSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LiveSession */
class LiveSessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'agenda' => $this->agenda,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->endsAt()->toIso8601String(),
            'duration_minutes' => $this->duration_minutes,
            'provider' => $this->provider,
            'status' => $this->status->value,
            'is_live' => $this->isLiveNow(),
            'is_joinable' => $this->isJoinable(),
            'recording_url' => $this->recording_url,
            'tutor' => $this->whenLoaded('tutor', fn () => $this->tutor ? ['id' => $this->tutor->id, 'name' => $this->tutor->name, 'initials' => $this->tutor->initials()] : null),
            'cohort' => $this->whenLoaded('cohort', fn () => [
                'id' => $this->cohort->id,
                'name' => $this->cohort->name,
                'course_title' => $this->cohort->course?->tr('title'),
                'track_code' => $this->cohort->course?->track?->code,
            ]),
        ];
    }
}
