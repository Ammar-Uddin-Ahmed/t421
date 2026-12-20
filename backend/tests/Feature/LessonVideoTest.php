<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\EnrollmentStatus;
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
        // D-3: the player is created only on click; before that the page holds no iframe and loads nothing from YouTube.
        $this->assertStringContainsString('data-video-src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertDoesNotMatchRegularExpression('#\ssrc="https://www\.youtube#', $html);
    }

    public function test_a_self_hosted_file_does_not_load_before_play(): void
    {
        $this->assertStringContainsString('preload="none"', $this->lessonPage('/demo-media/demo.mp4'));
    }

    public function test_a_vimeo_player_uses_do_not_track(): void
    {
        $this->assertStringContainsString('data-video-src="https://player.vimeo.com/video/76979871?dnt=1"', $this->lessonPage('https://vimeo.com/76979871'));
    }

    public function test_child_accounts_never_get_youtube_or_vimeo_on_web_or_api(): void
    {
        $child = User::factory()->student()->create();
        $child->studentProfile()->create(['age_band' => AgeBand::Age9To12]);
        $enrollment = $child->enrollments()->create([
            'course_id' => $this->enrollment->course_id, 'cohort_id' => $this->enrollment->cohort_id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
        $lesson = $this->enrollment->course->lessons->first();
        $this->actingAs($child);

        foreach (['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://vimeo.com/76979871'] as $link) {
            $lesson->forceFill(['video_url' => $link])->save();
            $html = $this->get(route('learn.lesson', [$enrollment, $lesson]))->assertOk()->getContent();
            $this->assertStringNotContainsString('data-lesson-video', $html);
            $this->assertStringNotContainsString('youtube', $html);
            $this->assertStringNotContainsString('vimeo', $html);
            $lessonJson = $this->actingAs($child, 'sanctum')->getJson("/api/v1/enrollments/{$enrollment->id}")->json('data.modules.0.lessons.0');
            $this->assertNull($lessonJson['video_url']);
            $this->assertNull($lessonJson['video_embed_url']);
        }

        $lesson->forceFill(['video_url' => '/demo-media/demo.mp4'])->save();
        $this->assertStringContainsString('data-lesson-video="file"', $this->get(route('learn.lesson', [$enrollment, $lesson]))->getContent());
        $this->assertSame(url('/demo-media/demo.mp4'), $this->getJson("/api/v1/enrollments/{$enrollment->id}")->json('data.modules.0.lessons.0.video_url'));
    }

    public function test_the_api_gives_the_mobile_app_an_in_app_player_link(): void
    {
        $lesson = $this->enrollment->course->lessons->first();
        $this->actingAs($this->enrollment->user, 'sanctum');
        $lessonJson = fn (): array => $this->getJson("/api/v1/enrollments/{$this->enrollment->id}")->assertOk()->json('data.modules.0.lessons.0');

        $lesson->forceFill(['video_url' => 'https://youtu.be/dQw4w9WgXcQ'])->save();
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $lessonJson()['video_embed_url']);

        $lesson->forceFill(['video_url' => 'https://vimeo.com/76979871'])->save();
        $this->assertSame('https://player.vimeo.com/video/76979871?dnt=1', $lessonJson()['video_embed_url']);

        $lesson->forceFill(['video_url' => '/demo-media/demo.mp4'])->save();
        $this->assertSame(url('/demo-media/demo.mp4'), $lessonJson()['video_url']);
        $this->assertNull($lessonJson()['video_embed_url']);
    }

    public function test_a_direct_file_plays_in_a_video_player(): void
    {
        $html = $this->lessonPage('/demo-media/demo.mp4');

        $this->assertStringContainsString('data-lesson-video="file"', $html);
        $this->assertStringContainsString('<video src="/demo-media/demo.mp4"', $html);
        $this->assertStringContainsString('preload="none"', $html);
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
