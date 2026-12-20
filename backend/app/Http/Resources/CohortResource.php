<?php

namespace App\Http\Resources;

use App\Models\Cohort;
use App\Services\CredentialService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Cohort */
class CohortResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'weekly_day' => $this->weekly_day,
            'weekly_day_name' => $this->weekdayName(),
            'weekly_time' => substr((string) $this->weekly_time, 0, 5),
            'timezone' => $this->timezone,
            'schedule_label' => $this->scheduleLabel(),
            'session_minutes' => $this->session_minutes,
            'capacity' => $this->capacity,
            'seats_left' => $this->seatsLeft(),
            'group' => $this->audience?->value,
            'group_label' => $this->audience?->label(),
            'status' => $this->status->value,
            'is_enrollable' => $this->isEnrollable(),
            'tutor' => $this->whenLoaded('tutor', fn () => $this->tutor ? [
                'id' => $this->tutor->id,
                'name' => $this->tutor->name,
                'initials' => $this->tutor->initials(),
                'headline' => $this->tutor->tutorProfile?->tr('headline'),
                'verified' => app(CredentialService::class)->isVerified($this->tutor),
            ] : null),
            'course' => new CourseResource($this->whenLoaded('course')),
        ];
    }
}
