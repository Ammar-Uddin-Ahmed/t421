<?php

namespace Tests\Feature;

use App\Models\QuranAyah;
use App\Services\QuranImporter;
use App\Services\QuranMatcher;
use App\Services\QuranXmlParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

/**
 * Importer tests use SYNTHETIC fixtures only (placeholder strings, never Quran text).
 */
class QuranImportTest extends TestCase
{
    use RefreshDatabase;

    /** Characters that normalisation would change: alef with hamza, fatha, tatweel, trailing and double spaces. */
    private const TRICKY = "test ayah 2:1 \u{0623}\u{064E}\u{0640}\u{0628}  end ";

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'quran_test_'.bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
        parent::tearDown();
    }

    /** Make the command use small expected totals (2 surahs, 3 ayat). The default binding is tested separately. */
    private function useSmallCounts(): void
    {
        $this->app->bind(QuranImporter::class, fn ($app) => new QuranImporter($app->make(QuranXmlParser::class), 2, 3));
    }

    /** @return array{file: string, meta: string} */
    private function writeFixtures(int $metaAyasForSurahTwo = 1, bool $checksum = true, ?string $tamperAfterChecksum = null): array
    {
        $file = $this->dir.DIRECTORY_SEPARATOR.'text.xml';
        $meta = $this->dir.DIRECTORY_SEPARATOR.'meta.xml';
        $text = '<!-- Tanzil Quran Text (placeholder) / Copyright notice placeholder -->'."\n"
            .'<quran type="text" version="9.9">'
            .'<sura index="1"><aya index="1" text="test ayah 1:1" bismillah="test bismillah"/><aya index="2" text="test ayah 1:2"/></sura>'
            .'<sura index="2"><aya index="1" text="'.self::TRICKY.'"/></sura>'
            .'</quran>';
        file_put_contents($file, $text);
        file_put_contents($meta, '<quran><suras><sura index="1" ayas="2" name="test name 1" tname="test tname 1" type="TestType"/>'
            .'<sura index="2" ayas="'.$metaAyasForSurahTwo.'" name="test name 2" unknown="x"/></suras></quran>');
        if ($checksum) {
            file_put_contents($file.'.sha256', hash_file('sha256', $file).'  text.xml'."\n");
        }
        if ($tamperAfterChecksum !== null) {
            file_put_contents($file, $tamperAfterChecksum, FILE_APPEND);
        }

        return ['file' => $file, 'meta' => $meta];
    }

    /** @return array<string, mixed> */
    private function cliOptions(array $paths, array $extra = []): array
    {
        return ['--file' => $paths['file'], '--meta' => $paths['meta']] + $extra;
    }

    public function test_import_stores_text_verbatim_with_source_metadata(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures();

        $this->artisan('quran:import', $this->cliOptions($paths))->assertExitCode(0);

        $this->assertSame(3, DB::table('quran_ayat')->count());
        $row = DB::table('quran_ayat')->where(['surah' => 2, 'ayah' => 1])->first();
        $this->assertSame(self::TRICKY, $row->text, 'text must be stored byte for byte');
        $this->assertSame('Tanzil Project', $row->source);
        $this->assertSame('9.9', $row->source_version);
        $this->assertSame(hash_file('sha256', $paths['file']), $row->file_checksum);
        $this->assertNotNull($row->imported_at);
        $this->assertSame('test bismillah', DB::table('quran_ayat')->where(['surah' => 1, 'ayah' => 1])->value('bismillah'));
        $this->assertNull(DB::table('quran_ayat')->where(['surah' => 1, 'ayah' => 2])->value('bismillah'));

        $surahOne = DB::table('quran_surahs')->where('surah', 1)->first();
        $this->assertSame(2, (int) $surahOne->ayah_count);
        $this->assertSame('test tname 1', $surahOne->name_transliteration);
        $this->assertNull($surahOne->name_en, 'fields absent from the metadata file stay empty');
        $this->assertNull($surahOne->rukus);
    }

    public function test_import_is_idempotent(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures();

        $this->artisan('quran:import', $this->cliOptions($paths))->assertExitCode(0);
        $this->artisan('quran:import', $this->cliOptions($paths))->assertExitCode(0);

        $this->assertSame(3, DB::table('quran_ayat')->count());
        $this->assertSame(2, DB::table('quran_surahs')->count());
    }

    public function test_default_path_enforces_114_surahs_and_6236_ayat(): void
    {
        $paths = $this->writeFixtures();

        $this->artisan('quran:import', $this->cliOptions($paths))
            ->expectsOutputToContain('expected 114')
            ->assertExitCode(1);

        $this->assertSame(0, DB::table('quran_ayat')->count());
        $this->assertSame(0, DB::table('quran_surahs')->count());
        $this->assertSame(114, (new QuranImporter(new QuranXmlParser))->expectedSurahs());
        $this->assertSame(6236, (new QuranImporter(new QuranXmlParser))->expectedAyat());
    }

    public function test_missing_checksum_file_refuses(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures(checksum: false);

        $this->artisan('quran:import', $this->cliOptions($paths))->assertExitCode(1);

        $this->assertSame(0, DB::table('quran_ayat')->count());
    }

    public function test_checksum_mismatch_refuses(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures(tamperAfterChecksum: "\n");

        $this->artisan('quran:import', $this->cliOptions($paths))
            ->expectsOutputToContain('SHA-256 mismatch')
            ->assertExitCode(1);

        $this->assertSame(0, DB::table('quran_ayat')->count());
    }

    public function test_count_mismatch_against_metadata_refuses_and_writes_nothing(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures(metaAyasForSurahTwo: 5);

        $this->artisan('quran:import', $this->cliOptions($paths))
            ->expectsOutputToContain('metadata says 5')
            ->assertExitCode(1);

        $this->assertSame(0, DB::table('quran_ayat')->count());
        $this->assertSame(0, DB::table('quran_surahs')->count());
    }

    public function test_inspect_reports_structure_and_writes_nothing(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures(checksum: false);

        $this->artisan('quran:import', $this->cliOptions($paths, ['--inspect' => true]))
            ->expectsOutputToContain('root element: <quran>')
            ->expectsOutputToContain('bismillah')
            ->expectsOutputToContain('metadata fields MISSING (left empty): name_en, revelation_order, rukus')
            ->assertExitCode(0);

        $this->assertSame(0, DB::table('quran_ayat')->count());
        $this->assertSame(0, DB::table('quran_surahs')->count());
    }

    public function test_dry_run_checks_but_writes_nothing(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures();

        $this->artisan('quran:import', $this->cliOptions($paths, ['--dry-run' => true]))->assertExitCode(0);

        $this->assertSame(0, DB::table('quran_ayat')->count());
    }

    public function test_models_are_read_only(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures();
        $this->artisan('quran:import', $this->cliOptions($paths))->assertExitCode(0);

        $ayah = QuranAyah::query()->firstOrFail();
        $ayah->text = 'changed';
        $this->expectException(LogicException::class);
        $ayah->save();
    }

    public function test_match_finds_diacritic_stripped_text_and_reports_near_miss(): void
    {
        $this->useSmallCounts();
        $paths = $this->writeFixtures();
        $this->artisan('quran:import', $this->cliOptions($paths))->assertExitCode(0);

        $stripped = 'test ayah 2:1 '."\u{0627}\u{0628}".' end';
        $this->artisan('quran:match', ['--text' => $stripped])
            ->expectsOutputToContain('exact match (after normalisation): 2:1')
            ->assertExitCode(0);

        $result = (new QuranMatcher)->match('test ayah 1:3');
        $this->assertSame([], $result['exact']);
        $this->assertNotEmpty($result['near']);
        $this->assertSame([1, 1], [$result['near'][0]['surah'], $result['near'][0]['ayah']]);
        $changed = array_values(array_filter($result['near'][0]['diff'], fn (array $segment): bool => $segment['op'] !== 'equal'));
        $this->assertSame([['op' => 'delete', 'text' => '3'], ['op' => 'insert', 'text' => '1']], $changed);

        $this->artisan('quran:match', ['--text' => 'test ayah 1:3'])
            ->expectsOutputToContain('differs by 1 character')
            ->expectsOutputToContain('U+0033')
            ->assertExitCode(0);
    }
}
