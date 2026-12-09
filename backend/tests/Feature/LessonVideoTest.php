<?php

namespace Tests\Feature;

use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Models\Enrollment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Admins paste normal video links; learners get a working player, and arbitrary websites are never framed.
 */
class LessonVideoTest extends TestCase
{
    use RefreshDatabase;

    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $student = User::where('email', 'student@lisan.test')->firstOrFail();
        $this->enrollment = $student->enrollments()->with('course.lessons')->firstOrFail();
        $this->actingAs($student);
    }

    private function lessonPage(?string $videoUrl): string
    {
        $lesson = $this->enrollment->course->lessons->first();
        $lesson->forceFill(['video_url' => $videoUrl])->save();

        return $this->get(route('learn.lesson', [$this->enrollment, $lesson]))->assertOk()->getContent();
    }

    public function test_a_normal_youtube_link_plays_as_an_embed(): void
    {
        $html = $this->lessonPage('https://www.youtube.com/watch?v=dQw4w9WgXcQ');

        $this->assertStringContainsString('data-lesson-video="iframe"', $html);
        $this->assertStringContainsString('src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"', $html);
    }

    public function test_a_direct_file_plays_in_a_video_player(): void
    {
        $html = $this->lessonPage('/demo-media/demo.mp4');

        $this->assertStringContainsString('data-lesson-video="file"', $html);
        $this->assertStringContainsString('<video src="/demo-media/demo.mp4"', $html);
    }

    public function test_an_unknown_website_is_never_framed(): void
    {
        $html = $this->lessonPage('https://example.com/page');

        $this->assertStringNotContainsString('data-lesson-video', $html);
        $this->assertStringNotContainsString('example.com/page', $html);
    }

    public function test_the_api_gives_the_app_an_absolute_link_for_site_files(): void
    {
        $lesson = $this->enrollment->course->lessons->first();
        $lesson->forceFill(['video_url' => '/demo-media/demo.mp4'])->save();

        $json = $this->getJson("/api/v1/enrollments/{$this->enrollment->id}")->json();
        $this->assertStringContainsString(url('/demo-media/demo.mp4'), json_encode($json, JSON_UNESCAPED_SLASHES));
    }

    public function test_admin_form_accepts_youtube_and_rejects_other_sites(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::where('email', 'admin@lisan.test')->firstOrFail());
        $lesson = $this->enrollment->course->lessons->first();

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->fillForm(['video_url' => 'https://example.com/page'])
            ->call('save')
            ->assertHasFormErrors(['video_url']);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->fillForm(['video_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('https://youtu.be/dQw4w9WgXcQ', $lesson->fresh()->video_url);
    }
}
