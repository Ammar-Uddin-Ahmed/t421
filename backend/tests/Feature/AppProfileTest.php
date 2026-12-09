<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_quran_profile_sets_name_accent_and_html_attribute(): void
    {
        config(['lisan.app' => 'quran']);

        $this->getJson('/api/v1/app-profile')->assertOk()
            ->assertJsonPath('data.name', 'Lisan Quran')->assertJsonPath('data.accent', 'em');
        $this->get('/login')->assertSee('data-app="quran"', false);
    }

    public function test_pro_profile_uses_teal_and_unknown_falls_back(): void
    {
        config(['lisan.app' => 'pro']);
        $this->getJson('/api/v1/app-profile')->assertJsonPath('data.name', 'Lisan Pro')->assertJsonPath('data.accent', 'teal');

        config(['lisan.app' => 'nonsense']);
        $this->getJson('/api/v1/app-profile')->assertJsonPath('data.variant', 'combined');
        $this->get('/login')->assertSee('data-app="arabic"', false);
    }
}
