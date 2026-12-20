<?php

namespace Tests\Feature;

use App\Models\ChildProfile;
use App\Models\GuardianConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The Quran reader in the web parent portal. Fixtures are clearly fake strings, never real verses. */
class ParentQuranReaderWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.quran_reader' => true]);

        DB::table('quran_surahs')->insert(['surah' => 1, 'ayah_count' => 25, 'name_en' => 'test surah one', 'source' => 'Tanzil Project', 'file_checksum' => str_repeat('b', 64), 'imported_at' => now()]);
        DB::table('quran_ayat')->insert(array_map(fn (int $a): array => ['surah' => 1, 'ayah' => $a, 'text' => "test ayah 1:{$a}", 'source' => 'Tanzil Project', 'source_version' => '9.9', 'file_checksum' => str_repeat('a', 64), 'imported_at' => now()], range(1, 25)));
    }

    /** @return array{0: User, 1: ChildProfile} */
    private function family(bool $consent = true): array
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        if ($consent) {
            GuardianConsent::factory()->create(['child_profile_id' => $child->id]);
        }

        return [$parent, $child];
    }

    public function test_reader_pages_are_hidden_when_the_flag_is_off(): void
    {
        config(['lisan.features.quran_reader' => false]);
        [$parent, $child] = $this->family();

        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk()->assertDontSee(route('parent.children.reader', $child));
        $this->actingAs($parent)->get("/parent/children/{$child->id}/reader")->assertNotFound();
        $this->actingAs($parent)->post("/parent/children/{$child->id}/reader", ['surah' => 1, 'ayah' => 1])->assertNotFound();
        $this->assertDatabaseCount('child_progress_events', 0);
    }

    public function test_child_page_links_to_the_reader_which_lists_surahs_then_shows_a_page_of_ayat(): void
    {
        [$parent, $child] = $this->family();

        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk()->assertSee(route('parent.children.reader', $child));
        $this->get(route('parent.children.reader', $child))->assertOk()->assertSee('test surah one');

        $this->get(route('parent.children.reader', ['child' => $child, 'surah' => 1]))
            ->assertOk()->assertSee('test ayah 1:1')->assertSee('test ayah 1:20')->assertDontSee('test ayah 1:21')->assertSee('Next page');

        $this->get(route('parent.children.reader', ['child' => $child, 'surah' => 1, 'from' => 21]))
            ->assertOk()->assertSee('test ayah 1:25')->assertDontSee('test ayah 1:20')->assertDontSee('Next page');
    }

    public function test_saving_a_place_records_progress_and_the_reader_resumes_there(): void
    {
        [$parent, $child] = $this->family();

        $this->actingAs($parent)->post(route('parent.children.reader.save', $child), ['surah' => 1, 'ayah' => 23, 'ayah_from' => 21])
            ->assertRedirect(route('parent.children.reader', ['child' => $child, 'surah' => 1, 'from' => 21]).'#ayah-23');

        $this->assertDatabaseHas('child_reading_positions', ['child_profile_id' => $child->id, 'surah' => 1, 'ayah' => 23]);
        $this->assertDatabaseHas('child_progress_events', ['child_profile_id' => $child->id, 'surah' => 1, 'ayah_from' => 21, 'ayah_to' => 23]);

        $this->get(route('parent.children.reader', $child))->assertOk()->assertSee('test ayah 1:23')->assertDontSee('test ayah 1:20');
        $this->get(route('parent.children.show', $child))->assertSee('Ayat read: 3')->assertSee('Continue reading');
    }

    public function test_saving_twice_on_the_same_page_counts_each_ayah_once(): void
    {
        [$parent, $child] = $this->family();
        $save = route('parent.children.reader.save', $child);

        $this->actingAs($parent)->post($save, ['surah' => 1, 'ayah' => 5, 'ayah_from' => 1]);
        $this->post($save, ['surah' => 1, 'ayah' => 7, 'ayah_from' => 1]);
        $this->assertDatabaseHas('child_progress_events', ['child_profile_id' => $child->id, 'ayah_from' => 6, 'ayah_to' => 7]);
        $this->get(route('parent.children.show', $child))->assertSee('Ayat read: 7');

        $this->post($save, ['surah' => 1, 'ayah' => 3, 'ayah_from' => 1]);
        $this->assertDatabaseHas('child_reading_positions', ['child_profile_id' => $child->id, 'ayah' => 3]);
        $this->get(route('parent.children.show', $child))->assertSee('Ayat read: 7');
    }

    public function test_every_ayah_has_a_disabled_speaker_until_a_recitation_source_is_approved(): void
    {
        [$parent, $child] = $this->family();

        $html = $this->actingAs($parent)->get(route('parent.children.reader', ['child' => $child, 'surah' => 1]))
            ->assertOk()->assertSee('Recitation audio is waiting for scholar approval.')->getContent();

        $this->assertSame(20, substr_count($html, 'data-recitation-pending'));
        $this->assertSame(20, substr_count($html, 'aria-disabled="true" aria-describedby="audio-note-'));
        $this->assertStringNotContainsString('<audio', $html);
    }

    public function test_saving_needs_active_consent(): void
    {
        [$parent, $child] = $this->family(consent: false);

        $this->actingAs($parent)->get(route('parent.children.reader', ['child' => $child, 'surah' => 1]))
            ->assertOk()->assertSee('test ayah 1:1')->assertDontSee('Save place');

        $this->post(route('parent.children.reader.save', $child), ['surah' => 1, 'ayah' => 2])->assertSessionHasErrors('reader');
        $this->assertDatabaseCount('child_progress_events', 0);
    }

    public function test_unknown_ayah_and_other_guardians_are_rejected(): void
    {
        [$parent, $child] = $this->family();
        [$other] = $this->family();

        $this->actingAs($parent)->post(route('parent.children.reader.save', $child), ['surah' => 1, 'ayah' => 99])->assertSessionHasErrors('reader');

        $this->actingAs($other)->get(route('parent.children.reader', $child))->assertForbidden();
        $this->actingAs($other)->post(route('parent.children.reader.save', $child), ['surah' => 1, 'ayah' => 1])->assertForbidden();
        $this->assertDatabaseCount('child_progress_events', 0);
    }
}
