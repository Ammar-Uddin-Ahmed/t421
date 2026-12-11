<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\ContentArea;
use App\Models\ContentItem;
use App\Models\Course;
use App\Models\QuranBookmark;
use App\Models\Track;
use App\Models\User;
use App\Services\TajweedCourse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SeedsQuranStudy;
use Tests\TestCase;

/** Quran app study API (F-001 to F-015, F-023): flags, honest empty states, approved layers, tajweed gating. */
class QuranStudyApiTest extends TestCase
{
    use RefreshDatabase;
    use SeedsQuranStudy;

    private function signIn(?AgeBand $band = AgeBand::Adult): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => $band]);
        Sanctum::actingAs($user);

        return $user;
    }

    private function import(string $command, string $kind, string $fixture): void
    {
        $this->artisan($command, ['source' => $this->quranSource($kind)->id, 'file' => $this->fixture($fixture)])->assertSuccessful();
    }

    public function test_new_flags_are_off_by_default_child_facing_and_listed_as_false_in_the_env_example(): void
    {
        $example = file_get_contents(base_path('.env.example'));
        foreach (['tajweed_colours' => 'TAJWEED_COLOURS', 'hifz_tools' => 'HIFZ_TOOLS', 'qaida' => 'QAIDA', 'duas_adhkar' => 'DUAS_ADHKAR'] as $key => $env) {
            $this->assertFalse((bool) config("lisan.features.{$key}"), $key);
            $this->assertTrue(config("lisan.flag_info.{$key}.child_facing"), $key);
            $this->assertMatchesRegularExpression("/^LISAN_FEATURE_{$env}=false\\s*$/m", $example);
        }
    }

    public function test_every_study_route_is_hidden_while_the_reader_flag_is_off(): void
    {
        $this->signIn();
        config(['lisan.features.qaida' => true, 'lisan.features.duas_adhkar' => true, 'lisan.features.hifz_tools' => true]);

        foreach (['quran/sources', 'quran/riwayat', 'quran/verses?surah=1', 'quran/tafsir?surah=1&ayah=1', 'quran/recitation?surah=1&from=1', 'quran/pages/1', 'quran/tajweed', 'me/quran/bookmarks', 'quran/qaida', 'quran/makharij', 'quran/adhkar', 'me/hifz'] as $path) {
            $this->getJson("/api/v1/{$path}")->assertNotFound();
        }
        $this->putJson('/api/v1/quran/bookmarks', ['surah' => 1, 'ayah' => 1])->assertNotFound();
    }

    public function test_qaida_adhkar_and_hifz_also_need_their_own_flag(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->signIn();

        $this->getJson('/api/v1/quran/qaida')->assertNotFound();
        $this->getJson('/api/v1/quran/makharij')->assertNotFound();
        $this->getJson('/api/v1/quran/adhkar')->assertNotFound();
        $this->getJson('/api/v1/me/hifz')->assertNotFound();
    }

    public function test_with_no_approved_source_only_the_tanzil_text_is_shown_and_every_layer_says_so(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->seedFakeQuran();
        $this->signIn();
        // A proposed, unapproved source with an edition row must still stay hidden.
        $this->quranSource('translation', approved: false);

        $verses = $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=3')->assertOk();
        $verses->assertJsonCount(3, 'data.verses')->assertJsonPath('data.verses.1.text', 'test ayah 1:2')
            ->assertJsonPath('data.verses.1.translation', null)->assertJsonPath('data.layers.translation', null)
            ->assertJsonPath('data.layers.tajweed.status', 'off')->assertJsonPath('data.text_source.name', 'Tanzil Project');

        $this->getJson('/api/v1/quran/tafsir?surah=1&ayah=1')->assertOk()->assertJsonPath('data.available', false)->assertJsonPath('data.entries', []);
        $this->getJson('/api/v1/quran/recitation?surah=1&from=1&to=2')->assertOk()->assertJsonPath('data.available', false)->assertJsonPath('data.files', []);
        $this->getJson('/api/v1/quran/pages/1')->assertOk()->assertJsonPath('data.available', false);
        $this->getJson('/api/v1/quran/riwayat')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.riwaya', 'hafs');
        $this->getJson('/api/v1/quran/sources')->assertOk()->assertJsonPath('data.text.checksum', str_repeat('a', 64))->assertJsonPath('data.editions', []);
    }

    public function test_approved_layers_appear_with_their_named_source(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->seedFakeQuran();
        $this->signIn();
        $this->import('quran:import-translation', 'translation', 'translation');
        $this->import('quran:import-tafsir', 'tafsir', 'tafsir');
        $this->import('quran:import-words', 'word_by_word', 'words');
        $this->import('quran:import-recitation', 'recitation_audio', 'recitation');
        $this->import('quran:import-mushaf', 'mushaf_layout', 'mushaf');
        $this->import('quran:import-riwaya', 'riwaya_text', 'riwaya');

        $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=2&words=1')->assertOk()
            ->assertJsonPath('data.verses.0.text', 'سَنَّ test ayah 1:1')
            ->assertJsonPath('data.verses.0.translation', 'PLACEHOLDER TRANSLATION TEXT 1:1')
            ->assertJsonPath('data.layers.translation.source.author', 'TEST AUTHOR')
            ->assertJsonPath('data.verses.0.words.0.root', 'TST');

        $this->getJson('/api/v1/quran/tafsir?surah=1&ayah=2&level=detailed')->assertOk()
            ->assertJsonPath('data.available', true)->assertJsonPath('data.levels', ['detailed', 'short'])
            ->assertJsonPath('data.entries.0.text', 'PLACEHOLDER DETAILED TAFSIR 1:1-2')->assertJsonPath('data.edition.source.author', 'TEST AUTHOR');

        $this->getJson('/api/v1/quran/recitation?surah=1&from=1&to=3&repeat=5')->assertOk()->assertJsonCount(2, 'data.files')->assertJsonPath('data.repeat', 5);
        $this->getJson('/api/v1/quran/recitation?surah=1&from=1&repeat=21')->assertUnprocessable();
        $this->getJson('/api/v1/quran/pages/1')->assertOk()->assertJsonPath('data.pages', 1)->assertJsonCount(3, 'data.segments.0.verses');

        $this->getJson('/api/v1/quran/riwayat')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=1&riwaya=test-riwaya')->assertOk()
            ->assertJsonPath('data.verses.0.text', 'PLACEHOLDER RIWAYA TEXT 1:1')->assertJsonPath('data.layers.tajweed.status', 'not_for_this_riwaya');

        $this->getJson('/api/v1/quran/sources')->assertOk()->assertJsonCount(6, 'data.editions');
    }

    public function test_a_withdrawn_source_hides_its_imported_data(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->seedFakeQuran();
        $this->signIn();
        $source = $this->quranSource('translation');
        $this->artisan('quran:import-translation', ['source' => $source->id, 'file' => $this->fixture('translation')])->assertSuccessful();

        $source->forceFill(['status' => 'withdrawn'])->save();

        $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=1')->assertOk()->assertJsonPath('data.verses.0.translation', null);
    }

    public function test_tajweed_colours_need_the_flag_and_then_board_approval_of_the_engine_or_an_approved_annotation(): void
    {
        config(['lisan.features.quran_reader' => true, 'lisan.features.tajweed_colours' => true]);
        $this->seedFakeQuran();
        $this->signIn();

        $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=1')->assertOk()
            ->assertJsonPath('data.layers.tajweed.status', 'pending_review')->assertJsonPath('data.verses.0.tajweed', null);

        // The board approves this engine version as a source.
        $this->quranSource('tajweed_engine', edition: config('quran_study.tajweed_engine_version'));
        $res = $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=1')->assertOk()->assertJsonPath('data.layers.tajweed.status', 'approved_engine');
        $pieces = $res->json('data.verses.0.tajweed');
        $this->assertSame('سَنَّ test ayah 1:1', implode('', array_column($pieces, 'text')));
        $this->assertContains('ghunnah', array_column($pieces, 'rule'));

        // An approved annotation edition takes precedence.
        $this->import('quran:import-tajweed', 'tajweed_annotation', 'tajweed');
        $res = $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=1')->assertOk()->assertJsonPath('data.layers.tajweed.status', 'approved_source');
        $this->assertSame(['text' => mb_substr('سَنَّ test ayah 1:1', 0, 4), 'rule' => 'ghunnah'], $res->json('data.verses.0.tajweed.0'));

        $this->getJson('/api/v1/quran/tajweed')->assertOk()->assertJsonCount(10, 'data.legend')->assertJsonPath('data.course.available', false);
    }

    public function test_an_engine_version_the_board_has_not_approved_is_not_used(): void
    {
        config(['lisan.features.quran_reader' => true, 'lisan.features.tajweed_colours' => true]);
        $this->seedFakeQuran();
        $this->signIn();
        $this->quranSource('tajweed_engine', edition: 'lisan-tajweed-0');
        $this->quranSource('tajweed_engine', approved: false, edition: config('quran_study.tajweed_engine_version'));

        $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=1')->assertJsonPath('data.layers.tajweed.status', 'pending_review');
    }

    public function test_bookmarks_keep_notes_for_adults_but_never_for_child_accounts(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->seedFakeQuran();
        $this->signIn();

        $this->putJson('/api/v1/quran/bookmarks', ['surah' => 1, 'ayah' => 2, 'note' => 'TEST NOTE'])->assertCreated()->assertJsonPath('data.note', 'TEST NOTE');
        $this->putJson('/api/v1/quran/bookmarks', ['surah' => 1, 'ayah' => 9])->assertUnprocessable();
        $this->getJson('/api/v1/me/quran/bookmarks')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=2')->assertJsonPath('data.verses.1.bookmarked', true)->assertJsonPath('data.verses.0.bookmarked', false);
        $this->deleteJson('/api/v1/quran/bookmarks/1/2')->assertNoContent();
        $this->assertDatabaseCount('quran_bookmarks', 0);

        $child = $this->signIn(AgeBand::from('9-12'));
        $this->putJson('/api/v1/quran/bookmarks', ['surah' => 1, 'ayah' => 1, 'note' => 'TEST NOTE'])->assertCreated()->assertJsonPath('data.note', null);
        $this->assertNull(QuranBookmark::query()->where('user_id', $child->id)->value('note'));
    }

    public function test_kids_explanations_and_adhkar_show_only_published_board_content(): void
    {
        config(['lisan.features.quran_reader' => true, 'lisan.features.duas_adhkar' => true]);
        $this->seedFakeQuran();
        $this->signIn();
        $admin = User::factory()->admin()->create();
        $make = function (ContentArea $area, string $locator, bool $published) use ($admin): ContentItem {
            $item = ContentItem::query()->create(['area' => $area, 'title_en' => "TEST {$area->value}", 'body' => ['en' => 'TEST BODY', 'ar' => 'TEST AR BODY'], 'source_locator' => $locator, 'created_by' => $admin->id]);
            if ($published) {
                $item->forceFill(['status' => 'published', 'published_at' => now()])->save();
            }

            return $item;
        };
        $make(ContentArea::KidsExplanation, '1:1-2', true);
        $make(ContentArea::KidsExplanation, '1:3', false);
        $make(ContentArea::DuaAdhkar, 'TEST COLLECTION 1', true);
        $make(ContentArea::DuaAdhkar, 'TEST COLLECTION 2', false);

        // Religious content stays hidden until its own gate is open.
        $this->getJson('/api/v1/quran/kids-explanations?surah=1&ayah=1')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/quran/adhkar')->assertOk()->assertJsonPath('available', false);

        config(['lisan.features.religious_content' => true]);
        $this->getJson('/api/v1/quran/kids-explanations?surah=1&ayah=2')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.body', 'TEST BODY');
        $this->getJson('/api/v1/quran/kids-explanations?surah=1&ayah=3')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/quran/verses?surah=1&from=1&to=3')->assertJsonPath('data.verses.1.has_kids_explanation', true)->assertJsonPath('data.verses.2.has_kids_explanation', false);
        $this->getJson('/api/v1/quran/adhkar')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.citation', 'TEST COLLECTION 1');
    }

    public function test_qaida_and_makharij_are_built_from_the_alphabet_and_own_diagram_with_no_media(): void
    {
        config(['lisan.features.quran_reader' => true, 'lisan.features.qaida' => true]);
        $this->signIn();

        $qaida = $this->getJson('/api/v1/quran/qaida')->assertOk()->assertJsonCount(7, 'data');
        $this->assertCount(28, $qaida->json('data.0.items'));
        $this->assertSame('بَ بِ بُ', $qaida->json('data.2.items.0.text'));

        $this->getJson('/api/v1/quran/makharij')->assertOk()->assertJsonPath('data.media_available', false)
            ->assertJsonCount(13, 'data.points')->assertJsonPath('data.points.11.letters', 'ف ب م و');
    }

    public function test_the_tajweed_course_is_built_unpublished_and_lessons_open_only_once_published(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $this->signIn();
        $admin = User::factory()->admin()->create();
        Track::query()->create(['code' => 'quran', 'slug' => 'quran', 'name_en' => 'Lisan Quran', 'name_ar' => 'لسان القرآن']);

        $this->artisan('quran:tajweed-course', ['--author' => $admin->email])->assertSuccessful();
        $this->artisan('quran:tajweed-course', ['--author' => $admin->email])->assertSuccessful();

        $course = Course::query()->where('slug', TajweedCourse::SLUG)->sole();
        $this->assertFalse((bool) $course->is_published);
        $this->assertSame(13, $course->lessons()->count());
        $this->assertSame(13, ContentItem::query()->where('area', ContentArea::Tajweed)->where('status', 'draft')->count());

        $outline = $this->getJson('/api/v1/quran/tajweed')->assertOk()->assertJsonPath('data.course.available', true);
        $this->assertSame(['in_review'], array_values(array_unique(array_merge(...array_map(fn ($m) => array_column($m['lessons'], 'status'), $outline->json('data.course.modules'))))));

        $item = ContentItem::query()->where('area', ContentArea::Tajweed)->where('source_locator', 'like', 'tajweed-course:ghunnah:%')->sole();
        $item->forceFill(['status' => 'published', 'published_at' => now(), 'body' => ['en' => 'TEST LESSON TEXT']])->save();
        config(['lisan.features.religious_content' => true]);

        $lessons = collect($this->getJson('/api/v1/quran/tajweed')->json('data.course.modules'))->flatMap(fn ($m) => $m['lessons']);
        $this->assertSame('TEST LESSON TEXT', $lessons->firstWhere('key', 'ghunnah')['body']);
        $this->assertSame('in_review', $lessons->firstWhere('key', 'qalqalah')['status']);
    }
}
