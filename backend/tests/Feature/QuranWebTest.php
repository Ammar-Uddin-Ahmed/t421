<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Models\ChildProfile;
use App\Models\GuardianConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsQuranStudy;
use Tests\TestCase;

/** Quran website study pages: flags, never on the Pro site, honest empty states, approved layers, bookmarks and hifz. */
class QuranWebTest extends TestCase
{
    use RefreshDatabase;
    use SeedsQuranStudy;

    private const QURAN = 'http://quran.lisan.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.app_hosts' => ['pro' => ['pro.lisan.test'], 'quran' => ['quran.lisan.test']]]);
        $this->seedFakeQuran();
    }

    private function adult(): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => AgeBand::Adult]);

        return $user;
    }

    public function test_pages_are_hidden_while_the_flag_is_off_and_never_shown_on_the_pro_site(): void
    {
        $user = $this->adult();
        $this->actingAs($user)->get(self::QURAN.'/quran')->assertNotFound();

        config(['lisan.features.quran_reader' => true]);
        $this->actingAs($user)->get(self::QURAN.'/quran')->assertOk()->assertSee('Test One');
        $this->actingAs($user)->get('http://pro.lisan.test/quran')->assertNotFound();
        $this->actingAs($user)->get(self::QURAN.'/quran/hifz')->assertNotFound();
        $this->actingAs($user)->get(self::QURAN.'/quran/qaida')->assertNotFound();
        $this->actingAs($user)->get(self::QURAN.'/quran/duas')->assertNotFound();
    }

    public function test_reader_shows_tanzil_text_and_honest_empty_states_until_sources_are_approved(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $user = $this->adult();

        $this->actingAs($user)->get(self::QURAN.'/quran/surah/2')->assertOk()
            ->assertSee('test ayah 2:3')->assertSee('No approved source yet')->assertSee('data-testid="audio-empty"', false)
            ->assertSee(config('quran.credit_line'));
        $this->actingAs($user)->get(self::QURAN.'/quran/surah/1/tafsir/1')->assertOk()->assertSee('data-testid="tafsir-empty"', false);
        $this->actingAs($user)->get(self::QURAN.'/quran/page/1')->assertOk()->assertSee('data-testid="mushaf-empty"', false);
        $this->actingAs($user)->get(self::QURAN.'/quran/sources')->assertOk()->assertSee(str_repeat('a', 64))->assertSee('data-testid="sources-empty"', false);
        $this->actingAs($user)->get(self::QURAN.'/quran/tajweed')->assertOk()->assertSee('The tajweed course has not been set up yet.');
        $this->actingAs($user)->get(self::QURAN.'/quran/surah/1?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('لا يوجد مصدر معتمد بعد');
    }

    public function test_approved_translation_and_tafsir_are_shown_with_their_named_source(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $user = $this->adult();
        $this->artisan('quran:import-translation', ['source' => $this->quranSource('translation')->id, 'file' => $this->fixture('translation')])->assertSuccessful();
        $this->artisan('quran:import-tafsir', ['source' => $this->quranSource('tafsir')->id, 'file' => $this->fixture('tafsir')])->assertSuccessful();

        $this->actingAs($user)->get(self::QURAN.'/quran/surah/1?translation=test-translation-en')->assertOk()
            ->assertSee('PLACEHOLDER TRANSLATION TEXT 1:2')->assertSee('TEST attribution for translation');
        $this->actingAs($user)->get(self::QURAN.'/quran/surah/1/tafsir/2?level=detailed')->assertOk()
            ->assertSee('PLACEHOLDER DETAILED TAFSIR 1:1-2')->assertSee('TEST AUTHOR');
    }

    public function test_bookmarks_and_notes_on_the_website(): void
    {
        config(['lisan.features.quran_reader' => true]);
        $user = $this->adult();

        $this->actingAs($user)->post(self::QURAN.'/quran/bookmarks', ['surah' => 2, 'ayah' => 3])->assertRedirect();
        $this->actingAs($user)->post(self::QURAN.'/quran/bookmarks', ['surah' => 2, 'ayah' => 3, 'note' => 'TEST NOTE', 'back' => 'bookmarks'])->assertRedirect(route('quran.bookmarks'));
        $this->actingAs($user)->get(self::QURAN.'/quran/bookmarks')->assertOk()->assertSee('2:3')->assertSee('TEST NOTE');
        $this->actingAs($user)->delete(self::QURAN.'/quran/bookmarks/2/3')->assertRedirect();
        $this->assertDatabaseCount('quran_bookmarks', 0);
    }

    public function test_hifz_tracker_and_test_on_the_website_and_the_parent_view(): void
    {
        config(['lisan.features.quran_reader' => true, 'lisan.features.hifz_tools' => true]);
        $user = $this->adult();

        $this->actingAs($user)->post(self::QURAN.'/quran/hifz', ['surah' => 2, 'memorised_to' => 2])->assertRedirect();
        $this->actingAs($user)->get(self::QURAN.'/quran/hifz')->assertOk()->assertSee('data-testid="hifz-surah-2"', false)->assertSee('100% strong');
        $this->actingAs($user)->get(self::QURAN.'/quran/hifz/test?mode=hidden&surah=2')->assertOk()->assertSee('data-testid="hifz-answer"', false);
        $this->actingAs($user)->post(self::QURAN.'/quran/hifz/attempts', ['mode' => 'hidden', 'surah' => 2, 'ayah' => 1, 'grade' => 'good'])->assertRedirect(route('quran.hifz'));

        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        $this->actingAs($parent)->post(self::QURAN."/parent/children/{$child->id}/hifz", ['surah' => 1, 'memorised_to' => 2])->assertSessionHasErrors('hifz');
        GuardianConsent::factory()->create(['child_profile_id' => $child->id]);
        $this->actingAs($parent)->post(self::QURAN."/parent/children/{$child->id}/hifz", ['surah' => 1, 'memorised_to' => 2])->assertSessionHasNoErrors();
        $this->actingAs($parent)->get(self::QURAN."/parent/children/{$child->id}/hifz")->assertOk()->assertSee('data-testid="hifz-surah-1"', false);
        $this->actingAs(User::factory()->parent()->create())->get(self::QURAN."/parent/children/{$child->id}/hifz")->assertForbidden();
    }

    public function test_qaida_makharij_and_duas_pages(): void
    {
        config(['lisan.features.quran_reader' => true, 'lisan.features.qaida' => true, 'lisan.features.duas_adhkar' => true]);
        $user = $this->adult();

        $this->actingAs($user)->get(self::QURAN.'/quran/qaida')->assertOk()->assertSee('data-testid="qaida-shadda"', false);
        $this->actingAs($user)->get(self::QURAN.'/quran/makharij')->assertOk()->assertSee('<svg', false)->assertSee('The throat');
        $this->actingAs($user)->get(self::QURAN.'/quran/duas')->assertOk()->assertSee('data-testid="duas-empty"', false);
    }
}
