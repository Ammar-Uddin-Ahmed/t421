<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Locales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F-043: Urdu is a machine draft. It is offered only while the urdu flag is on (off by default), shows DRAFT, is laid
 * out right to left, and falls back to English for anything not translated yet.
 */
class UrduLocaleTest extends TestCase
{
    use RefreshDatabase;

    private function urduOn(): void
    {
        config(['lisan.features.urdu' => true]);
    }

    public function test_urdu_is_not_offered_while_the_flag_is_off(): void
    {
        $this->assertSame(['en', 'ar'], Locales::offered());

        $this->get('/lang/ur')->assertNotFound();
        $this->get('/?lang=ur')->assertOk()->assertSee('<html lang="en" dir="ltr"', false)->assertDontSee('data-draft-language', false);
        $this->get('/')->assertDontSee('hreflang="ur"', false);
    }

    public function test_the_server_refuses_urdu_as_a_saved_language_while_off(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->patchJson('/api/v1/me', ['locale' => 'ur'])->assertUnprocessable()->assertJsonValidationErrors('locale');
        $this->assertNotSame('ur', $user->fresh()->locale);
    }

    public function test_with_the_flag_on_urdu_is_right_to_left_marked_draft_and_falls_back_to_english(): void
    {
        $this->urduOn();

        $this->get('/lang/ur')->assertRedirect();
        $this->withSession(['locale' => 'ur'])->get('/login')
            ->assertOk()
            ->assertSee('<html lang="ur" dir="rtl"', false)
            ->assertSee('data-draft-language', false)
            ->assertSee('DRAFT')
            ->assertSee('خوش آمدید')  // translated: "Welcome back"
            ->assertSee('hreflang="en"', false)
            ->assertSee('hreflang="ar"', false);
        $this->withSession(['locale' => 'ur'])->get('/register')
            ->assertOk()
            ->assertSee('آپ کی عمر کتنی ہے؟')            // translated: "How old are you?"
            ->assertSee('Your first live class could be'); // not translated yet: English
    }

    public function test_with_the_flag_on_a_learner_can_save_urdu_on_the_app_and_the_website(): void
    {
        $this->urduOn();
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->patchJson('/api/v1/me', ['locale' => 'ur'])->assertOk();
        $this->assertSame('ur', $user->fresh()->locale);

        $this->actingAs($user)->get('/account')->assertOk()->assertSee('<option value="ur" lang="ur" selected>اردو (DRAFT)</option>', false);
    }

    public function test_switching_language_returns_to_the_same_page_without_an_old_lang_parameter(): void
    {
        $this->from(url('/login?lang=en&next=1'))->get('/lang/ar')->assertRedirect(url('/login?next=1'));
        $this->from('https://elsewhere.example/page')->get('/lang/ar')->assertRedirect(route('home'));
    }

    public function test_the_flag_is_registered_off_by_default_as_a_release_gate(): void
    {
        $this->assertFalse(config('lisan.features.urdu'));
        $this->assertTrue(config('lisan.flag_info.urdu.safety_gate'));
        $this->getJson('/api/v1/features')->assertOk()->assertJsonPath('data.flags.urdu', false);
    }

    public function test_every_urdu_string_is_a_known_key_and_brand_names_stay_latin(): void
    {
        $ur = json_decode((string) file_get_contents(lang_path('ur.json')), true, flags: JSON_THROW_ON_ERROR);
        $ar = json_decode((string) file_get_contents(lang_path('ar.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertEmpty(array_diff(array_keys($ur), array_keys($ar)), 'every Urdu key exists in Arabic, so it is a real string');
        $this->assertSame('Lisan Pro', $ur['Lisan Pro']);
        foreach ($ur as $key => $value) {
            preg_match_all('/:[a-z_]+/', $key, $placeholders);
            foreach ($placeholders[0] as $p) {
                $this->assertStringContainsString($p, $value, "placeholder {$p} kept in: {$key}");
            }
        }
    }
}
