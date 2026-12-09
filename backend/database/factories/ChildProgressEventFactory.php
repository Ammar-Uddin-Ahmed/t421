<?php

namespace Database\Factories;

use App\Models\ChildProfile;
use App\Models\ChildProgressEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ChildProgressEvent> */
class ChildProgressEventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'child_profile_id' => ChildProfile::factory(),
            'type' => ChildProgressEvent::TYPE_QURAN_READ,
            'surah' => 1, 'ayah_from' => 1, 'ayah_to' => 1,
            'occurred_at' => now(),
        ];
    }
}
