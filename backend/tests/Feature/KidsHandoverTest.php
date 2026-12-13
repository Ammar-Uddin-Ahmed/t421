<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\User;
use App\Services\ConsentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kids hand-over (owner decision 2026-12-12): a parent with active consent opens kids mode for a child profile on their
 * own device, and gets back only with their password. Consent withdrawn ends the child's sessions.
 */
class KidsHandoverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.kids_mode' => true, 'lisan.features.kids_handover' => true]);
    }

    /** @return array{0: User, 1: ChildProfile} */
    private function family(bool $consent = true): array
    {
        $parent = User::factory()->parent()->create(['password' => 'parent-pass-123']);
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id, 'nickname' => 'Mustufa', 'age_band' => '9-12']);
        if ($consent) {
            app(ConsentService::class)->give($child, $parent, config('lisan.consent.version'));
        }

        return [$parent, $child];
    }

    /** @return array<string, string> */
    private function bearer(string $token): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
    }

    public function test_the_app_switches_to_the_child_and_back_with_the_parents_password(): void
    {
        [$parent, $child] = $this->family();
        $parentToken = $parent->createToken('app')->plainTextToken;

        $start = $this->postJson("/api/v1/children/{$child->id}/kids-session", [], $this->bearer($parentToken))->assertOk();
        $childToken = $start->json('token');
        $this->assertTrue($start->json('user.is_minor'));
        $this->assertSame('Mustufa', $start->json('user.name'));
        $learner = User::query()->findOrFail($child->fresh()->learner_id);
        $this->assertSame(0, $parent->tokens()->count(), 'the parent token leaves the device');

        $this->getJson('/api/v1/kids/home', $this->bearer($childToken))->assertOk()->assertJsonPath('data.parent_gate', true);
        $this->getJson('/api/v1/me', $this->bearer($parentToken))->assertUnauthorized();

        $this->postJson('/api/v1/kids/exit', ['password' => 'wrong-password'], $this->bearer($childToken))->assertUnprocessable();
        $back = $this->postJson('/api/v1/kids/exit', ['password' => 'parent-pass-123'], $this->bearer($childToken))->assertOk();
        $this->assertSame($parent->id, $back->json('user.id'));
        $this->assertSame(0, $learner->tokens()->count());
        $this->getJson('/api/v1/me', $this->bearer($back->json('token')))->assertOk()->assertJsonPath('data.role', 'parent');

        // A second hand-over reuses the same child account.
        $this->postJson("/api/v1/children/{$child->id}/kids-session", [], $this->bearer($back->json('token')))->assertOk();
        $this->assertSame(1, User::query()->where('name', 'Mustufa')->count());
    }

    public function test_no_hand_over_without_consent_for_another_parents_child_or_with_the_flag_off(): void
    {
        [$parent, $child] = $this->family(consent: false);
        $token = $parent->createToken('app')->plainTextToken;
        $this->postJson("/api/v1/children/{$child->id}/kids-session", [], $this->bearer($token))->assertForbidden();

        [, $other] = $this->family();
        $this->postJson("/api/v1/children/{$other->id}/kids-session", [], $this->bearer($token))->assertForbidden();

        app(ConsentService::class)->give($child, $parent, config('lisan.consent.version'));
        config(['lisan.features.kids_handover' => false]);
        $this->postJson("/api/v1/children/{$child->id}/kids-session", [], $this->bearer($token))->assertNotFound();
        $this->assertNull($child->fresh()->learner_id);
    }

    public function test_withdrawn_consent_ends_the_childs_sessions(): void
    {
        [$parent, $child] = $this->family();
        $childToken = $this->postJson("/api/v1/children/{$child->id}/kids-session", [], $this->bearer($parent->createToken('app')->plainTextToken))->json('token');

        app(ConsentService::class)->withdraw($child);
        $this->getJson('/api/v1/kids/home', $this->bearer($childToken))->assertUnauthorized();

        // Consent made out of date some other way (a new policy version): the next request is refused too.
        app(ConsentService::class)->give($child, $parent, config('lisan.consent.version'));
        $learner = User::query()->findOrFail($child->fresh()->learner_id);
        $token = $learner->createToken('kids-handover')->plainTextToken;
        config(['lisan.consent.version' => 'next-version']);
        $this->getJson('/api/v1/kids/home', $this->bearer($token))->assertUnauthorized();
        $this->assertSame(0, $learner->tokens()->count());
    }

    public function test_the_website_switches_to_the_child_and_back(): void
    {
        [$parent, $child] = $this->family();

        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertSee('Open kids mode');
        $this->post(route('parent.children.kids', $child))->assertRedirect(route('kids.home'));
        $learner = User::query()->findOrFail($child->fresh()->learner_id);
        $this->assertAuthenticatedAs($learner);

        $this->get(route('kids.home'))->assertOk()->assertSee('For grown-ups');
        $this->post(route('kids.grown-ups.exit'), ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->assertAuthenticatedAs($learner);
        $this->post(route('kids.grown-ups.exit'), ['password' => 'parent-pass-123'])->assertRedirect(route('parent.children.show', $child));
        $this->assertAuthenticatedAs($parent);
    }

    public function test_a_web_session_ends_when_consent_is_withdrawn(): void
    {
        [$parent, $child] = $this->family();
        $this->actingAs($parent)->post(route('parent.children.kids', $child));

        app(ConsentService::class)->withdraw($child);
        $this->get(route('kids.home'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_handed_over_child_stays_inside_kids_mode_on_the_website(): void
    {
        [$parent, $child] = $this->family();
        $this->actingAs($parent)->post(route('parent.children.kids', $child));

        $this->get(route('kids.home'))->assertOk()->assertSee('data-testid="kids-header"', false)
            ->assertDontSee(route('leaderboard'))->assertDontSee(route('dashboard'))->assertDontSee(route('logout'));
        $this->get(route('alphabet'))->assertOk();
        foreach (['dashboard', 'leaderboard', 'courses.index', 'account', 'parent.home', 'missions', 'home'] as $page) {
            $this->get(route($page))->assertRedirect(route('kids.home'));
        }
        $this->post(route('logout'))->assertRedirect(route('kids.home'));
        $this->assertAuthenticatedAs(User::query()->findOrFail($child->fresh()->learner_id));

        $this->post(route('kids.grown-ups.exit'), ['password' => 'parent-pass-123']);
        $this->get(route('parent.home'))->assertOk()->assertDontSee('data-testid="kids-header"', false);
    }

    public function test_switching_the_hand_over_off_ends_the_childs_web_session(): void
    {
        [$parent, $child] = $this->family();
        $this->actingAs($parent)->post(route('parent.children.kids', $child));

        config(['lisan.features.kids_handover' => false]);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_learner_without_a_parent_has_no_grown_ups_page(): void
    {
        $kid = User::factory()->student()->create();
        $kid->studentProfile()->create(['age_band' => '9-12']);

        $this->actingAs($kid)->get(route('kids.home'))->assertOk()->assertDontSee('For grown-ups');
        $this->get(route('kids.grown-ups'))->assertNotFound();
    }
}
