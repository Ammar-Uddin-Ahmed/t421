<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Models\ChildProfile;
use App\Models\GuardianConsent;
use App\Models\HifzSurah;
use App\Models\User;
use App\Support\Sm2Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SeedsQuranStudy;
use Tests\TestCase;

/** Memorisation tracker and tests (F-019, F-021): per-surah strength, spaced revision, and parent visibility. */
class HifzTest extends TestCase
{
    use RefreshDatabase;
    use SeedsQuranStudy;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.quran_reader' => true, 'lisan.features.hifz_tools' => true]);
        $this->seedFakeQuran();
    }

    private function learner(AgeBand $band = AgeBand::Adult): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => $band]);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_a_learner_tracks_a_surah_and_strength_decays_after_the_due_day(): void
    {
        $this->learner();

        $this->putJson('/api/v1/me/hifz/surahs/2', ['memorised_to' => 4])->assertOk()
            ->assertJsonPath('data.totals.surahs', 1)->assertJsonPath('data.totals.ayat', 4)
            ->assertJsonPath('data.surahs.0.ayah_count', 5)->assertJsonPath('data.surahs.0.strength', 100);
        $this->putJson('/api/v1/me/hifz/surahs/2', ['memorised_to' => 6])->assertUnprocessable();

        $this->travel(1)->days();
        $this->getJson('/api/v1/me/hifz')->assertJsonPath('data.surahs.0.strength', 90)->assertJsonPath('data.surahs.0.is_due', true)->assertJsonPath('data.totals.due', 1);
        $this->travel(3)->days();
        $this->assertLessThan(70, $this->getJson('/api/v1/me/hifz')->json('data.surahs.0.strength'));

        $this->putJson('/api/v1/me/hifz/surahs/2', ['memorised_to' => 0])->assertOk()->assertJsonPath('data.totals.surahs', 0);
    }

    public function test_a_revision_uses_the_review_queue_schedule(): void
    {
        $user = $this->learner();
        $this->travelTo(now($user->timezone)->setTime(12, 0));
        $this->putJson('/api/v1/me/hifz/surahs/1', ['memorised_to' => 3]);

        $this->postJson('/api/v1/me/hifz/attempts', ['mode' => 'review', 'surah' => 1, 'grade' => 'good'])->assertCreated();
        $this->postJson('/api/v1/me/hifz/attempts', ['mode' => 'review', 'surah' => 1, 'grade' => 'good'])->assertCreated()
            ->assertJsonPath('data.due_on', now($user->timezone)->addDays(3)->toDateString());

        $row = HifzSurah::query()->sole();
        $this->assertSame(Sm2Schedule::next(2.5, 1, 1, 0, 'good'), ['ease' => $row->ease, 'interval_days' => $row->interval_days, 'repetitions' => $row->repetitions, 'lapses' => $row->lapses]);

        $this->postJson('/api/v1/me/hifz/attempts', ['mode' => 'review', 'surah' => 1, 'grade' => 'again'])->assertCreated()->assertJsonPath('data.stars', 1);
        $this->assertSame(1, HifzSurah::query()->sole()->lapses);
        $this->postJson('/api/v1/me/hifz/attempts', ['mode' => 'review', 'surah' => 2, 'grade' => 'good'])->assertUnprocessable();
    }

    public function test_hidden_verse_and_random_start_tests_stay_inside_the_memorised_part(): void
    {
        $this->learner();
        $this->putJson('/api/v1/me/hifz/surahs/2', ['memorised_to' => 3]);

        for ($i = 0; $i < 10; $i++) {
            $hidden = $this->getJson('/api/v1/me/hifz/test?mode=hidden&surah=2')->assertOk()->json('data');
            $this->assertLessThanOrEqual(3, $hidden['ayah']);
            $this->assertSame("test ayah 2:{$hidden['ayah']}", $hidden['answer'][0]['text']);
            $this->assertSame($hidden['ayah'] > 1 ? 'test ayah 2:'.($hidden['ayah'] - 1) : null, $hidden['prompt']);

            $start = $this->getJson('/api/v1/me/hifz/test?mode=random_start')->assertOk()->json('data');
            $this->assertSame("test ayah 2:{$start['ayah']}", $start['prompt']);
            $this->assertTrue(collect($start['answer'])->every(fn (array $a): bool => $a['ayah'] > $start['ayah'] && $a['ayah'] <= 3));
        }

        $this->postJson('/api/v1/me/hifz/attempts', ['mode' => 'hidden', 'surah' => 2, 'ayah' => 2, 'grade' => 'again'])->assertCreated();
        $this->postJson('/api/v1/me/hifz/attempts', ['mode' => 'hidden', 'surah' => 2, 'ayah' => 5, 'grade' => 'good'])->assertUnprocessable();
        $this->getJson('/api/v1/me/hifz')->assertJsonPath('data.surahs.0.weak_ayat', [2]);
        $this->getJson('/api/v1/me/hifz/test?mode=hidden&surah=1')->assertUnprocessable();
    }

    public function test_a_child_account_gets_stars_and_its_own_tracker(): void
    {
        $this->learner(AgeBand::Age9To12);
        $this->putJson('/api/v1/me/hifz/surahs/1', ['memorised_to' => 2])->assertOk();
        $this->postJson('/api/v1/me/hifz/attempts', ['mode' => 'hidden', 'surah' => 1, 'ayah' => 1, 'grade' => 'hard'])->assertCreated()->assertJsonPath('data.stars', 2);
    }

    public function test_the_guardian_sees_and_runs_a_child_profiles_tracker_with_consent_and_no_one_else_can(): void
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        Sanctum::actingAs($parent);

        $this->putJson("/api/v1/children/{$child->id}/hifz/surahs/1", ['memorised_to' => 3])->assertForbidden()->assertJsonPath('code', 'consent_required');
        GuardianConsent::factory()->create(['child_profile_id' => $child->id]);
        $this->putJson("/api/v1/children/{$child->id}/hifz/surahs/1", ['memorised_to' => 3])->assertOk()->assertJsonPath('data.totals.ayat', 3);
        $this->postJson("/api/v1/children/{$child->id}/hifz/attempts", ['mode' => 'random_start', 'surah' => 1, 'ayah' => 1, 'grade' => 'easy'])->assertCreated()->assertJsonPath('data.stars', 3);
        $this->getJson("/api/v1/children/{$child->id}/hifz/test?mode=hidden")->assertOk()->assertJsonPath('data.surah', 1);
        $this->getJson("/api/v1/children/{$child->id}/hifz")->assertOk()->assertJsonPath('data.surahs.0.surah', 1);
        // The parent's own tracker is separate from the child's.
        $this->getJson('/api/v1/me/hifz')->assertOk()->assertJsonPath('data.totals.surahs', 0);

        Sanctum::actingAs(User::factory()->parent()->create());
        $this->getJson("/api/v1/children/{$child->id}/hifz")->assertForbidden();
        $this->putJson("/api/v1/children/{$child->id}/hifz/surahs/1", ['memorised_to' => 1])->assertForbidden();
    }

    public function test_every_hifz_route_is_hidden_while_its_flag_is_off(): void
    {
        config(['lisan.features.hifz_tools' => false]);
        $this->learner();

        $this->getJson('/api/v1/me/hifz')->assertNotFound();
        $this->putJson('/api/v1/me/hifz/surahs/1', ['memorised_to' => 1])->assertNotFound();
        $this->getJson('/api/v1/me/hifz/test?mode=hidden')->assertNotFound();
        $this->postJson('/api/v1/me/hifz/attempts', ['mode' => 'review', 'surah' => 1, 'grade' => 'good'])->assertNotFound();
        $this->assertDatabaseCount('hifz_surahs', 0);
    }
}
