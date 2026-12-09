<?php

namespace Database\Factories;

use App\Enums\AgeBand;
use App\Enums\UserRole;
use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChildProfile>
 */
class ChildProfileFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'guardian_id' => User::factory()->state(['role' => UserRole::Parent]),
            'nickname' => fake()->firstName(),
            'age_band' => fake()->randomElement(AgeBand::childValues()),
            'locale' => 'en',
        ];
    }
}
