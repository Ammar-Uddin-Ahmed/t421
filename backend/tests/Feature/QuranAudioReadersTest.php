<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\GuardianConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsQuranStudy;
use Tests\TestCase;

/**
 * Verse audio in the child's reader (parent area) and the kid reader: it plays only from a board-approved, licensed
 * reciter edition (F-008), and every verse without one keeps the disabled speaker with the reason. Fixtures are fake.
 */
class QuranAudioReadersTest extends TestCase
{
    use RefreshDatabase;
    use SeedsQuranStudy;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.quran_reader' => true, 'lisan.features.kids_mode' => true]);
        $this->seedFakeQuran();
    }

    private function importRecitation(bool $approved = true): void
    {
        $this->artisan('quran:import-recitation', ['source' => $this->quranSource('recitation_audio', approved: $approved)->id, 'file' => $this->fixture('recitation')]);
    }

    /** @return array{0: User, 1: ChildProfile} */
    private function family(): array
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        GuardianConsent::factory()->create(['child_profile_id' => $child->id]);

        return [$parent, $child];
    }

    public function test_the_childs_reader_plays_verses_that_an_approved_reciter_has_and_keeps_the_rest_disabled(): void
    {
        $this->importRecitation();
        [$parent, $child] = $this->family();

        $html = $this->actingAs($parent)->get(route('parent.children.reader', ['child' => $child, 'surah' => 1]))->assertOk()
            ->assertSee('data-testid="verse-audio-1"', false)->assertSee('data-testid="verse-audio-2"', false)
            ->assertSee('https://audio.example.test/placeholder/001001.mp3')
            ->assertSee('TEST attribution for recitation_audio')->getContent();

        $this->assertSame(1, substr_count($html, 'data-recitation-pending'), 'verse 3 has no file');
    }

    public function test_the_childs_reader_offers_play_all_only_with_an_approved_reciter(): void
    {
        [$parent, $child] = $this->family();
        $this->actingAs($parent)->get(route('parent.children.reader', ['child' => $child, 'surah' => 1]))->assertOk()
            ->assertSee('data-testid="play-all"', false)
            ->assertDontSee('data-testid="play-all-toggle"', false);

        $this->importRecitation();

        $this->get(route('parent.children.reader', ['child' => $child, 'surah' => 1]))->assertOk()
            ->assertSee('data-testid="play-all-toggle"', false)
            ->assertSee('Play all ayat');
    }

    public function test_an_unapproved_source_plays_nothing(): void
    {
        $this->importRecitation(approved: false);
        [$parent, $child] = $this->family();

        $html = $this->actingAs($parent)->get(route('parent.children.reader', ['child' => $child, 'surah' => 1]))->assertOk()
            ->assertDontSee('audio.example.test')->getContent();
        $this->assertSame(3, substr_count($html, 'data-recitation-pending'));
    }

    public function test_the_kid_reader_has_a_listen_button_only_with_an_approved_reciter(): void
    {
        $kid = User::factory()->student()->create();
        $kid->studentProfile()->create(['age_band' => '9-12']);

        $this->actingAs($kid)->get(route('kids.read', ['surah' => 1, 'ayah' => 1]))->assertOk()
            ->assertSee('data-testid="kids-listen-pending"', false)->assertDontSee('data-testid="kids-listen"', false);
        $this->actingAs($kid, 'sanctum')->getJson('/api/v1/kids/reader?surah=1&ayah=1')->assertOk()->assertJsonPath('data.audio_url', null);

        $this->importRecitation();
        $this->actingAs($kid, 'web')->get(route('kids.read', ['surah' => 1, 'ayah' => 1]))->assertOk()
            ->assertSee('data-testid="kids-listen"', false)->assertSee('https://audio.example.test/placeholder/001001.mp3');
        $this->actingAs($kid, 'sanctum')->getJson('/api/v1/kids/reader?surah=1&ayah=2')->assertOk()
            ->assertJsonPath('data.audio_url', 'https://audio.example.test/placeholder/001002.mp3')
            ->assertJsonPath('data.audio_credit', 'PLACEHOLDER TEST RECITER · TEST attribution for recitation_audio');
        $this->getJson('/api/v1/kids/reader?surah=1&ayah=3')->assertJsonPath('data.audio_url', null);
    }
}
