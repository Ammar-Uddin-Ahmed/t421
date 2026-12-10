<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Base32 test secret for factory staff; never used outside tests. */
    public const TEST_MFA_SECRET = 'JBSWY3DPEHPK3PXP';

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function student(): static
    {
        return $this->state(fn (array $attributes) => ['role' => UserRole::Student]);
    }

    public function parent(): static
    {
        return $this->state(fn (array $attributes) => ['role' => UserRole::Parent]);
    }

    /** Staff have MFA (owner decision D-2): factory staff come with an authenticator secret; withoutMfa() removes it. */
    public function tutor(): static
    {
        return $this->state(fn (array $attributes) => ['role' => UserRole::Tutor, 'app_authentication_secret' => self::TEST_MFA_SECRET])
            // F-062: factory tutors are verified so they can be given groups; unverifiedTutor() makes one that is not.
            ->afterCreating(fn (User $user) => $user->tutorProfile()->firstOrCreate([], ['verification_status' => 'verified', 'verified_at' => now(), 'verification_note' => 'TEST']));
    }

    /** A tutor whose credentials have not been checked yet (F-062). */
    public function unverifiedTutor(): static
    {
        return $this->state(fn (array $attributes) => ['role' => UserRole::Tutor, 'app_authentication_secret' => self::TEST_MFA_SECRET])
            ->afterCreating(fn (User $user) => $user->tutorProfile()->firstOrCreate([]));
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => ['role' => UserRole::Admin, 'app_authentication_secret' => self::TEST_MFA_SECRET]);
    }

    public function withoutMfa(): static
    {
        return $this->state(fn (array $attributes) => ['app_authentication_secret' => null, 'has_email_authentication' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
