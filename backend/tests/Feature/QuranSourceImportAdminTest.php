<?php

namespace Tests\Feature;

use App\Filament\Resources\ContentSources\Pages\ListContentSources;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\SeedsQuranStudy;
use Tests\TestCase;

/**
 * Quran data imports from the admin panel (staging and live have no server command): a data file, or recitation from a
 * link pattern. Only an approved source with a written licence can import. Fixtures are fake.
 */
class QuranSourceImportAdminTest extends TestCase
{
    use RefreshDatabase;
    use SeedsQuranStudy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFakeQuran();
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_recitation_is_imported_from_a_link_pattern_for_every_ayah(): void
    {
        $source = $this->quranSource('recitation_audio');

        Livewire::test(ListContentSources::class)
            ->callTableAction('importRecitationPattern', $source, ['code' => 'test-pattern', 'name' => 'TEST reciter', 'pattern' => 'https://audio.example.test/{surah}{ayah}.mp3'])
            ->assertHasNoTableActionErrors()
            ->assertNotified(__('Imported :rows rows.', ['rows' => 8]));

        $this->assertSame(8, DB::table('quran_recitation_files')->count());
        $this->assertSame('https://audio.example.test/002005.mp3', DB::table('quran_recitation_files')->where('surah', 2)->where('ayah', 5)->value('url'));
    }

    public function test_a_pattern_that_is_not_https_is_refused_and_nothing_is_written(): void
    {
        $source = $this->quranSource('recitation_audio');

        Livewire::test(ListContentSources::class)
            ->callTableAction('importRecitationPattern', $source, ['code' => 'test-pattern', 'name' => 'TEST', 'pattern' => 'http://audio.example.test/{surah}{ayah}.mp3'])
            ->assertNotified(__('Import refused'));
        $this->assertSame(0, DB::table('quran_recitation_files')->count());
    }

    public function test_a_data_file_is_imported_and_only_approved_licensed_sources_offer_import(): void
    {
        $source = $this->quranSource('recitation_audio');
        $unapproved = $this->quranSource('recitation_audio', approved: false);

        Livewire::test(ListContentSources::class)
            ->assertTableActionVisible('importData', $source)
            ->assertTableActionHidden('importData', $unapproved)
            ->assertTableActionHidden('importRecitationPattern', $unapproved)
            ->callTableAction('importData', $source, ['file' => UploadedFile::fake()->createWithContent('recitation.json', file_get_contents($this->fixture('recitation')))])
            ->assertHasNoTableActionErrors()
            ->assertNotified(__('Imported :rows rows.', ['rows' => 2]));

        $this->assertSame(2, DB::table('quran_recitation_files')->count());
    }
}
