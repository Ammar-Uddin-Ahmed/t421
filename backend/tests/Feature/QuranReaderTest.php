<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\ChildProgressEvent;
use App\Models\GuardianConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Fixtures are clearly fake strings, never real verses. */
class QuranReaderTest extends TestCase
{
    use RefreshDatabase;

    private function seedAyat(): void
    {
        DB::table('quran_ayat')->insert(array_map(fn (int $a) => ['surah' => 1, 'ayah' => $a, 'text' => "test ayah 1:{$a}", 'source' => 'Tanzil Project', 'source_version' => '9.9', 'file_checksum' => str_repeat('a', 64), 'imported_at' => now()], [1, 2, 3]));
    }

    /** @return array{0: User, 1: ChildProfile} */
    private function family(bool $consent = true): array
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        if ($consent) {
            GuardianConsent::factory()->create(['child_profile_id' => $child->id]);
        }
        Sanctum::actingAs($parent);

        return [$parent, $child];
    }

    public function test_reader_flag_is_off_by_default_and_in_every_release(): void
    {
        $this->assertFalse((bool) config('lisan.features.quran_reader'));

        $example = file_get_contents(base_path('.env.example'));
        $this->assertMatchesRegularExpression('/^LISAN_FEATURE_QURAN_READER=false\s*$/m', $example);

        foreach (glob(base_path('.env.*')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/^LISAN_FEATURE_QURAN_READER=(true|1|on|yes)\s*$/mi', file_get_contents($file), basename($file));
        }
        $this->assertStringContainsString("env('LISAN_FEATURE_QURAN_READER', false)", file_get_contents(config_path('lisan.php')));
    }

    public function test_every_reader_route_is_hidden_when_the_flag_is_off(): void
    {
        [, $child] = $this->family();

        $this->getJson('/api/v1/quran/surahs')->assertNotFound();
        $this->getJson('/api/v1/quran/ayat?surah=1')->assertNotFound();
        $this->getJson("/api/v1/children/{$child->id}/reader/position")->assertNotFound();
        $this->putJson("/api/v1/children/{$child->id}/reader/position", ['surah' => 1, 'ayah' => 1])->assertNotFound();
        $this->assertDatabaseCount('child_progress_events', 0);
    }

    public function test_saving_last_read_records_a_progress_event(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->seedAyat();
        [, $child] = $this->family();

        $this->putJson("/api/v1/children/{$child->id}/reader/position", ['surah' => 1, 'ayah' => 3, 'ayah_from' => 2])->assertOk()
            ->assertJsonPath('data.surah', 1)->assertJsonPath('data.ayah', 3);
        $this->getJson("/api/v1/children/{$child->id}/reader/position")->assertOk()->assertJsonPath('data.ayah', 3);

        $event = ChildProgressEvent::firstOrFail();
        $this->assertSame([ChildProgressEvent::TYPE_QURAN_READ, 2, 3], [$event->type, $event->ayah_from, $event->ayah_to]);
        $this->getJson("/api/v1/children/{$child->id}/progress")->assertOk()->assertJsonPath('data.ayat_read', 2);
    }

    public function test_saving_twice_on_the_same_page_counts_each_ayah_once(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->seedAyat();
        [, $child] = $this->family();
        $url = "/api/v1/children/{$child->id}/reader/position";

        $this->putJson($url, ['surah' => 1, 'ayah' => 2, 'ayah_from' => 1])->assertOk();
        $this->putJson($url, ['surah' => 1, 'ayah' => 3, 'ayah_from' => 1])->assertOk();
        $this->getJson("/api/v1/children/{$child->id}/progress")->assertJsonPath('data.ayat_read', 3);
        $this->assertSame([[1, 2], [3, 3]], ChildProgressEvent::orderBy('id')->get()->map(fn ($e) => [$e->ayah_from, $e->ayah_to])->all());

        // Going back only moves the place; nothing is counted again.
        $this->putJson($url, ['surah' => 1, 'ayah' => 1, 'ayah_from' => 1])->assertOk()->assertJsonPath('data.ayah', 1);
        $this->getJson("/api/v1/children/{$child->id}/progress")->assertJsonPath('data.ayat_read', 3);
        $this->assertDatabaseCount('child_progress_events', 2);
    }

    public function test_reading_needs_active_consent(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->seedAyat();
        [, $child] = $this->family(consent: false);

        $this->putJson("/api/v1/children/{$child->id}/reader/position", ['surah' => 1, 'ayah' => 1])
            ->assertForbidden()->assertJsonPath('code', 'consent_required');
        $this->assertDatabaseCount('child_progress_events', 0);
    }

    public function test_unknown_ayah_and_other_guardians_are_rejected(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->seedAyat();
        [, $child] = $this->family();

        $this->putJson("/api/v1/children/{$child->id}/reader/position", ['surah' => 1, 'ayah' => 99])->assertUnprocessable();

        $other = ChildProfile::factory()->create();
        $this->getJson("/api/v1/children/{$other->id}/reader/position")->assertForbidden();
        $this->getJson("/api/v1/children/{$other->id}/progress")->assertForbidden();
    }
}
