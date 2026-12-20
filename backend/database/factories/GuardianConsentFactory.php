<?php

namespace Database\Factories;

use App\Models\ChildProfile;
use App\Models\GuardianConsent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuardianConsent>
 */
class GuardianConsentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'child_profile_id' => ChildProfile::factory(),
            'guardian_id' => fn (array $attributes) => ChildProfile::find($attributes['child_profile_id'])->guardian_id,
            'policy_version' => config('lisan.consent.version'),
            'method' => 'email_verified_parent',
            'declarations' => ['guardian_declaration', 'special_category_notice'],
            'guardian_email_verified_at' => now(),
            'consented_at' => now(),
        ];
    }

    public function withdrawn(): static
    {
        return $this->state(fn () => ['withdrawn_at' => now()]);
    }
}
