<?php

namespace Tests\Feature;

use App\Models\KidQaidaCheck;
use App\Models\KidQaidaPosition;
use App\Models\User;
use App\Services\KidsQaidaService;
use App\Services\QuranDataImporter;
use App\Services\QuranImportRefused;
use App\Support\Qaida;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsQuranStudy;
use Tests\TestCase;

/** Guided Qaida in kids mode (F-013, F-117): existing steps in their order, one item at a time, place saved, no skipping. */
class KidsQaidaTest extends TestCase
{
    use RefreshDatabase;
    use SeedsQuranStudy;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.kids_mode' => true, 'lisan.features.qaida' => true]);
    }

    private function child(): User
    {
        $user = User::factory()->create(['name' => 'Sara Test']);
        $user->studentProfile()->create(['age_band' => '3-5']);

        return $user;
    }

    public function test_it_needs_the_qaida_flag_and_a_child_account(): void
    {
        $adult = User::factory()->create();
        $adult->studentProfile()->create(['age_band' => '18+']);
        $this->actingAs($adult, 'sanctum')->getJson('/api/v1/kids/qaida')->assertForbidden();

        config(['lisan.features.qaida' => false]);
        $child = $this->child();
        $this->actingAs($child, 'sanctum')->getJson('/api/v1/kids/qaida')->assertNotFound();
        $this->actingAs($child)->get('/kids')->assertOk()->assertDontSee('kids-qaida-tile', false);
    }

    public function test_a_child_starts_at_the_first_letter_of_the_existing_first_step(): void
    {
        $lessons = Qaida::lessons();
        $this->actingAs($this->child(), 'sanctum')->getJson('/api/v1/kids/qaida')->assertOk()
            ->assertJsonPath('data.step', 0)
            ->assertJsonPath('data.step_key', $lessons[0]['key'])
            ->assertJsonPath('data.step_count', count($lessons))
            ->assertJsonPath('data.item', 0)
            ->assertJsonPath('data.items.0.text', $lessons[0]['items'][0]['text'])
            ->assertJsonPath('data.items.0.audio_url', null)
            ->assertJsonPath('data.audio_pending', true)
            ->assertJsonPath('data.finished', false);
    }

    public function test_the_place_moves_forward_one_item_at_a_time_and_never_skips(): void
    {
        $child = $this->child();
        $this->actingAs($child, 'sanctum')->putJson('/api/v1/kids/qaida', ['step' => 0, 'item' => 1])->assertOk()->assertJsonPath('data.items_seen', 1);
        $this->putJson('/api/v1/kids/qaida', ['step' => 0, 'item' => 5])->assertStatus(422);
        $this->putJson('/api/v1/kids/qaida', ['step' => 3, 'item' => 0])->assertStatus(422);
        $this->putJson('/api/v1/kids/qaida', ['step' => 0, 'item' => 999])->assertStatus(422);
        // Going back to replay is allowed and counts nothing.
        $this->putJson('/api/v1/kids/qaida', ['step' => 0, 'item' => 0])->assertOk()->assertJsonPath('data.items_seen', 1);
        $this->getJson('/api/v1/kids/qaida')->assertJsonPath('data.item', 0);
    }

    public function test_the_last_item_of_a_step_leads_to_the_next_step_and_the_last_step_to_done(): void
    {
        $lessons = Qaida::lessons();
        $child = $this->child();
        $lastOfFirst = count($lessons[0]['items']) - 1;
        KidQaidaPosition::create(['user_id' => $child->id, 'step' => 0, 'item' => $lastOfFirst]);
        $this->actingAs($child, 'sanctum')->putJson('/api/v1/kids/qaida', ['step' => 1, 'item' => 0])->assertOk();
        $this->getJson('/api/v1/kids/qaida')->assertJsonPath('data.step', 1)->assertJsonPath('data.step_key', $lessons[1]['key']);

        $last = count($lessons) - 1;
        KidQaidaPosition::where('user_id', $child->id)->update(['step' => $last, 'item' => count($lessons[$last]['items']) - 1]);
        $this->putJson('/api/v1/kids/qaida', ['step' => count($lessons), 'item' => 0])->assertOk();
        $this->getJson('/api/v1/kids/qaida')->assertJsonPath('data.finished', true)->assertJsonPath('data.items', []);
    }

    public function test_the_website_shows_the_tile_and_the_player_and_saves_the_place(): void
    {
        $child = $this->child();
        $this->actingAs($child)->get('/kids')->assertOk()->assertSee('kids-qaida-tile', false);
        $this->get('/kids/qaida')->assertOk()->assertSee('kids-qaida-start', false)->assertSee('kids-qaida-audio-pending', false)->assertDontSee('qaida-parent', false);
        $this->postJson('/kids/qaida', ['step' => 0, 'item' => 1])->assertOk()->assertJsonPath('data.item', 1);
        $this->assertSame(1, KidQaidaPosition::where('user_id', $child->id)->value('item'));
    }

    private function manifest(array $rows): string
    {
        $path = sys_get_temp_dir().'/qaida-audio-'.uniqid().'.json';
        file_put_contents($path, json_encode(['edition' => ['code' => 'test-qaida-audio', 'name' => 'TEST teacher'], 'rows' => $rows]));

        return $path;
    }

    public function test_approved_qaida_audio_is_matched_to_each_item_by_its_key(): void
    {
        $source = $this->quranSource('qaida_audio');
        $file = $this->manifest([
            ['item_key' => 'letters.01', 'url' => 'https://audio.test/letters.01.mp3'],
            ['item_key' => 'letters.02', 'url' => 'https://audio.test/letters.02.mp3'],
        ]);
        $this->artisan('quran:import-qaida-audio', ['source' => $source->id, 'file' => $file])->assertSuccessful();

        $this->actingAs($this->child(), 'sanctum')->getJson('/api/v1/kids/qaida')->assertOk()
            ->assertJsonPath('data.items.0.audio_url', 'https://audio.test/letters.01.mp3')
            ->assertJsonPath('data.items.1.audio_url', 'https://audio.test/letters.02.mp3')
            ->assertJsonPath('data.items.2.audio_url', null)
            ->assertJsonPath('data.audio_pending', false)
            ->assertJsonPath('data.audio_credit', 'TEST teacher · TEST attribution for qaida_audio');
    }

    public function test_the_lesson_player_gets_approved_letter_recordings_by_its_own_file_names_and_nothing_else(): void
    {
        $this->assertSame([], app(KidsQaidaService::class)->playerAudio());

        $source = $this->quranSource('qaida_audio');
        $file = $this->manifest([
            ['item_key' => 'letters.02', 'url' => 'https://audio.test/letters.02.mp3'],
            ['item_key' => 'short_vowels.01', 'url' => 'https://audio.test/short_vowels.01.mp3'],
        ]);
        $this->artisan('quran:import-qaida-audio', ['source' => $source->id, 'file' => $file])->assertSuccessful();

        $audio = app(KidsQaidaService::class)->playerAudio();
        // letters.02 is ba; short_vowels clips hold three sounds in one, so the player keeps its own files for them.
        $this->assertSame(['ba.mp3'], array_keys($audio));
        $this->assertSame('https://audio.test/letters.02.mp3', $audio['ba.mp3']['url']);
        $this->assertNotSame('', $audio['ba.mp3']['version']);
    }

    public function test_qaida_audio_is_refused_for_unknown_keys_and_unapproved_sources(): void
    {
        $file = $this->manifest([['item_key' => 'letters.99', 'url' => 'https://audio.test/x.mp3']]);
        $this->artisan('quran:import-qaida-audio', ['source' => $this->quranSource('qaida_audio')->id, 'file' => $file])->assertFailed();

        $ok = $this->manifest([['item_key' => 'letters.01', 'url' => 'https://audio.test/letters.01.mp3']]);
        $this->artisan('quran:import-qaida-audio', ['source' => $this->quranSource('qaida_audio', approved: false)->id, 'file' => $ok])->assertFailed();
        $this->assertSame(0, \DB::table('qaida_audio_files')->count());
        $this->actingAs($this->child(), 'sanctum')->getJson('/api/v1/kids/qaida')->assertJsonPath('data.items.0.audio_url', null)->assertJsonPath('data.audio_pending', true);
    }

    public function test_the_recording_list_has_every_item_in_order(): void
    {
        $keys = Qaida::itemKeys();
        $this->assertSame('letters.01', $keys[0]);
        $this->assertCount(count(array_unique($keys)), $keys);
        $this->artisan('qaida:audio-list')->assertSuccessful();
    }

    /** @return array<string, string> stored temporary path => original name */
    private function uploads(array $names): array
    {
        $out = [];
        foreach ($names as $i => $name) {
            $path = "qaida-audio-uploads/tmp{$i}.mp3";
            Storage::disk('local')->put($path, "FAKE AUDIO {$name}");
            $out[$path] = $name;
        }

        return $out;
    }

    public function test_clips_uploaded_in_the_admin_panel_play_through_signed_links(): void
    {
        Storage::fake('local');
        $source = $this->quranSource('qaida_audio');
        app(QuranDataImporter::class)->importQaidaUploads($source, 'test-teacher', 'TEST teacher', $this->uploads(['letters.01.mp3', 'LETTERS.02.mp3']));

        Storage::disk('local')->assertExists('qaida-audio/test-teacher/letters.01.mp3');
        Storage::disk('local')->assertMissing('qaida-audio-uploads/tmp0.mp3');
        $this->assertSame('local:qaida-audio/test-teacher/letters.02.mp3', \DB::table('qaida_audio_files')->where('item_key', 'letters.02')->value('url'));

        $res = $this->actingAs($this->child(), 'sanctum')->getJson('/api/v1/kids/qaida')->assertOk();
        $this->assertStringContainsString('qaida-audio/test-teacher/letters.01.mp3?expiration=', (string) $res->json('data.items.0.audio_url'));
        $this->assertNull($res->json('data.items.2.audio_url'));
    }

    public function test_an_upload_with_a_wrong_file_name_keeps_nothing(): void
    {
        Storage::fake('local');
        $source = $this->quranSource('qaida_audio');
        try {
            app(QuranDataImporter::class)->importQaidaUploads($source, 'test-teacher', 'TEST teacher', $this->uploads(['letters.01.mp3', 'ba.mp3']));
            $this->fail('The upload should be refused.');
        } catch (QuranImportRefused $e) {
            $this->assertStringContainsString('ba.mp3', $e->problems[0]);
        }
        $this->assertSame(0, \DB::table('qaida_audio_files')->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_recognition_answers_are_counted_per_item_only_for_items_reached(): void
    {
        $child = $this->child();
        $this->actingAs($child, 'sanctum')->getJson('/api/v1/kids/qaida')->assertJsonPath('data.items.0.key', 'letters.01')->assertJsonPath('data.check_size', 3);

        $this->postJson('/api/v1/kids/qaida/answer', ['item_key' => 'letters.01', 'correct' => true])->assertOk();
        $this->postJson('/api/v1/kids/qaida/answer', ['item_key' => 'letters.01', 'correct' => false])->assertOk();
        $this->postJson('/api/v1/kids/qaida/answer', ['item_key' => 'letters.01', 'correct' => true])->assertOk();
        $check = KidQaidaCheck::query()->where('user_id', $child->id)->where('item_key', 'letters.01')->first();
        $this->assertSame([2, 1], [$check->correct, $check->wrong]);

        // Not reached yet, or not a Qaida item: refused.
        $this->postJson('/api/v1/kids/qaida/answer', ['item_key' => 'letters.05', 'correct' => true])->assertStatus(422);
        $this->postJson('/api/v1/kids/qaida/answer', ['item_key' => 'nope.01', 'correct' => true])->assertStatus(422);

        // The website player sends answers the same way.
        $this->actingAs($child)->postJson('/kids/qaida/answer', ['item_key' => 'letters.01', 'correct' => false])->assertOk();
        $this->assertSame(2, $check->fresh()->wrong);
        $this->get('/kids/qaida')->assertOk()->assertSee('kids-qaida-check', false);
    }
}
