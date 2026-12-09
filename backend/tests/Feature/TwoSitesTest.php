<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lisan Pro and Lisan Quran are two websites on one backend, chosen by request host.
 */
class TwoSitesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        config([
            'lisan.app_hosts' => ['pro' => ['pro.lisan.test'], 'quran' => ['quran.lisan.test']],
            'lisan.app_urls' => ['pro' => 'http://pro.lisan.test', 'quran' => 'http://quran.lisan.test'],
        ]);
    }

    public function test_each_host_gets_its_own_site_and_home_page(): void
    {
        $this->get('http://pro.lisan.test/')->assertOk()
            ->assertSee('data-app="pro"', false)->assertSee('at work.')->assertDontSee('you recite.');

        $this->get('http://quran.lisan.test/')->assertOk()
            ->assertSee('data-app="quran"', false)->assertSee('you recite.')->assertDontSee('at work.');

        $this->getJson('http://quran.lisan.test/api/v1/app-profile')->assertJsonPath('data.variant', 'quran');
    }

    public function test_unknown_host_falls_back_to_the_combined_chooser(): void
    {
        $this->get('http://other.test/')->assertOk()->assertSee('data-app="combined"', false)
            ->assertSee('http://pro.lisan.test', false)->assertSee('http://quran.lisan.test', false);
    }

    public function test_pages_of_the_other_track_redirect_to_the_sister_site(): void
    {
        $this->get('http://pro.lisan.test/tracks/quran')->assertRedirect('http://quran.lisan.test/tracks/quran');
        $this->get('http://quran.lisan.test/courses/business-arabic-foundations')
            ->assertRedirect('http://pro.lisan.test/courses/business-arabic-foundations');

        $this->get('http://pro.lisan.test/tracks/professionals')->assertOk();
        $this->get('http://quran.lisan.test/tracks/quran')->assertOk();
    }

    public function test_other_track_is_404_when_no_sister_url_is_configured(): void
    {
        config(['lisan.app_urls' => ['pro' => null, 'quran' => null]]);

        $this->get('http://pro.lisan.test/tracks/quran')->assertNotFound();
    }
}
