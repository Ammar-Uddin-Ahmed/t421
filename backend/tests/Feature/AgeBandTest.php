<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Models\StudentProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AgeBandTest extends TestCase
{
    use RefreshDatabase;

    public function test_ages_map_to_bands(): void
    {
        $this->assertNull(AgeBand::fromAge(2));
        $this->assertSame(AgeBand::Age3To5, AgeBand::fromAge(3));
        $this->assertSame(AgeBand::Age6To8, AgeBand::fromAge(8));
        $this->assertSame(AgeBand::Age9To12, AgeBand::fromAge(12));
        $this->assertSame(AgeBand::Age13To15, AgeBand::fromAge(13));
        $this->assertSame(AgeBand::Age16To17, AgeBand::fromAge(17));
        $this->assertSame(AgeBand::Adult, AgeBand::fromAge(18));
        $this->assertSame(AgeBand::Age9To12, AgeBand::fromBirthDate(Carbon::parse('2016-06-01'), Carbon::parse('2026-12-09')));
    }

    public function test_child_bands_exclude_adult(): void
    {
        $this->assertNotContains('18+', AgeBand::childValues());
        $this->assertCount(5, AgeBand::childBands());
    }

    public function test_the_band_is_stored_and_cast_on_the_profile(): void
    {
        $user = User::factory()->create();
        $profile = StudentProfile::create(['user_id' => $user->id, 'age_band' => '9-12']);

        $this->assertSame(AgeBand::Age9To12, $profile->fresh()->age_band);
    }

    public function test_the_migration_backfills_the_band_and_keeps_the_old_date(): void
    {
        $user = User::factory()->create();
        $profile = StudentProfile::create(['user_id' => $user->id]);
        DB::table('student_profiles')->where('id', $profile->id)->update(['date_of_birth' => now()->subYears(10)->toDateString(), 'age_band' => null]);

        $migration = require database_path('migrations/2026_12_09_115409_add_age_band_to_student_profiles.php');
        $migration->down();
        $migration->up();

        $row = DB::table('student_profiles')->where('id', $profile->id)->first();
        $this->assertSame('9-12', $row->age_band);
        $this->assertNotNull($row->date_of_birth, 'the old date of birth must not be deleted');
    }
}
