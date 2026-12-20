<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Filament\Resources\ContentItems\Pages\ListContentItems;
use App\Models\ContentItem;
use App\Models\User;
use App\Services\ContentReviewService;
use App\Services\ScholarService;
use App\Services\VerseOfTheDay;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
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

    public function test_an_admin_picks_the_verse_by_surah_name_and_opening_words_without_typing_numbers(): void
    {
        $this->addTestSurah();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);

        Livewire::test(ListContentItems::class)
            ->mountAction('create')
            ->fillForm(['area' => ContentArea::VerseOfTheDay->value, 'title_en' => 'TEST VERSE PICK', 'verse_surah' => 1])
            ->fillForm(['verse_ayah' => 2])
            ->assertSchemaStateSet(['source_locator' => '1:2'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertSame('1:2', ContentItem::query()->where('area', ContentArea::VerseOfTheDay)->sole()->source_locator);
    }

    public function test_editing_a_verse_opens_with_its_surah_and_verse_chosen(): void
    {
        $this->addTestSurah();
        $item = $this->proposeVerse('1:3');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);

        Livewire::test(ListContentItems::class)
            ->mountAction(TestAction::make('edit')->table($item))
            ->assertSchemaStateSet(['verse_surah' => 1, 'verse_ayah' => 3, 'source_locator' => '1:3']);
    }

    public function test_the_verse_carries_its_english_and_urdu_translation_from_the_approved_imports(): void
    {
        $this->switchOn();
        $this->addTestTranslation('en', 'TEST English Translator');
        $this->addTestTranslation('ur', 'TEST Urdu Translator');
        $this->approvedVerse('1:2');

        $translations = app(VerseOfTheDay::class)->today()['translations'];
        $this->assertSame('placeholder en translation 1:2', $translations['en']['text']);
        $this->assertSame('TEST English Translator', $translations['en']['name']);
        $this->assertSame('placeholder ur translation 1:2', $translations['ur']['text']);

        $this->actingAs(User::factory()->create())->getJson('/api/v1/verse-of-the-day')
            ->assertOk()->assertJsonPath('data.translations.ur.text', 'placeholder ur translation 1:2');
    }

    public function test_the_web_dashboard_shows_the_translation_for_the_page_language(): void
    {
        $this->switchOn();
        $this->addTestTranslation('en', 'TEST English Translator');
        $this->addTestTranslation('ur', 'TEST Urdu Translator');
        $this->approvedVerse('1:2');
        $learner = User::factory()->student()->create();

        $this->actingAs($learner)->get(route('dashboard'))->assertOk()
            ->assertSee('placeholder en translation 1:2')->assertDontSee('placeholder ur translation 1:2');
        $this->actingAs($learner)->get(route('dashboard', ['lang' => 'ur']))->assertOk()
            ->assertSee('placeholder ur translation 1:2');
        $this->actingAs($learner)->get(route('dashboard', ['lang' => 'ar']))->assertOk()
            ->assertSee('test ayah 1:2')->assertDontSee('placeholder en translation 1:2');
    }

    public function test_a_language_without_an_approved_translation_is_left_out(): void
    {
        $this->switchOn();
        $this->addTestTranslation('en', 'TEST English Translator');
        $this->addTestTranslation('ur', 'TEST Urdu Translator', approved: false);
        $this->approvedVerse('1:2');

        $this->assertSame(['en'], array_keys(app(VerseOfTheDay::class)->today()['translations']));
    }

    public function test_the_admin_form_previews_the_translations_of_the_chosen_verse(): void
    {
        $this->addTestSurah();
        $this->addTestTranslation('en', 'TEST English Translator');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);

        Livewire::test(ListContentItems::class)
            ->mountAction('create')
            ->fillForm(['area' => ContentArea::VerseOfTheDay->value, 'title_en' => 'TEST VERSE PICK', 'verse_surah' => 1])
            ->fillForm(['verse_ayah' => 3])
            ->assertSchemaComponentVisible('verse_preview_en')
            ->assertSchemaComponentExists('verse_preview_ar', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === 'test ayah 1:3')
            ->assertSchemaComponentExists('verse_preview_en', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === 'placeholder en translation 1:3 — TEST English Translator')
            ->assertSchemaComponentExists('verse_preview_ur', checkComponentUsing: fn (TextEntry $entry): bool => str_starts_with((string) $entry->getState(), 'No approved translation in this language is imported yet.'));
    }

    /** An imported translation edition with placeholder text (never real translation wording) for verses 1:1 to 1:3. */
    private function addTestTranslation(string $language, string $name, bool $approved = true): void
    {
        $resolution = DB::table('board_resolutions')->insertGetId([
            'reference' => "TEST-RES-{$language}", 'kind' => 'source_approval', 'title' => 'TEST', 'summary' => 'TEST', 'decided_on' => now()->toDateString(),
            'votes' => 'TEST', 'minutes_reference' => 'TEST', 'recorded_by' => $this->admin->id, 'created_at' => now(),
        ]);
        $source = DB::table('content_sources')->insertGetId([
            'kind' => 'translation', 'name' => "TEST SOURCE {$language}", 'attribution' => "TEST attribution {$language}", 'language' => $language,
            'status' => $approved ? 'approved' : 'proposed', 'board_resolution_id' => $approved ? $resolution : null,
            'licence_confirmed_at' => $approved ? now() : null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $edition = DB::table('quran_editions')->insertGetId([
            'content_source_id' => $source, 'kind' => 'translation', 'code' => "test-{$language}", 'name' => $name, 'language' => $language,
            'file_checksum' => str_repeat('b', 64), 'row_count' => 3, 'imported_by' => $this->admin->id, 'imported_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([1, 2, 3] as $ayah) {
            DB::table('quran_translations')->insert(['quran_edition_id' => $edition, 'surah' => 1, 'ayah' => $ayah, 'text' => "placeholder {$language} translation 1:{$ayah}"]);
        }
    }

    /** Test surah row for the picker; the name is test text, not the Tanzil metadata. */
    private function addTestSurah(): void
    {
        DB::table('quran_surahs')->insert([
            'surah' => 1, 'ayah_count' => 3, 'name_ar' => 'test name ar', 'name_transliteration' => 'Test-Surah', 'name_en' => 'Test Surah',
            'revelation_type' => 'Meccan', 'revelation_order' => 1, 'rukus' => 1, 'source' => 'Tanzil Project', 'source_version' => '9.9',
            'file_checksum' => str_repeat('a', 64), 'imported_at' => now(),
        ]);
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
