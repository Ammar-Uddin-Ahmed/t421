<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The design v2 component showcase is a local-only page.
 */
class UiKitPageTest extends TestCase
{
    public function test_ui_kit_route_is_not_registered_outside_the_local_environment(): void
    {
        $this->assertNotSame('local', app()->environment());
        $this->assertFalse(Route::has('dev.ui-kit'));
        $this->get('/dev/ui-kit')->assertNotFound();
    }

    public function test_ui_kit_route_registration_is_guarded_by_the_local_environment(): void
    {
        $source = file_get_contents(base_path('routes/web.php'));

        $this->assertMatchesRegularExpression("/if \(app\(\)->environment\('local'\)\) \{\s+Route::get\('\/dev\/ui-kit'/", $source);
    }

    public function test_ui_kit_page_renders_every_component_in_both_directions_and_themes(): void
    {
        $this->app['env'] = 'local';
        Route::middleware('web')->group(base_path('routes/web.php'));
        Route::getRoutes()->refreshNameLookups();

        $response = $this->get('/dev/ui-kit')->assertOk();

        $response->assertSee('dir="rtl"', false)
            ->assertSee('dir="ltr"', false)
            ->assertDontSee('data-theme="dark"', false)
            ->assertSee('data-theme="light"', false)
            ->assertSee('role="switch"', false)
            ->assertSee('role="progressbar"', false)
            ->assertSee('role="tablist"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('role="group"', false)
            ->assertDontSee('role="radiogroup"', false)
            ->assertSee('type="radio"', false)
            ->assertSee('scope="col"', false)
            ->assertSee('aria-label="Home"', false)
            ->assertSee('Continue')
            ->assertSee('تابع')
            ->assertSee('Bilal H.')
            ->assertDontSee('Dark (not in design)')
            ->assertSee('Enter a valid email address');
    }
}
