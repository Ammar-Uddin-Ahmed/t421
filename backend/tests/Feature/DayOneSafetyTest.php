<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DayOneSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_child_age_band_learners_never_appear_on_the_leaderboard(): void
    {
        $me = User::factory()->create(['name' => 'Adult Me']);
        $me->studentProfile()->create(['total_points' => 50, 'age_band' => AgeBand::Adult, 'show_on_leaderboard' => true]);
        $unknown = User::factory()->create(['name' => 'Unknown Age']);
        $unknown->studentProfile()->create(['total_points' => 40, 'show_on_leaderboard' => true]);
        $child = User::factory()->create(['name' => 'Child Kid']);
        $child->studentProfile()->create(['total_points' => 900, 'age_band' => AgeBand::Age9To12, 'show_on_leaderboard' => true]);

        $names = collect($this->actingAs($me, 'sanctum')->getJson('/api/v1/leaderboard')->assertOk()->json('data.entries'))->pluck('name')->all();

        $this->assertCount(2, $names);
        $this->assertNotContains('Child K.', $names);
    }

    public function test_login_tokens_expire(): void
    {
        $this->assertGreaterThan(0, (int) config('sanctum.expiration'));
    }
}
