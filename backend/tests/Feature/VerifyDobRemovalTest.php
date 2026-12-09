<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Rehearsal of the date-of-birth removal runbook on the in-memory test database (never a real environment):
 * snapshot, drop with the pending migration, compare; and that the snapshot holds no personal data.
 */
class VerifyDobRemovalTest extends TestCase
{
    use RefreshDatabase;

    private string $snapshot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->snapshot = tempnam(sys_get_temp_dir(), 'dob').'.json';
    }

    protected function tearDown(): void
    {
        @unlink($this->snapshot);
        parent::tearDown();
    }

    private function pendingMigration(): object
    {
        return require database_path('migrations-pending/2026_12_09_200000_drop_date_of_birth_from_student_profiles.php');
    }

    public function test_the_runbook_snapshot_drop_and_compare_pass_and_rollback_gives_an_empty_column(): void
    {
        User::factory()->create()->studentProfile()->create(['date_of_birth' => '2001-03-04', 'age_band' => AgeBand::Adult]);
        User::factory()->create()->studentProfile()->create(['age_band' => AgeBand::Age9To12]);

        $this->artisan('lisan:check-age-bands')->assertSuccessful();
        $this->artisan('lisan:verify-dob-removal', ['--snapshot' => $this->snapshot])->assertSuccessful();
        $this->assertStringNotContainsString('2001-03-04', (string) file_get_contents($this->snapshot));

        $migration = $this->pendingMigration();
        $migration->up();
        $this->artisan('lisan:verify-dob-removal', ['--compare' => $this->snapshot])->assertSuccessful();

        $migration->down();
        $this->assertTrue(Schema::hasColumn('student_profiles', 'date_of_birth'));
        $this->assertSame(0, DB::table('student_profiles')->whereNotNull('date_of_birth')->count(), 'down() brings back an empty column: the backup is the only real rollback');
    }

    public function test_compare_fails_while_the_column_still_exists_or_counts_change(): void
    {
        User::factory()->create()->studentProfile()->create(['age_band' => AgeBand::Adult]);
        $this->artisan('lisan:verify-dob-removal', ['--snapshot' => $this->snapshot])->assertSuccessful();

        $this->artisan('lisan:verify-dob-removal', ['--compare' => $this->snapshot])->expectsOutputToContain('date_of_birth column still exists')->assertFailed();

        $this->pendingMigration()->up();
        User::factory()->create()->studentProfile()->create(['age_band' => AgeBand::Adult]);
        $this->artisan('lisan:verify-dob-removal', ['--compare' => $this->snapshot])->expectsOutputToContain('profile count changed')->assertFailed();
    }
}
