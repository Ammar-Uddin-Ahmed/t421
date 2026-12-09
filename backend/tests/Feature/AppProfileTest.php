<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_quran_profile_is_emerald_with_the_mobile_value(): void
    {
        config(['lisan.app' => 'quran']);

        $this->getJson('/api/v1/app-profile')->assertOk()
            ->assertJsonPath('data.name', 'Lisan Quran')->assertJsonPath('data.accent', 'emerald')->assertJsonPath('data.accent_hex', '#187A56');
        $this->get('/login')->assertSee('data-app="quran"', false);
    }

    public function test_pro_profile_is_teal_with_the_mobile_value_and_unknown_falls_back(): void
    {
        config(['lisan.app' => 'pro']);
        $this->getJson('/api/v1/app-profile')->assertJsonPath('data.name', 'Lisan Pro')->assertJsonPath('data.accent_hex', '#3A5A50');
        $this->get('/login')->assertSee('data-app="pro"', false);

        config(['lisan.app' => 'nonsense']);
        $this->getJson('/api/v1/app-profile')->assertJsonPath('data.variant', 'combined');
        $this->get('/login')->assertSee('data-app="combined"', false);
    }

    public function test_web_accents_match_the_mobile_app_config(): void
    {
        $css = strtolower(file_get_contents(resource_path('css/app.css')));
        $mobile = file_get_contents(base_path('../mobile/app.config.js'));

        foreach (['pro' => '--pro-accent', 'quran' => '--quran-accent'] as $variant => $var) {
            $this->assertMatchesRegularExpression("/{$variant}: \{[^}]*accent: '(#[0-9A-Fa-f]{6})'/", $mobile);
            preg_match("/{$variant}: \{[^}]*accent: '(#[0-9A-Fa-f]{6})'/", $mobile, $m);
            $this->assertStringContainsString("{$var}: ".strtolower($m[1]).';', $css);
            $this->assertSame(strtoupper($m[1]), config("lisan.apps.{$variant}.accent_hex"));
        }
    }
}
