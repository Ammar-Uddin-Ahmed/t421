<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'country' => $this->country,
            'timezone' => $this->timezone,
            'initials' => $this->initials(),
            // Child account (age band or learner type): apps hide child-unsafe features; the server enforces them too.
            'is_minor' => $this->isMinor(),
            'profile' => $this->whenLoaded('studentProfile', fn () => $this->studentProfile ? [
                'learner_type' => $this->studentProfile->learner_type?->value,
                'preferred_track_id' => $this->studentProfile->preferred_track_id,
                'arabic_level' => $this->studentProfile->arabic_level,
                'dialect_id' => $this->studentProfile->dialect_id,
                'show_on_leaderboard' => $this->studentProfile->show_on_leaderboard,
                'company_name' => $this->studentProfile->company_name,
                'institute_name' => $this->studentProfile->institute_name,
                'quiet_mode' => $this->studentProfile->quiet_mode,
                'grace_days_enabled' => $this->studentProfile->grace_days_enabled,
                'teacher_gender_preference' => $this->studentProfile->teacher_gender_preference,
                'daily_goal' => $this->studentProfile->daily_goal,
                'show_transliteration' => $this->studentProfile->show_transliteration ?? true,
                'show_tashkeel' => $this->studentProfile->show_tashkeel ?? true,
                'gender' => $this->studentProfile->gender?->value,
            ] : null),
        ];
    }
}
