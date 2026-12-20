<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CheckAgeBandsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_passes_when_every_date_of_birth_has_an_age_band(): void
    {
        User::factory()->create()->studentProfile()->create(['date_of_birth' => '2000-01-01', 'age_band' => AgeBand::Adult]);
        User::factory()->create()->studentProfile()->create([]);

        $this->artisan('lisan:check-age-bands')->assertSuccessful();
    }

    public function test_fails_and_names_rows_missing_an_age_band(): void
    {
        $profile = User::factory()->create()->studentProfile()->create(['date_of_birth' => '2025-06-01']);

        $this->artisan('lisan:check-age-bands')->expectsOutputToContain("ids: {$profile->id}")->assertFailed();
    }

    public function test_the_drop_migration_is_not_in_the_migrate_path(): void
    {
        $this->assertTrue(Schema::hasColumn('student_profiles', 'date_of_birth'));
        $this->assertSame([], glob(database_path('migrations/*drop_date_of_birth*')));
        $this->assertCount(1, glob(database_path('migrations-pending/*drop_date_of_birth*')));
    }
}
