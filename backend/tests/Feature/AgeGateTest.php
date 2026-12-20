<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\LearnerType;
use App\Models\Track;
use App\Models\User;
use App\Services\AgeGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * D-5 interim age check at learner self sign-up: neutral question, band stored (never the age), under the cut-off
 * routed to the parent flow and locked so the answer cannot be changed straight away.
 */
class AgeGateTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private function payload(int $age, string $email = 'new.learner@example.test'): array
    {
        $trackId = Track::query()->value('id') ?? $this->createCohort()->course->track_id;

        return [
            'name' => 'New Learner', 'email' => $email, 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
            'age' => $age, 'learner_type' => 'general', 'preferred_track_id' => $trackId,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_the_question_is_neutral_and_only_the_band_is_stored(): void
    {
        $page = $this->get('/register')->assertOk()->getContent();
        $this->assertStringContainsString('How old are you?', $page);
        foreach (['18+', 'under 18', '18 or older', 'over 18', 'adults only', 'minimum age'] as $hint) {
            $this->assertStringNotContainsStringIgnoringCase($hint, $page, 'the page must not hint at the cut-off');
        }

        $this->post('/register', $this->payload(34))->assertRedirect();

        $profile = User::where('email', 'new.learner@example.test')->firstOrFail()->studentProfile;
        $this->assertSame(AgeBand::Adult, $profile->age_band);
        $this->assertNull($profile->date_of_birth);
        $this->assertDatabaseMissing('student_profiles', ['age_band' => '34']);
    }

    public function test_an_answer_under_the_cut_off_creates_no_account_and_routes_to_parents(): void
    {
        $this->post('/register', $this->payload(12))->assertRedirect(route('register.ask-a-parent'))->assertCookie(AgeGate::COOKIE);
        $this->assertDatabaseMissing('users', ['email' => 'new.learner@example.test']);

        $this->get(route('register.ask-a-parent'))->assertOk()->assertSee('Ask a parent to set up Lisan')->assertDontSee('under 18')->assertDontSee('18 or older');
    }

    public function test_the_answer_cannot_be_changed_straight_away_on_web_or_api(): void
    {
        $this->post('/register', $this->payload(15))->assertRedirect(route('register.ask-a-parent'));

        // Same network, new browser (no cookie): still locked.
        $this->get('/register')->assertRedirect(route('register.ask-a-parent'));
        $this->post('/register', $this->payload(30))->assertRedirect(route('register.ask-a-parent'));
        $this->postJson('/api/v1/auth/register', $this->payload(30))->assertForbidden()->assertJsonPath('code', 'parent_required');
        $this->assertDatabaseMissing('users', ['email' => 'new.learner@example.test']);

        $this->travel((int) config('lisan.age_gate.lock_hours') + 1)->hours();
        $this->post('/register', $this->payload(30))->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'new.learner@example.test']);
    }

    public function test_the_api_routes_under_age_learners_to_the_parent_flow(): void
    {
        $this->postJson('/api/v1/auth/register', [...$this->payload(40), 'age' => null])->assertUnprocessable()->assertJsonValidationErrors('age');
        $this->postJson('/api/v1/auth/register', $this->payload(9))
            ->assertForbidden()
            ->assertJsonPath('code', 'parent_required');
        $this->assertDatabaseMissing('users', ['email' => 'new.learner@example.test']);
    }

    public function test_child_is_never_self_selected_and_a_child_account_cannot_switch_to_adult(): void
    {
        $this->post('/register', [...$this->payload(30), 'learner_type' => 'child'])->assertSessionHasErrors('learner_type');

        $child = User::factory()->student()->create();
        $child->studentProfile()->create(['learner_type' => LearnerType::Child]);
        $this->actingAs($child, 'sanctum')->patchJson('/api/v1/me', ['learner_type' => 'general'])->assertOk();
        $this->actingAs($child, 'sanctum')->patchJson('/api/v1/me', ['learner_type' => 'child'])->assertUnprocessable();
        $this->assertSame(LearnerType::Child, $child->fresh()->studentProfile->learner_type);
        $this->assertTrue($child->fresh()->isMinor());
    }

    public function test_the_cut_off_is_a_setting(): void
    {
        config(['lisan.age_gate.self_signup_min_age' => 13]);
        $this->post('/register', $this->payload(14))->assertRedirect();
        $this->assertSame(AgeBand::Age13To15, User::where('email', 'new.learner@example.test')->firstOrFail()->studentProfile->age_band);
    }

    public function test_the_parent_page_works_in_arabic(): void
    {
        $this->get(route('register.ask-a-parent').'?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('اطلب من أحد والديك إعداد لسان');
    }
}
