<?php

namespace Database\Factories;

use App\Models\ChildProfile;
use App\Models\ChildReadingPosition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ChildReadingPosition> */
class ChildReadingPositionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['child_profile_id' => ChildProfile::factory(), 'surah' => 1, 'ayah' => 1];
    }
}
