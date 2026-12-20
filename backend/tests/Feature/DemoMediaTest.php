<?php

namespace Tests\Feature;

use App\Console\Commands\SeedLessonDemo;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * DEMO lesson videos are served through Laravel so the browser can seek (HTTP Range), and never in production.
 */
class DemoMediaTest extends TestCase
{
    private string $file = 'zz-test-demo-media.mp4';

    protected function setUp(): void
    {
        parent::setUp();
        File::ensureDirectoryExists(SeedLessonDemo::videoPath());
        File::put(SeedLessonDemo::videoPath($this->file), str_repeat('0123456789', 100));
    }

    protected function tearDown(): void
    {
        File::delete(SeedLessonDemo::videoPath($this->file));
        parent::tearDown();
    }

    public function test_a_range_request_gets_partial_content_so_the_video_can_seek(): void
    {
        $response = $this->get("/demo-media/{$this->file}", ['Range' => 'bytes=100-199']);

        $response->assertStatus(206);
        $response->assertHeader('Accept-Ranges', 'bytes');
        $response->assertHeader('Content-Range', 'bytes 100-199/1000');
        $response->assertHeader('Content-Type', 'video/mp4');
    }

    public function test_a_missing_video_or_an_unsafe_name_is_not_found(): void
    {
        $this->get('/demo-media/missing.mp4')->assertNotFound();
        $this->get('/demo-media/..%2F..%2F.env')->assertNotFound();
    }

    public function test_demo_videos_are_never_served_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get("/demo-media/{$this->file}")->assertNotFound();
    }
}
