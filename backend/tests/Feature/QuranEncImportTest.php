<?php

namespace Tests\Feature;

use App\Filament\Resources\ContentImports\Pages\ListContentImports;
use App\Models\ContentImport;
use App\Models\ContentSource;
use App\Models\QuranEdition;
use App\Models\User;
use App\Services\QuranStudyService;
use App\Services\QuranTranslationFetcher;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\SeedsQuranStudy;
use Tests\TestCase;

/**
 * Quran translations from QuranEnc (owner decision 6, ground rule 3): a whole translation is fetched, checked ayah by
 * ayah against the Tanzil text, imported only into a translation source the board approved with a confirmed licence,
 * and its checksum pinned. The text and footnotes are QuranEnc's, unchanged. QuranEnc is faked and every value is test
 * text; the Quran is the two-surah fake from SeedsQuranStudy.
 */
class QuranEncImportTest extends TestCase
{
    use RefreshDatabase;
    use SeedsQuranStudy;

    private User $admin;

    private ContentSource $source;

    /** How the fake QuranEnc answers: 'ok', 'extra' (an ayah the Quran does not have), 'changed' (QuranEnc updated the text) or 'down'. */
    private string $quranEnc = 'ok';

    private bool $fakeInstalled = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFakeQuran();
        $this->admin = User::factory()->admin()->create();
        $this->source = $this->quranSource('translation');
    }

    /** Http::fake keeps its first callback, so later tests change $this->quranEnc instead of faking again. */
    private function fakeQuranEnc(string $variant = 'ok'): void
    {
        $this->quranEnc = $variant;
        if ($this->fakeInstalled) {
            return;
        }
        $this->fakeInstalled = true;
        Http::fake(function (Request $request) {
            $variant = $this->quranEnc;
            if ($variant === 'down') {
                return Http::response('down', 503);
            }
            if (str_contains($request->url(), 'translations/list')) {
                return Http::response(['translations' => [
                    ['key' => 'english_test', 'direction' => 'ltr', 'language_iso_code' => 'en', 'version' => '1.0.1', 'title' => 'TEST English translation', 'description' => 'TEST'],
                    ['key' => 'urdu_test', 'direction' => 'rtl', 'language_iso_code' => 'ur', 'version' => '1.1.3', 'title' => 'TEST Urdu translation', 'description' => 'TEST'],
                ]]);
            }
            if (preg_match('#translation/sura/([a-z_]+)/(\d+)$#', $request->url(), $m)) {
                $count = [1 => 3, 2 => 5][(int) $m[2]] ?? 0;
                if ($variant === 'extra' && (int) $m[2] === 2) {
                    $count = 6;
                }
                $result = [];
                for ($a = 1; $a <= $count; $a++) {
                    $result[] = [
                        'id' => (string) $a, 'sura' => $m[2], 'aya' => (string) $a, 'arabic_text' => 'TEST',
                        'translation' => "TEST {$m[1]} meaning {$m[2]}:{$a}".($variant === 'changed' ? ' (revised)' : '').($a === 2 ? ' [1]' : ''),
                        'footnotes' => $a === 2 ? "[1] TEST footnote {$m[2]}:{$a}\r\nsecond line" : '',
                    ];
                }

                return Http::response(['result' => $result]);
            }

            return Http::response([], 404);
        });
    }

    private function start(string $key = 'english_test', ?int $sourceId = null): ContentImport
    {
        return app(QuranTranslationFetcher::class)->start($this->admin, $sourceId ?? $this->source->id, $key)->fresh();
    }

    public function test_a_whole_translation_is_imported_unchanged_with_its_footnotes_and_its_checksum_pinned(): void
    {
        Storage::fake('local');
        $this->fakeQuranEnc();

        $import = $this->start();

        $this->assertSame([ContentImport::STATUS_DONE, 8, 8], [$import->status, $import->total_rows, $import->created_count]);
        $this->assertSame('quranenc-english_test', $import->options['edition']);
        $edition = QuranEdition::query()->sole();
        $this->assertSame(['quranenc-english_test', 'TEST English translation', 'en', 8], [$edition->code, $edition->name, $edition->language, $edition->row_count]);
        $this->assertSame($import->options['checksum'], $this->source->fresh()->checksum, 'the first import pins the checksum on the source');
        $row = DB::table('quran_translations')->where('surah', 2)->where('ayah', 2)->sole();
        $this->assertSame(['TEST english_test meaning 2:2 [1]', "[1] TEST footnote 2:2\nsecond line"], [$row->text, $row->footnotes]);
        $this->assertNull(DB::table('quran_translations')->where('surah', 2)->where('ayah', 1)->value('footnotes'));
        $this->assertSame([], Storage::disk('local')->allFiles('quran-imports'), 'the working file is removed');
    }

    public function test_the_reader_shows_the_translation_and_its_footnotes(): void
    {
        $this->fakeQuranEnc();
        $this->start();

        $verses = app(QuranStudyService::class)->verses(2, 1, 3, ['translation' => 'quranenc-english_test'])['verses'];

        $this->assertSame('TEST english_test meaning 2:2 [1]', $verses[1]['translation']);
        $this->assertSame("[1] TEST footnote 2:2\nsecond line", $verses[1]['translation_footnotes']);
        $this->assertNull($verses[0]['translation_footnotes']);
    }

    public function test_fetching_the_same_version_again_replaces_it_and_a_changed_version_is_refused(): void
    {
        $this->fakeQuranEnc();
        $this->start();
        $this->assertSame(ContentImport::STATUS_DONE, $this->start()->status, 'same text, same checksum');
        $this->assertDatabaseCount('quran_translations', 8);

        $this->fakeQuranEnc('changed');
        $refused = $this->start();

        $this->assertSame([ContentImport::STATUS_FAILED, 'quran_refused'], [$refused->status, $refused->error]);
        $this->assertStringContainsString('checksum', strtolower($refused->row_errors[0]['message']));
        $this->assertSame(0, DB::table('quran_translations')->where('text', 'like', '%revised%')->count(), 'nothing changed');
    }

    public function test_a_translation_that_does_not_match_the_quran_text_imports_nothing(): void
    {
        $this->fakeQuranEnc('extra');

        $import = $this->start();

        $this->assertSame([ContentImport::STATUS_FAILED, 'quran_refused'], [$import->status, $import->error]);
        $this->assertGreaterThan(0, $import->failed_count);
        $this->assertStringContainsString('2:6', collect($import->row_errors)->pluck('message')->implode(' '));
        $this->assertDatabaseCount('quran_translations', 0);
        $this->assertDatabaseCount('quran_editions', 0);
    }

    public function test_only_an_admin_an_approved_licensed_translation_source_and_a_listed_translation_are_accepted(): void
    {
        $this->fakeQuranEnc();
        $fetcher = app(QuranTranslationFetcher::class);
        $unlicensed = $this->quranSource('translation', licensed: false);
        $tafsir = $this->quranSource('tafsir');

        foreach ([
            [User::factory()->create(), $this->source->id, 'english_test'],
            [$this->admin, $unlicensed->id, 'english_test'],
            [$this->admin, $tafsir->id, 'english_test'],
            [$this->admin, $this->source->id, 'not_a_translation'],
        ] as [$user, $sourceId, $key]) {
            try {
                $fetcher->start($user, $sourceId, $key);
                $this->fail("accepted {$sourceId} {$key}");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame([$this->source->id => $this->source->name], $fetcher->sourceOptions());
        $this->assertDatabaseCount('content_imports', 0);
    }

    public function test_when_quranenc_is_down_nothing_is_started_and_a_failed_fetch_writes_nothing(): void
    {
        $this->fakeQuranEnc('down');
        try {
            $this->start();
            $this->fail('started while QuranEnc was down');
        } catch (ValidationException $e) {
            $this->assertSame(__('content_imports.errors.quranenc_unavailable'), collect($e->errors())->flatten()->first());
        }
        $this->assertDatabaseCount('content_imports', 0);

        $this->fakeQuranEnc();
        app(QuranTranslationFetcher::class)->translationOptions();
        $this->fakeQuranEnc('down');
        $import = $this->start();
        $this->assertSame([ContentImport::STATUS_FAILED, 'quranenc_unavailable'], [$import->status, $import->error]);
        $this->assertDatabaseCount('quran_translations', 0);
    }

    public function test_admin_fetches_a_translation_from_the_content_imports_page(): void
    {
        $this->fakeQuranEnc();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListContentImports::class)
            ->callAction('fetch_quranenc', ['content_source_id' => $this->source->id, 'key' => 'urdu_test'])
            ->assertHasNoActionErrors()
            ->assertNotified(__('content_imports.quranenc_queued'));

        $this->assertSame('quranenc-urdu_test', QuranEdition::query()->sole()->code);
        Livewire::test(ListContentImports::class)->assertSee('QuranEnc: TEST Urdu translation v1.1.3')->assertSee(__('content_imports.quran_translation'));
    }
}
