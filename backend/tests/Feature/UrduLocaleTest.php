<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F-043: Urdu is an interface language on both websites and the API, laid out right to left. */
class UrduLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_language_link_switches_the_site_to_urdu_right_to_left(): void
    {
        $this->get('/lang/ur')->assertRedirect();

        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="ur" dir="rtl"', false)
            ->assertSee('لاگ اِن کریں');
    }

    public function test_the_lang_query_parameter_and_the_header_offer_urdu(): void
    {
        $this->get('/login?lang=ur')->assertSee('lang="ur"', false);

        $this->get('/login?lang=en')
            ->assertSee('<html lang="en" dir="ltr"', false)
            ->assertSee('hreflang="ur"', false)
            ->assertSee('اردو');
    }

    public function test_an_unsupported_locale_is_not_routed(): void
    {
        $this->get('/lang/fr')->assertNotFound();
    }

    public function test_a_signed_in_learner_can_choose_urdu_and_it_is_saved(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)->get('/lang/ur')->assertRedirect();

        $this->assertSame('ur', $user->fresh()->locale);
        $this->assertSame('ur', $user->fresh()->preferredLocale());
    }

    public function test_the_api_answers_in_urdu_when_the_app_asks_for_it(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'], ['Accept-Language' => 'ur'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'لاگ اِن کی تفصیلات درست نہیں ہیں۔');
    }

    public function test_the_api_accepts_urdu_as_the_profile_language(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user, 'sanctum')->patchJson('/api/v1/me', ['locale' => 'ur'])->assertOk();

        $this->assertSame('ur', $user->fresh()->locale);
    }

    public function test_every_arabic_string_has_an_urdu_string_with_the_same_placeholders(): void
    {
        $files = [lang_path('ar.json') => lang_path('ur.json'), app_path('Filament/lang/ar.json') => app_path('Filament/lang/ur.json')];

        foreach ($files as $arabicFile => $urduFile) {
            $arabic = json_decode((string) file_get_contents($arabicFile), true, flags: JSON_THROW_ON_ERROR);
            $urdu = json_decode((string) file_get_contents($urduFile), true, flags: JSON_THROW_ON_ERROR);

            $this->assertSame([], array_values(array_diff(array_keys($arabic), array_keys($urdu))), "Untranslated keys in {$urduFile}");

            foreach ($urdu as $english => $translation) {
                $this->assertSame($this->placeholders($english), $this->placeholders($translation), "Placeholders differ for \"{$english}\"");
            }
        }
    }

    public function test_every_php_language_file_has_an_urdu_copy_with_the_same_keys(): void
    {
        foreach (glob(lang_path('ar/*.php')) as $arabicFile) {
            $urduFile = lang_path('ur/'.basename($arabicFile));
            $this->assertFileExists($urduFile);
            $this->assertSame($this->keys(require $arabicFile), $this->keys(require $urduFile), basename($arabicFile));
        }

        $this->assertSame('صرف خواتین', __('enums.CohortAudience.women', [], 'ur'));
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/(?<!\w):[a-zA-Z_]+/u', $text, $matches);
        $names = array_values(array_unique($matches[0]));
        sort($names);

        return $names;
    }

    /**
     * @param  array<string, mixed>  $lines
     * @return list<string>
     */
    private function keys(array $lines, string $prefix = ''): array
    {
        $keys = [];
        foreach ($lines as $key => $value) {
            $keys = [...$keys, ...(is_array($value) ? $this->keys($value, "{$prefix}{$key}.") : ["{$prefix}{$key}"])];
        }
        sort($keys);

        return $keys;
    }
}
