<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * F-095 accessibility on both websites: a skip link as the first stop for keyboard users, pointing at the main landmark,
 * in English and Arabic, and no motion for visitors who ask for less of it.
 */
class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        config(['lisan.app_hosts' => ['pro' => ['pro.lisan.test'], 'quran' => ['quran.lisan.test']]]);
    }

    /** @return array<string, array{string, string}> */
    public static function sitesAndLanguages(): array
    {
        return [
            'Lisan Pro, English' => ['pro.lisan.test', 'en'],
            'Lisan Pro, Arabic' => ['pro.lisan.test', 'ar'],
            'Lisan Quran, English' => ['quran.lisan.test', 'en'],
            'Lisan Quran, Arabic' => ['quran.lisan.test', 'ar'],
        ];
    }

    #[DataProvider('sitesAndLanguages')]
    public function test_public_pages_start_with_a_skip_link_to_the_main_landmark(string $host, string $lang): void
    {
        foreach (['/', '/login', '/register', '/third-parties', '/no-such-page'] as $path) {
            $response = $this->get("http://{$host}{$path}?lang={$lang}");
            $this->assertSkipLinkFirst($response, $lang);
        }
    }

    #[DataProvider('sitesAndLanguages')]
    public function test_signed_in_pages_start_with_a_skip_link_to_the_main_landmark(string $host, string $lang): void
    {
        $learner = User::factory()->create(['email_verified_at' => now()]);

        foreach (['/dashboard', '/account', '/leaderboard'] as $path) {
            $response = $this->actingAs($learner)->get("http://{$host}{$path}?lang={$lang}");
            $response->assertOk();
            $this->assertSkipLinkFirst($response, $lang);
        }
    }

    public function test_the_stylesheet_turns_motion_off_for_visitors_who_ask_for_less(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)\s*\{[^@]*animation-duration: 0\.01ms !important;[^@]*transition-duration: 0\.01ms !important;[^@]*scroll-behavior: auto !important;/s', $css);
        $this->assertStringContainsString('.skip-link:focus', $css);
    }

    private function assertSkipLinkFirst(TestResponse $response, string $lang): void
    {
        $html = $response->getContent();
        $label = $lang === 'ar' ? 'انتقل إلى المحتوى الرئيسي' : 'Skip to main content';

        $this->assertStringContainsString('<a href="#main" class="skip-link" data-testid="skip-link">'.$label.'</a>', $html);
        $this->assertMatchesRegularExpression('/<main id="main" tabindex="-1"/', $html);
        $this->assertSame(1, substr_count($html, 'id="main"'));

        // Nothing focusable comes before it in the body.
        $body = substr($html, strpos($html, '<body'));
        preg_match('/<(a|button|input|select|textarea)\b[^>]*>/', $body, $first);
        $this->assertStringContainsString('skip-link', $first[0] ?? '');
    }
}
