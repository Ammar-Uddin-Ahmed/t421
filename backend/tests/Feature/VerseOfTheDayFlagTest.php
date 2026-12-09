<?php

namespace Tests\Feature;

use App\Services\VerseOfTheDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerseOfTheDayFlagTest extends TestCase
{
    use RefreshDatabase;

    private function seedAyah(): void
    {
        DB::table('quran_ayat')->insert(['surah' => 1, 'ayah' => 1, 'text' => 'test ayah 1:1', 'source' => 'Tanzil Project', 'source_version' => '9.9', 'file_checksum' => str_repeat('a', 64), 'imported_at' => now()]);
    }

    public function test_verse_of_the_day_is_off_by_default_and_not_shown(): void
    {
        $this->seedAyah();

        $this->assertFalse((bool) config('lisan.features.verse_of_the_day'));
        $this->assertNull(app(VerseOfTheDay::class)->today());
        $this->get('/')->assertOk()->assertDontSee('test ayah 1:1');
    }

    public function test_it_returns_imported_text_only_when_switched_on(): void
    {
        $this->seedAyah();
        config(['lisan.features.verse_of_the_day' => true]);

        $this->assertSame('test ayah 1:1', app(VerseOfTheDay::class)->today()['text']);
    }
}
