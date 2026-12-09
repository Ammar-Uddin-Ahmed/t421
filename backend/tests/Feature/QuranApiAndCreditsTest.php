<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuranApiAndCreditsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.quran_reader' => true]);
    }

    private function seedAyat(int $surah, int $count): void
    {
        $rows = [];
        for ($ayah = 1; $ayah <= $count; $ayah++) {
            $rows[] = ['surah' => $surah, 'ayah' => $ayah, 'text' => "test ayah {$surah}:{$ayah}", 'source' => 'Tanzil Project', 'source_version' => '9.9', 'file_checksum' => str_repeat('a', 64), 'imported_at' => now()];
        }
        DB::table('quran_ayat')->insert($rows);
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/v1/quran/surahs')->assertUnauthorized();
        $this->getJson('/api/v1/quran/ayat?surah=1')->assertUnauthorized();
    }

    public function test_empty_tables_return_empty_lists_with_source_block(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/quran/surahs')->assertOk()->assertJsonPath('data', [])
            ->assertJsonPath('source', ['name' => 'Tanzil Project', 'url' => 'https://tanzil.net', 'version' => null, 'license' => 'CC BY 3.0']);
        $this->getJson('/api/v1/quran/ayat?surah=1')->assertOk()->assertJsonPath('data', [])->assertJsonPath('source.name', 'Tanzil Project');
    }

    public function test_ayat_range_shape_and_source_block(): void
    {
        $this->seedAyat(1, 5);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/quran/ayat?surah=1&from=2&to=3')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', ['surah' => 1, 'ayah' => 2, 'text' => 'test ayah 1:2', 'bismillah' => null])
            ->assertJsonPath('source', ['name' => 'Tanzil Project', 'url' => 'https://tanzil.net', 'version' => '9.9', 'license' => 'CC BY 3.0']);
    }

    public function test_ayat_requests_are_validated_and_capped_at_50(): void
    {
        $this->seedAyat(2, 120);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/quran/ayat')->assertUnprocessable();
        $this->getJson('/api/v1/quran/ayat?surah=115')->assertUnprocessable();
        $this->getJson('/api/v1/quran/ayat?surah=2&from=5&to=3')->assertUnprocessable();
        $this->getJson('/api/v1/quran/ayat?surah=2&from=1&to=51')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/api/v1/quran/ayat?surah=2&from=1&to=50')->assertOk()->assertJsonCount(50, 'data');
        $this->getJson('/api/v1/quran/ayat?surah=2&from=10')->assertOk()->assertJsonCount(50, 'data');
    }

    public function test_surahs_list_leaves_out_missing_metadata_fields(): void
    {
        DB::table('quran_surahs')->insert(['surah' => 1, 'ayah_count' => 7, 'name_en' => 'test name', 'source' => 'Tanzil Project', 'file_checksum' => str_repeat('b', 64), 'imported_at' => now()]);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/quran/surahs')->assertOk()
            ->assertJsonPath('data.0', ['surah' => 1, 'ayah_count' => 7, 'name_en' => 'test name']);
    }

    public function test_there_are_no_write_endpoints(): void
    {
        Sanctum::actingAs(User::factory()->create());

        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->{$method.'Json'}('/api/v1/quran/ayat')->assertStatus(405);
            $this->{$method.'Json'}('/api/v1/quran/surahs')->assertStatus(405);
        }
    }

    public function test_credits_page_shows_credit_line_and_link_without_data_file(): void
    {
        config(['quran.data_file' => sys_get_temp_dir().'/missing-quran-file.xml']);

        $this->get(route('credits'))->assertOk()
            ->assertSee('About and credits')
            ->assertSee('Quran text: Tanzil Project, tanzil.net (CC BY 3.0)')
            ->assertSee('href="https://tanzil.net"', false)
            ->assertDontSee('data-quran-notice', false);
    }

    public function test_credits_page_shows_file_header_notice_verbatim_when_file_exists(): void
    {
        $file = sys_get_temp_dir().'/quran-credits-'.bin2hex(random_bytes(4)).'.xml';
        file_put_contents($file, "<!--\n Placeholder notice line 1\n Placeholder <notice> line 2\n-->\n<quran></quran>");
        config(['quran.data_file' => $file]);

        try {
            $this->get(route('credits'))->assertOk()
                ->assertSee('data-quran-notice', false)
                ->assertSee('Placeholder notice line 1')
                ->assertSee('Placeholder &lt;notice&gt; line 2', false);
        } finally {
            unlink($file);
        }
    }

    public function test_footer_links_to_credits(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('credits'), false);
    }
}
