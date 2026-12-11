<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Models\ContentItem;
use App\Models\User;
use App\Services\ContentReviewService;
use App\Services\ScholarService;
use App\Services\VerseOfTheDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Verse of the day: off by default, and when on it shows only verses on the board's approved list (published
 * ContentArea::VerseOfTheDay items, each a surah:ayah reference). The text always comes from the Tanzil import; the
 * fixtures below are fake test text, never Quran wording (ground rule 3).
 */
class VerseOfTheDayFlagTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        DB::table('quran_ayat')->insert(array_map(fn (int $a): array => [
            'surah' => 1, 'ayah' => $a, 'text' => "test ayah 1:{$a}", 'source' => 'Tanzil Project', 'source_version' => '9.9',
            'file_checksum' => str_repeat('a', 64), 'imported_at' => now(),
        ], [1, 2, 3]));
    }

    private function reviews(): ContentReviewService
    {
        return app(ContentReviewService::class);
    }

    private function quranScholar(): User
    {
        $user = User::factory()->create();
        $profile = app(ScholarService::class)->register($user, [
            'display_name' => 'Test Scholar '.$user->id, 'madhhab' => Madhhab::Hanafi, 'specialisations' => ['quran'],
            'qualifications' => 'TEST qualification record', 'board_role' => 'member',
        ], $this->admin);
        app(ScholarService::class)->verify($profile, $this->admin, 'TEST evidence location');

        return $user->fresh();
    }

    private function proposeVerse(string $reference, ?string $app = null): ContentItem
    {
        return $this->reviews()->create([
            'area' => ContentArea::VerseOfTheDay, 'app' => $app, 'title_en' => 'TEST VERSE PICK', 'source_locator' => $reference,
        ], $this->admin);
    }

    /** Proposed, approved by two scholars and published: on the approved list. */
    private function approvedVerse(string $reference, ?string $app = null): ContentItem
    {
        $item = $this->proposeVerse($reference, $app);
        $this->reviews()->submit($item, $this->admin);
        $this->reviews()->review($item, $this->quranScholar(), 'approve');
        $this->reviews()->review($item->fresh(), $this->quranScholar(), 'approve');

        return $this->reviews()->publish($item->fresh(), $this->admin);
    }

    private function switchOn(): void
    {
        config(['lisan.features.verse_of_the_day' => true]);
    }

    public function test_verse_of_the_day_is_off_by_default_and_not_shown(): void
    {
        $this->approvedVerse('1:2');

        $this->assertFalse((bool) config('lisan.features.verse_of_the_day'));
        $this->assertNull(app(VerseOfTheDay::class)->today());
        $this->get('/')->assertOk()->assertDontSee('test ayah 1:2');
        $this->actingAs(User::factory()->create())->getJson('/api/v1/verse-of-the-day')->assertNotFound();
    }

    public function test_switched_on_it_shows_nothing_until_the_board_approves_a_verse(): void
    {
        $this->switchOn();
        $this->assertNull(app(VerseOfTheDay::class)->today());

        $item = $this->proposeVerse('1:2');
        $this->reviews()->submit($item, $this->admin);
        $this->reviews()->review($item, $this->quranScholar(), 'approve');
        $this->assertNull(app(VerseOfTheDay::class)->today(), 'One approval is not enough and nothing is published yet.');
    }

    public function test_an_approved_and_published_verse_is_shown_from_the_imported_text(): void
    {
        $this->switchOn();
        $item = $this->approvedVerse('1:2');

        $verse = app(VerseOfTheDay::class)->today();
        $this->assertSame('test ayah 1:2', $verse['text']);
        $this->assertSame([1, 2, $item->id], [$verse['surah'], $verse['ayah'], $verse['content_item_id']]);

        $this->actingAs(User::factory()->create())->getJson('/api/v1/verse-of-the-day')
            ->assertOk()->assertJsonPath('data.text', 'test ayah 1:2')->assertJsonPath('data.ayah', 2);
    }

    public function test_the_reference_must_be_a_verse_of_the_import_and_no_text_is_stored(): void
    {
        foreach (['2:255x', 'one:two', '1:99', ''] as $bad) {
            try {
                $this->proposeVerse($bad);
                $this->fail("Reference '{$bad}' should be refused.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('source_locator', $e->errors());
            }
        }

        $item = $this->reviews()->create([
            'area' => ContentArea::VerseOfTheDay, 'title_en' => 'TEST VERSE PICK', 'source_locator' => ' 1 : 3 ', 'body' => ['en' => 'typed text'],
        ], $this->admin);
        $this->assertSame('1:3', $item->source_locator);
        $this->assertSame('', $item->body['en'], 'A verse pick keeps no typed text.');
    }

    public function test_a_withdrawn_verse_leaves_the_list_and_each_site_sees_only_its_own_and_shared_verses(): void
    {
        $this->switchOn();
        $quranOnly = $this->approvedVerse('1:1', 'quran');

        $this->assertSame(1, app(VerseOfTheDay::class)->today('quran')['ayah']);
        $this->assertNull(app(VerseOfTheDay::class)->today('pro'), 'A Quran-only pick is never shown on Lisan Pro.');

        $this->reviews()->withdraw($quranOnly, $this->admin, 'TEST withdrawal reason');
        $this->assertSame(ContentStatus::Withdrawn, $quranOnly->fresh()->status);
        $this->assertNull(app(VerseOfTheDay::class)->today('quran'));
    }

    public function test_the_pick_is_the_same_all_day_and_verse_picks_stay_out_of_the_content_list(): void
    {
        $this->switchOn();
        config(['lisan.features.religious_content' => true]);
        $this->approvedVerse('1:1');
        $this->approvedVerse('1:2');
        $this->approvedVerse('1:3');

        $first = app(VerseOfTheDay::class)->today();
        $this->travelTo(now()->startOfDay()->addHours(23));
        $this->assertSame($first['ayah'], app(VerseOfTheDay::class)->today()['ayah']);

        $this->actingAs(User::factory()->create())->get(route('content.index'))->assertOk()->assertDontSee('TEST VERSE PICK');
    }
}
