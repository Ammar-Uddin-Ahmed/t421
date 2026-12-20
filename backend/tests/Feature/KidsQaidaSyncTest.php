<?php

namespace Tests\Feature;

use App\Models\KidQaidaCheck;
use App\Models\KidQaidaPosition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * kids/qaida/sync: the Qaida lesson player's catch-up after offline use. Lessons come from shared/qaida/lessons.json,
 * where letters and harakat are the stages enabled for release.
 */
class KidsQaidaSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.kids_mode' => true, 'lisan.features.qaida' => true, 'lisan.learning.qaida_player_v2' => true]);
    }

    private function child(): User
    {
        $user = User::factory()->create();
        $user->studentProfile()->create(['age_band' => '3-5']);

        return $user;
    }

    /** @param  array<string, mixed>  $body */
    private function sync(User $child, array $body): TestResponse
    {
        return $this->actingAs($child, 'sanctum')->postJson('/api/v1/kids/qaida/sync', $body);
    }

    public function test_a_valid_forward_jump_moves_the_child_and_stores_its_answers(): void
    {
        $child = $this->child();
        $this->sync($child, [
            'position' => ['lesson_id' => 'sad'],
            'answers' => [['item_key' => 'letters.02', 'correct' => true], ['item_key' => 'letters.14', 'correct' => false]],
            'stars' => 5,
            'sync_id' => 'batch-1',
        ])->assertOk()
            ->assertJsonPath('data.step', 0)
            ->assertJsonPath('data.item', 13)
            ->assertJsonPath('data.items_seen', 13)
            ->assertJsonPath('data.position_accepted', true)
            ->assertJsonPath('data.answers_saved', 2)
            ->assertJsonPath('data.stars', 5);

        $this->assertSame(1, KidQaidaCheck::query()->where(['user_id' => $child->id, 'item_key' => 'letters.02'])->value('correct'));
        $this->assertSame(1, KidQaidaCheck::query()->where(['user_id' => $child->id, 'item_key' => 'letters.14'])->value('wrong'));
        $this->getJson('/api/v1/kids/qaida')->assertJsonPath('data.item', 13)->assertJsonPath('data.stars', 5);
    }

    public function test_a_harakat_lesson_maps_to_its_last_letter_so_answers_for_every_letter_in_it_count(): void
    {
        $child = $this->child();
        KidQaidaPosition::create(['user_id' => $child->id, 'step' => 1, 'item' => 27]);
        $this->sync($child, ['position' => ['lesson_id' => 'harakat_1'], 'answers' => [['item_key' => 'short_vowels.03', 'correct' => true]]])
            ->assertOk()->assertJsonPath('data.step', 2)->assertJsonPath('data.item', 2)->assertJsonPath('data.answers_saved', 1);
    }

    public function test_a_position_in_a_disabled_stage_is_not_taken_but_answers_and_stars_still_are(): void
    {
        $child = $this->child();
        $this->sync($child, ['position' => ['lesson_id' => 'tanween_ba'], 'answers' => [['item_key' => 'letters.01', 'correct' => true]], 'stars' => 3])
            ->assertOk()
            ->assertJsonPath('data.position_accepted', false)
            ->assertJsonPath('data.step', 0)
            ->assertJsonPath('data.item', 0)
            ->assertJsonPath('data.answers_saved', 1)
            ->assertJsonPath('data.stars', 3);

        $this->sync($child, ['position' => ['lesson_id' => 'no_such_lesson']])->assertOk()->assertJsonPath('data.position_accepted', false);
        $this->sync($child, ['position' => ['lesson_id' => 'words_1']])->assertOk()->assertJsonPath('data.position_accepted', false);
    }

    public function test_a_position_behind_the_server_never_moves_the_child_back(): void
    {
        $child = $this->child();
        KidQaidaPosition::create(['user_id' => $child->id, 'step' => 0, 'item' => 20, 'items_seen' => 20]);
        $this->sync($child, ['position' => ['lesson_id' => 'ba']])
            ->assertOk()->assertJsonPath('data.step', 0)->assertJsonPath('data.item', 20)->assertJsonPath('data.items_seen', 20);

        // A child further on, in a stage the player does not have yet, also stays where they are.
        $further = $this->child();
        KidQaidaPosition::create(['user_id' => $further->id, 'step' => 4, 'item' => 3]);
        $this->sync($further, ['position' => ['lesson_id' => 'harakat_7']])->assertOk()->assertJsonPath('data.step', 4)->assertJsonPath('data.item', 3);
    }

    public function test_duplicate_answers_are_stored_once_per_question_key_and_a_retried_batch_is_not_counted_twice(): void
    {
        $child = $this->child();
        $body = [
            'position' => ['lesson_id' => 'ta'],
            'answers' => [['item_key' => 'letters.02', 'correct' => true], ['item_key' => 'letters.02', 'correct' => false], ['item_key' => 'letters.03', 'correct' => true]],
            'sync_id' => 'batch-7',
        ];
        $this->sync($child, $body)->assertOk()->assertJsonPath('data.answers_saved', 2);
        $this->sync($child, $body)->assertOk()->assertJsonPath('data.answers_saved', 0);

        $check = KidQaidaCheck::query()->where(['user_id' => $child->id, 'item_key' => 'letters.02'])->firstOrFail();
        $this->assertSame([1, 0], [$check->correct, $check->wrong]);
        $this->assertSame(2, KidQaidaCheck::query()->where('user_id', $child->id)->count());
    }

    public function test_answers_for_items_the_child_has_not_reached_or_that_do_not_exist_are_skipped(): void
    {
        $child = $this->child();
        $this->sync($child, ['position' => ['lesson_id' => 'ba'], 'answers' => [['item_key' => 'letters.20', 'correct' => true], ['item_key' => 'nope.01', 'correct' => true]]])
            ->assertOk()->assertJsonPath('data.answers_saved', 0);
        $this->assertSame(0, KidQaidaCheck::query()->count());
    }

    public function test_stars_are_capped_at_three_per_stored_answer_and_never_go_down(): void
    {
        $child = $this->child();
        $this->sync($child, ['position' => ['lesson_id' => 'ta'], 'answers' => [['item_key' => 'letters.01', 'correct' => true], ['item_key' => 'letters.02', 'correct' => true]], 'stars' => 500])
            ->assertOk()->assertJsonPath('data.stars', 6);
        $this->sync($child, ['stars' => 2])->assertOk()->assertJsonPath('data.stars', 6);
        $this->sync($child, ['stars' => 0, 'answers' => []])->assertOk()->assertJsonPath('data.stars', 6);
    }

    public function test_it_is_for_child_accounts_behind_the_qaida_flag_and_validates_its_input(): void
    {
        $adult = User::factory()->create();
        $adult->studentProfile()->create(['age_band' => '18+']);
        $this->sync($adult, [])->assertForbidden();

        $child = $this->child();
        $this->sync($child, ['answers' => [['item_key' => 'letters.01']], 'stars' => -1])->assertStatus(422)->assertJsonValidationErrors(['answers.0.correct', 'stars']);

        config(['lisan.features.qaida' => false]);
        $this->sync($child, [])->assertNotFound();
    }

    public function test_with_the_player_flag_off_the_existing_player_stays_and_sync_is_closed(): void
    {
        config(['lisan.learning.qaida_player_v2' => false]);
        $child = $this->child();
        $this->sync($child, ['position' => ['lesson_id' => 'ba']])->assertNotFound();
        $this->getJson('/api/v1/kids/qaida')->assertJsonPath('data.player_v2', false);
        $this->actingAs($child)->get('/kids/qaida')->assertOk()->assertSee('kids-qaida-start', false)->assertDontSee('qaida-parent', false);
    }

    public function test_with_the_player_flag_on_the_website_shows_the_new_player_and_the_app_is_told(): void
    {
        $child = $this->child();
        $this->actingAs($child, 'sanctum')->getJson('/api/v1/kids/qaida')->assertJsonPath('data.player_v2', true)->assertJsonPath('data.player_audio', []);
        $this->actingAs($child)->get('/kids/qaida')->assertOk()->assertSee('qaida-player', false)->assertSee('qaida-parent', false)->assertDontSee('kids-qaida-start', false);
    }

    public function test_the_website_route_works_the_same_way(): void
    {
        $child = $this->child();
        $this->actingAs($child)->postJson('/kids/qaida/sync', ['position' => ['lesson_id' => 'ba']])->assertOk()->assertJsonPath('data.item', 1);
    }
}
