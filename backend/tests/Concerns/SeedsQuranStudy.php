<?php

namespace Tests\Concerns;

use App\Models\BoardResolution;
use App\Models\ContentSource;
use Illuminate\Support\Facades\DB;

/**
 * Fake Quran data for the study-tool tests: two surahs of clearly fake text, and content sources in each state of the
 * licence register. Ayah 1:1 carries a made-up letter pair (noon with shadda) so the tajweed engine has a rule to find.
 */
trait SeedsQuranStudy
{
    protected function seedFakeQuran(): void
    {
        DB::table('quran_surahs')->insert([
            ['surah' => 1, 'ayah_count' => 3, 'name_ar' => 'TEST-AR-1', 'name_en' => 'Test One', 'name_transliteration' => 'Test One', 'source' => 'Tanzil Project', 'source_version' => '9.9', 'file_checksum' => str_repeat('a', 64), 'imported_at' => now()],
            ['surah' => 2, 'ayah_count' => 5, 'name_ar' => 'TEST-AR-2', 'name_en' => 'Test Two', 'name_transliteration' => 'Test Two', 'source' => 'Tanzil Project', 'source_version' => '9.9', 'file_checksum' => str_repeat('a', 64), 'imported_at' => now()],
        ]);
        $rows = [];
        foreach ([1 => 3, 2 => 5] as $surah => $count) {
            for ($a = 1; $a <= $count; $a++) {
                $text = $surah === 1 && $a === 1 ? "سَنَّ test ayah {$surah}:{$a}" : "test ayah {$surah}:{$a}";
                $rows[] = ['surah' => $surah, 'ayah' => $a, 'text' => $text, 'source' => 'Tanzil Project', 'source_version' => '9.9', 'file_checksum' => str_repeat('a', 64), 'imported_at' => now()];
            }
        }
        DB::table('quran_ayat')->insert($rows);
    }

    /** A source in the register. $approved adds a board resolution; $licensed confirms the licence in writing. */
    protected function quranSource(string $kind, bool $approved = true, bool $licensed = true, ?string $edition = null): ContentSource
    {
        $source = ContentSource::query()->create(['kind' => $kind, 'name' => "TEST {$kind} SOURCE", 'author' => 'TEST AUTHOR', 'edition' => $edition, 'attribution' => "TEST attribution for {$kind}", 'licence_name' => 'TEST licence']);
        if ($approved) {
            $resolution = BoardResolution::query()->create([
                'reference' => 'BR-Q-'.$source->id, 'kind' => 'sources', 'title' => 'TEST resolution', 'summary' => 'TEST',
                'decided_on' => now()->toDateString(), 'votes' => ['for' => [1, 2], 'against' => [], 'abstain' => []], 'minutes_reference' => 'TEST minutes',
            ]);
            $source->forceFill(['status' => 'approved', 'board_resolution_id' => $resolution->id])->save();
        }
        if ($licensed) {
            $source->forceFill(['licence_reference' => 'TEST licence letter', 'licence_confirmed_at' => now()])->save();
        }

        return $source->fresh();
    }

    protected function fixture(string $name): string
    {
        return base_path("tests/fixtures/quran-data/{$name}.json");
    }
}
