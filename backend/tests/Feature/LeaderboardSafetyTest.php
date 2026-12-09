<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\EnrollmentStatus;
use App\Enums\LearnerType;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** F-081: opt-in listing, no child ever listed or shown a leaderboard, and one leaderboard per app. */
class LeaderboardSafetyTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private function learner(string $name, int $points, array $profile = [], ?string $track = null): User
    {
        $user = User::factory()->student()->create(['name' => $name]);
        $user->studentProfile()->create(['total_points' => $points, 'show_on_leaderboard' => true, ...$profile]);
        if ($track) {
            $cohort = $this->createCohort($track);
            Enrollment::create(['user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id, 'status' => EnrollmentStatus::Active, 'enrolled_at' => now()]);
        }

        return $user;
    }

    /** @return list<string> */
    private function names(User $viewer, string $host = 'localhost'): array
    {
        return collect($this->actingAs($viewer, 'sanctum')->getJson("http://{$host}/api/v1/leaderboard")->assertOk()->json('data.entries'))->pluck('name')->all();
    }

    public function test_a_new_profile_is_not_listed_until_the_learner_opts_in(): void
    {
        $user = User::factory()->student()->create();
        $profile = $user->studentProfile()->create(['total_points' => 300]);

        $this->assertFalse(StudentProfile::query()->findOrFail($profile->id)->show_on_leaderboard);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/leaderboard')->assertJsonCount(0, 'data.entries')->assertJsonPath('data.opted_in', false);
    }

    public function test_children_by_band_or_by_learner_type_are_never_listed(): void
    {
        $adult = $this->learner('Adult Person', 10, ['age_band' => AgeBand::Adult]);
        $this->learner('Band Child', 900, ['age_band' => AgeBand::Age13To15]);
        $this->learner('Type Child', 800, ['learner_type' => LearnerType::Child]);

        $this->assertSame(['Adult P.'], $this->names($adult));
    }

    public function test_a_child_account_gets_no_leaderboard_on_api_or_web(): void
    {
        $this->learner('Adult Person', 10);
        $child = $this->learner('Young One', 5, ['age_band' => AgeBand::Age9To12]);

        $this->actingAs($child, 'sanctum')->getJson('/api/v1/leaderboard')
            ->assertJsonCount(0, 'data.entries')
            ->assertJsonPath('data.available', false);
        $this->actingAs($child)->get('/leaderboard')->assertOk()
            ->assertSee(__('The leaderboard is for adult learners. Keep learning: your points and level still grow.'))
            ->assertDontSee('Adult P.');
    }

    public function test_each_app_ranks_only_its_own_learners(): void
    {
        config(['lisan.app_hosts' => ['quran' => ['quran.lisan.test'], 'pro' => ['pro.lisan.test']]]);
        $quranLearner = $this->learner('Quran Learner', 50, [], 'quran');
        $this->learner('Pro Learner', 70, [], 'pro');

        $this->assertSame(['Quran L.'], $this->names($quranLearner, 'quran.lisan.test'));
        $this->assertSame(['Pro L.'], $this->names($quranLearner, 'pro.lisan.test'));
        $this->assertSame(['Pro L.', 'Quran L.'], $this->names($quranLearner, 'localhost'));
    }

    public function test_an_unlisted_adult_is_told_how_to_opt_in_in_both_languages(): void
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['total_points' => 5]);

        $this->actingAs($user)->get('/leaderboard?lang=en')->assertSee(__('You are not listed. Only learners who choose to appear are shown.'));
        $this->actingAs($user)->get('/leaderboard?lang=ar')->assertSee('dir="rtl"', false)->assertSee('أنت غير مُدرَج');
    }
}
