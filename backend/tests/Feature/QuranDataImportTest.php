<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\QuranEdition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SeedsQuranStudy;
use Tests\TestCase;

/**
 * Owner decision 6: Quran data is imported only from a source the board approved by resolution with its licence in
 * writing, the file checksum is recorded and pinned, and a refused import writes nothing. Fixtures are placeholders.
 */
class QuranDataImportTest extends TestCase
{
    use RefreshDatabase;
    use SeedsQuranStudy;

    /** @return array<string, array{0: string, 1: string, 2: string, 3: string, 4: int}> */
    public static function kinds(): array
    {
        return [
            'translation' => ['quran:import-translation', 'translation', 'translation', 'quran_translations', 3],
            'tafsir' => ['quran:import-tafsir', 'tafsir', 'tafsir', 'quran_tafsir_entries', 2],
            'word by word' => ['quran:import-words', 'word_by_word', 'words', 'quran_words', 2],
            'recitation manifest' => ['quran:import-recitation', 'recitation_audio', 'recitation', 'quran_recitation_files', 2],
            'mushaf layout' => ['quran:import-mushaf', 'mushaf_layout', 'mushaf', 'quran_mushaf_pages', 1],
            'tajweed annotation' => ['quran:import-tajweed', 'tajweed_annotation', 'tajweed', 'quran_tajweed_marks', 1],
            'riwaya text' => ['quran:import-riwaya', 'riwaya_text', 'riwaya', 'quran_riwaya_ayat', 1],
        ];
    }

    #[DataProvider('kinds')]
    public function test_each_kind_imports_from_an_approved_licensed_source_and_records_the_checksum(string $command, string $kind, string $fixture, string $table, int $rows): void
    {
        $this->seedFakeQuran();
        $source = $this->quranSource($kind);
        $sha = hash_file('sha256', $this->fixture($fixture));

        $this->artisan($command, ['source' => $source->id, 'file' => $this->fixture($fixture)])->assertSuccessful();

        $this->assertDatabaseCount($table, $rows);
        $edition = QuranEdition::query()->sole();
        $this->assertSame([$kind, $sha, $rows], [$edition->kind->value, $edition->file_checksum, $edition->row_count]);
        $this->assertSame($sha, $source->fresh()->checksum, 'the first import pins the checksum on the source');
        $this->assertTrue(AuditLog::query()->where('action', 'quran_data.imported')->exists());
    }

    #[DataProvider('kinds')]
    public function test_each_kind_is_refused_without_board_approval_or_a_written_licence(string $command, string $kind, string $fixture, string $table): void
    {
        $this->seedFakeQuran();

        foreach ([[false, true], [true, false], [false, false]] as [$approved, $licensed]) {
            $source = $this->quranSource($kind, $approved, $licensed);
            $this->artisan($command, ['source' => $source->id, 'file' => $this->fixture($fixture)])
                ->expectsOutputToContain('not usable')->assertFailed();
        }

        $this->assertDatabaseCount($table, 0);
        $this->assertDatabaseCount('quran_editions', 0);
    }

    public function test_a_source_of_another_kind_or_a_withdrawn_source_is_refused(): void
    {
        $this->seedFakeQuran();
        $tafsirSource = $this->quranSource('tafsir');
        $this->artisan('quran:import-translation', ['source' => $tafsirSource->id, 'file' => $this->fixture('translation')])->expectsOutputToContain('not "translation"')->assertFailed();

        $withdrawn = $this->quranSource('translation');
        $withdrawn->forceFill(['status' => 'withdrawn'])->save();
        $this->artisan('quran:import-translation', ['source' => $withdrawn->id, 'file' => $this->fixture('translation')])->assertFailed();

        $this->assertDatabaseCount('quran_translations', 0);
    }

    public function test_a_file_that_differs_from_the_approved_checksum_is_refused(): void
    {
        $this->seedFakeQuran();
        $source = $this->quranSource('translation');
        $source->forceFill(['checksum' => str_repeat('b', 64)])->save();

        $this->artisan('quran:import-translation', ['source' => $source->id, 'file' => $this->fixture('translation')])
            ->expectsOutputToContain('does not match the checksum')->assertFailed();
        $this->assertDatabaseCount('quran_translations', 0);
    }

    public function test_bad_rows_refuse_the_whole_file_and_the_quran_text_must_be_imported_first(): void
    {
        $source = $this->quranSource('translation');
        $this->artisan('quran:import-translation', ['source' => $source->id, 'file' => $this->fixture('translation')])
            ->expectsOutputToContain('Import the Tanzil Quran text first')->assertFailed();

        $this->seedFakeQuran();
        $this->artisan('quran:import-translation', ['source' => $source->id, 'file' => $this->fixture('translation-bad')])
            ->expectsOutputToContain('1:9 does not exist')->expectsOutputToContain('text is required')->assertFailed();
        $this->assertDatabaseCount('quran_translations', 0);
        $this->assertNull($source->fresh()->checksum, 'a refused import pins nothing');
    }

    public function test_dry_run_writes_nothing_and_reimport_replaces_the_rows(): void
    {
        $this->seedFakeQuran();
        $source = $this->quranSource('translation');
        $args = ['source' => $source->id, 'file' => $this->fixture('translation')];

        $this->artisan('quran:import-translation', [...$args, '--dry-run' => true])->expectsOutputToContain('Dry run')->assertSuccessful();
        $this->assertDatabaseCount('quran_translations', 0);

        $this->artisan('quran:import-translation', $args)->assertSuccessful();
        $this->artisan('quran:import-translation', $args)->assertSuccessful();
        $this->assertDatabaseCount('quran_translations', 3);
        $this->assertDatabaseCount('quran_editions', 1);
        $this->assertSame('PLACEHOLDER TRANSLATION TEXT 1:2', DB::table('quran_translations')->where('ayah', 2)->value('text'));
    }

    public function test_the_register_lists_sources_with_their_state(): void
    {
        $this->quranSource('translation');
        $this->quranSource('tafsir', approved: false);

        $this->artisan('quran:sources')->expectsOutputToContain('TEST translation SOURCE')->expectsOutputToContain('NO')->assertSuccessful();
    }
}
