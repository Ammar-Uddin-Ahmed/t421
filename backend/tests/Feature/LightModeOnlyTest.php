<?php

namespace Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LightModeOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_stylesheet_has_no_dark_palette(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringNotContainsString("[data-theme='dark']", $css);
        $this->assertStringNotContainsString('color-scheme: dark', $css);
    }

    public function test_the_home_page_is_light_only_with_no_theme_switch(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="color-scheme" content="light">', false)
            ->assertDontSee('lisan-theme', false)
            ->assertDontSee('Switch to dark mode');
    }

    public function test_filament_panels_have_dark_mode_disabled(): void
    {
        foreach (['admin', 'tutor'] as $id) {
            $this->assertFalse(Filament::getPanel($id)->hasDarkMode());
        }
    }
}
