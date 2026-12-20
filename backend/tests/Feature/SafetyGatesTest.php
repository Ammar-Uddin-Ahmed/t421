<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\EnrollmentStatus;
use App\Enums\LearnerType;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\LiveSessionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * Release gates enforced on the server (plan 20 gaps G-1 and G-2).
 * G-1: live video is off unless its flag is on, and a child account can never get a join link.
 * G-2: parent sign-up and child-profile creation are off unless their flag is on.
 */
class SafetyGatesTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    /** @return array{0: User, 1: Enrollment} */
    private function learner(?AgeBand $band = AgeBand::Adult, LearnerType $type = LearnerType::General): array
    {
        $cohort = $this->createCohort();
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => $band, 'learner_type' => $type]);
        $enrollment = Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);

        return [$user, $enrollment];
    }

    public function test_live_sessions_are_hidden_on_api_and_web_while_the_gate_is_off(): void
    {
        [$user, $enrollment] = $this->learner();
        $session = app(LiveSessionService::class)->schedule($enrollment->cohort, now()->addMinutes(5));

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/live-sessions')->assertNotFound();
        $this->actingAs($user, 'sanctum')->postJson("/api/v1/live-sessions/{$session->id}/join")->assertNotFound();
        $this->actingAs($user)->get("/live/{$session->id}/join")->assertNotFound();

        $this->actingAs($user)->get("/learn/{$enrollment->id}")->assertOk()->assertDontSee(route('live.join', $session), false);
        $this->assertDatabaseCount('session_attendances', 0);
    }

    public function test_an_adult_can_join_when_the_gate_is_on(): void
    {
        config(['lisan.features.live_sessions' => true]);
        [$user, $enrollment] = $this->learner();
        $session = app(LiveSessionService::class)->schedule($enrollment->cohort, now()->addMinutes(5));

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/live-sessions/{$session->id}/join")->assertOk();
    }

    /** @return array<string, array{0: AgeBand|null, 1: LearnerType}> */
    public static function childAccounts(): array
    {
        return [
            'band 3-5' => [AgeBand::Age3To5, LearnerType::General],
            'band 9-12' => [AgeBand::Age9To12, LearnerType::General],
            'band 16-17' => [AgeBand::Age16To17, LearnerType::General],
            'no band, child learner type' => [null, LearnerType::Child],
        ];
    }

    #[DataProvider('childAccounts')]
    public function test_a_child_account_can_never_join_even_with_the_gate_on(?AgeBand $band, LearnerType $type): void
    {
        config(['lisan.features.live_sessions' => true]);
        [$child, $enrollment] = $this->learner($band, $type);
        $session = app(LiveSessionService::class)->schedule($enrollment->cohort, now()->addMinutes(5));

        $this->actingAs($child, 'sanctum')->postJson("/api/v1/live-sessions/{$session->id}/join")->assertForbidden();
        $this->actingAs($child)->get("/live/{$session->id}/join")->assertForbidden();
        $this->actingAs($child, 'sanctum')->getJson('/api/v1/live-sessions')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('session_attendances', 0);
    }

    public function test_the_service_itself_refuses_a_child_whatever_the_caller_checked(): void
    {
        [$child, $enrollment] = $this->learner(AgeBand::Age6To8);
        $session = app(LiveSessionService::class)->schedule($enrollment->cohort, now()->addMinutes(5));

        $this->expectException(AuthorizationException::class);
        app(LiveSessionService::class)->joinUrlFor($session, $child);
    }

    public function test_parent_sign_up_and_child_creation_are_off_on_api_and_web(): void
    {
        $this->postJson('/api/v1/auth/register-parent', [
            'name' => 'Gate Parent', 'email' => 'gate.parent@example.test',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertNotFound();
        $this->get('/register/parent')->assertNotFound();
        $this->post('/register/parent', ['name' => 'Gate Parent', 'email' => 'gate.parent@example.test'])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'gate.parent@example.test']);

        $parent = User::factory()->parent()->create();
        $this->actingAs($parent, 'sanctum')->postJson('/api/v1/children', ['nickname' => 'Kid', 'age_band' => '6-8'])->assertNotFound();
        $this->actingAs($parent)->post('/parent/children', ['nickname' => 'Kid', 'age_band' => '6-8'])->assertNotFound();
        $this->assertDatabaseCount('child_profiles', 0);

        $this->actingAs($parent)->get('/parent')->assertOk()->assertSee(__('Adding children is paused while we finish parent verification.'));
    }

    public function test_no_page_links_to_parent_sign_up_while_the_gate_is_off(): void
    {
        config(['lisan.app_hosts' => ['quran' => ['quran.lisan.test'], 'pro' => ['pro.lisan.test']]]);

        foreach (['http://quran.lisan.test/', 'http://pro.lisan.test/', 'http://quran.lisan.test/login'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('/register/parent', false);
        }
    }
}
