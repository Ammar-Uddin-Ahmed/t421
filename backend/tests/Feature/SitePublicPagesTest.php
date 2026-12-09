<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Public pages on the two websites: registration is locked to the site's own track and missing pages use the site layout.
 */
class SitePublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        config(['lisan.app_hosts' => ['pro' => ['pro.lisan.test'], 'quran' => ['quran.lisan.test']]]);
    }

    public function test_registration_on_each_site_offers_only_its_own_track(): void
    {
        $this->get('http://quran.lisan.test/register')->assertOk()
            ->assertSee('You are joining')->assertViewHas('tracks', fn ($tracks) => $tracks->pluck('code')->all() === ['quran']);

        $this->get('http://pro.lisan.test/register')->assertOk()
            ->assertViewHas('tracks', fn ($tracks) => $tracks->pluck('code')->all() === ['pro']);

        $this->get('http://other.test/register')->assertOk()
            ->assertViewHas('tracks', fn ($tracks) => $tracks->count() === 2);
    }

    public function test_missing_page_renders_the_site_404(): void
    {
        $this->get('http://quran.lisan.test/courses/does-not-exist')->assertNotFound()->assertSee('data-app="quran"', false);
    }
}
