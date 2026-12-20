<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\KidQaidaCheck;
use App\Models\KidQaidaPosition;
use App\Models\User;
use App\Services\ConsentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Child-only routing (LISAN_QAIDA_CHILD_ONLY): a child sees only the Qaida lesson player, and the player's grown-ups gate
 * is the only way out. Off, or without the new player, routing stays exactly as before.
 */
class KidsQaidaChildOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'lisan.features.kids_mode' => true,
            'lisan.features.kids_handover' => true,
            'lisan.features.qaida' => true,
            'lisan.learning.qaida_player_v2' => true,
            'lisan.learning.qaida_child_only' => true,
        ]);
    }

    /** @return array{0: User, 1: list<ChildProfile>} */
    private function family(int $children = 1): array
    {
        $parent = User::factory()->parent()->create(['password' => 'parent-pass-123']);
        $profiles = [];
        foreach (array_slice(['Amina', 'Bilal', 'Sara'], 0, $children) as $name) {
            $child = ChildProfile::factory()->create(['guardian_id' => $parent->id, 'nickname' => $name, 'age_band' => '3-5']);
            app(ConsentService::class)->give($child, $parent, config('lisan.consent.version'));
            $profiles[] = $child;
        }

        return [$parent, $profiles];
    }

    /** Hands the browser to this child, as the parent does in the parent area. */
    private function handOver(User $parent, ChildProfile $child): User
    {
        $this->actingAs($parent)->post(route('parent.children.kids', $child))->assertRedirect(route('kids.home'));

        return User::query()->findOrFail($child->fresh()->learner_id);
    }

    private function directChild(): User
    {
        $user = User::factory()->create();
        $user->studentProfile()->create(['age_band' => '3-5']);

        return $user;
    }

    public function test_with_the_flag_on_a_child_lands_on_the_player_and_every_other_page_leads_back_to_it(): void
    {
        [$parent, [$child]] = $this->family();
        $this->handOver($parent, $child);

        $this->get('/kids')->assertRedirect(route('kids.qaida'));
        $this->get('/kids/read')->assertRedirect(route('kids.qaida'));
        $this->get('/alphabet')->assertRedirect(route('kids.qaida'));
        $this->get('/dashboard')->assertRedirect(route('kids.qaida'));
        $this->get('/')->assertRedirect(route('kids.qaida'));

        $this->get('/kids/qaida')->assertOk()
            ->assertSee('qaida-player', false)
            ->assertSee('qaida-exits', false)
            ->assertSee('qaida-switch-child', false)
            ->assertSee('history.pushState', false)
            ->assertDontSee('href="'.route('kids.home').'"', false);
    }

    public function test_the_kids_header_logo_stays_on_the_player_and_its_grown_ups_link_is_gone(): void
    {
        [$parent, [$child]] = $this->family();
        $this->handOver($parent, $child);

        $page = $this->get('/kids/qaida')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('kids.qaida'), '#').'"\s+data-testid="kids-logo"#', $page);
        $this->assertStringNotContainsString('For grown-ups</a>', $page);
    }

    public function test_the_grown_ups_page_and_log_out_stay_reachable_from_the_gate(): void
    {
        [$parent, [$child]] = $this->family();
        $this->handOver($parent, $child);

        $this->get(route('kids.grown-ups', ['then' => 'switch']))->assertOk()->assertSee('name="then" value="switch"', false);
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_a_child_who_signs_in_directly_is_kept_on_the_player_too_and_can_log_out_from_the_gate(): void
    {
        $this->actingAs($this->directChild());
        $this->get('/dashboard')->assertRedirect(route('kids.qaida'));
        $this->get('/kids/qaida')->assertOk()->assertSee('qaida-logout', false)->assertDontSee('qaida-switch-child', false);
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_with_the_flag_off_routing_is_exactly_as_before(): void
    {
        config(['lisan.learning.qaida_child_only' => false]);
        [$parent, [$child]] = $this->family();
        $this->handOver($parent, $child);

        $this->get('/kids')->assertOk();
        $this->get('/alphabet')->assertOk();
        $this->get('/dashboard')->assertRedirect(route('kids.home'));
        $page = $this->get('/kids/qaida')->assertOk();
        $page->assertDontSee('qaida-exits', false)->assertDontSee('history.pushState', false)->assertSee(route('kids.grown-ups'), false);
        // The existing hand-over lock still refuses log out without the parent's password.
        $this->post('/logout')->assertRedirect(route('kids.home'));
        $this->assertAuthenticated();
    }

    public function test_child_only_does_nothing_without_the_new_player(): void
    {
        config(['lisan.learning.qaida_player_v2' => false]);
        $this->actingAs($this->directChild());
        $this->get('/kids')->assertOk();
        $this->get('/kids/qaida')->assertOk()->assertSee('kids-qaida-start', false);
        $this->getJson('/api/v1/kids/qaida')->assertJsonPath('data.child_only', false);
    }

    public function test_adults_are_never_affected(): void
    {
        [$parent] = $this->family();
        $this->actingAs($parent)->get('/parent')->assertOk();
        $this->assertNotSame(route('kids.qaida'), $this->get('/dashboard')->headers->get('Location'));
    }

    public function test_the_app_is_told_through_the_qaida_session(): void
    {
        $child = $this->directChild();
        $this->actingAs($child, 'sanctum')->getJson('/api/v1/kids/qaida')->assertOk()->assertJsonPath('data.child_only', true)->assertJsonPath('data.player_v2', true);
        config(['lisan.learning.qaida_child_only' => false]);
        $this->getJson('/api/v1/kids/qaida')->assertJsonPath('data.child_only', false);
    }

    public function test_switching_child_goes_through_the_parents_password_and_offers_the_last_active_child_first(): void
    {
        [$parent, [$amina, $bilal]] = $this->family(2);
        $this->handOver($parent, $bilal);

        $this->post(route('kids.grown-ups.exit'), ['password' => 'wrong', 'then' => 'switch'])->assertSessionHasErrors();
        $this->post(route('kids.grown-ups.exit'), ['password' => 'parent-pass-123', 'then' => 'switch'])->assertRedirect(route('kids.switch'));
        $this->assertAuthenticatedAs($parent);

        $page = $this->get(route('kids.switch'))->assertOk()->assertSee('Amina')->assertSee('Bilal')->getContent();
        $this->assertLessThan(strpos($page, 'Amina'), strpos($page, 'Bilal'), 'the child just left comes first');
        $this->assertStringContainsString('Last active', $page);

        $this->handOver($parent, $amina);
        $this->get('/dashboard')->assertRedirect(route('kids.qaida'));
    }

    public function test_one_childs_progress_never_shows_in_another_childs_session(): void
    {
        [$parent, [$amina, $bilal]] = $this->family(2);
        $aminaUser = $this->handOver($parent, $amina);
        $this->postJson('/kids/qaida/sync', ['position' => ['lesson_id' => 'sad'], 'answers' => [['item_key' => 'letters.02', 'correct' => true]], 'stars' => 3])->assertOk();
        $this->post(route('kids.grown-ups.exit'), ['password' => 'parent-pass-123', 'then' => 'switch']);

        $bilalUser = $this->handOver($parent, $bilal);
        $this->assertNotSame($aminaUser->id, $bilalUser->id);
        $config = $this->playerConfig($this->get('/kids/qaida')->assertOk()->getContent());
        $this->assertSame((string) $bilalUser->id, $config['childId']);
        $this->assertSame(['step' => 0, 'item' => 0, 'finished' => false, 'stars' => 0], $config['server']);

        $this->assertSame(13, KidQaidaPosition::query()->where('user_id', $aminaUser->id)->value('item'));
        $this->assertNull(KidQaidaPosition::query()->where('user_id', $bilalUser->id)->value('item'));
        $this->assertSame(0, KidQaidaCheck::query()->where('user_id', $bilalUser->id)->count());
    }

    /**
     * The player's page config (childId, server position), as the page hands it to the player script.
     *
     * @return array<string, mixed>
     */
    private function playerConfig(string $page): array
    {
        $this->assertSame(1, preg_match("/qaidaPlayer\\(JSON\\.parse\\('(.+?)'\\)\\)/", $page, $m));

        return json_decode(json_decode('"'.$m[1].'"'), true);
    }

    public function test_only_a_parent_sees_the_child_picker(): void
    {
        $this->actingAs($this->directChild());
        $this->get(route('kids.switch'))->assertRedirect(route('kids.qaida'));
        config(['lisan.learning.qaida_child_only' => false]);
        $this->get(route('kids.switch'))->assertForbidden();
    }
}
