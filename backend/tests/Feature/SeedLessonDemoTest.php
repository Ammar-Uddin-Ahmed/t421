<?php

namespace Tests\Feature;

use App\Console\Commands\SeedLessonDemo;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Demo lesson content: marked DEMO, never in production, drafts only, Quran lessons structure-only, admin text kept.
 */
class SeedLessonDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    private function seedDemo(array $options = []): void
    {
        $this->artisan('lisan:seed-lesson-demo', ['--ffmpeg' => 'no-such-ffmpeg', ...$options])->assertSuccessful();
    }

    public function test_dry_run_writes_nothing(): void
    {
        $before = Lesson::orderBy('id')->pluck('content_en')->all();

        $this->seedDemo(['--dry-run' => true]);

        $this->assertSame($before, Lesson::orderBy('id')->pluck('content_en')->all());
        $this->assertSame(0, Lesson::whereNotNull('video_url')->count());
        $this->assertSame(0, LessonPhrase::count());
    }

    public function test_every_lesson_gets_marked_demo_notes_and_a_demo_video_link(): void
    {
        $this->seedDemo();

        $this->assertSame(0, Lesson::where('content_en', 'not like', SeedLessonDemo::MARKER_EN.'%')->count());
        $this->assertSame(0, Lesson::where('content_ar', 'not like', SeedLessonDemo::MARKER_AR.'%')->count());
        $this->assertSame(0, Lesson::whereNull('video_url')->count());
        $this->assertSame(0, Lesson::where('video_url', 'not like', '/demo-media/%.mp4')->count());
    }

    public function test_pro_lessons_link_their_own_narrated_video_and_quran_lessons_a_plain_title_card(): void
    {
        $this->seedDemo();

        $pro = Course::where('slug', 'business-arabic-foundations')->firstOrFail()->lessons()->get();
        $this->assertNotEmpty($pro);
        $pro->each(fn (Lesson $lesson) => $this->assertSame("/demo-media/lesson-{$lesson->id}.mp4", $lesson->video_url));

        $quran = Lesson::whereHas('module.course.track', fn ($q) => $q->where('code', 'quran'))->with('module.course')->get();
        $quran->each(fn (Lesson $lesson) => $this->assertSame("/demo-media/{$lesson->module->course->slug}.mp4", $lesson->video_url));
    }

    public function test_quran_lessons_are_structure_only_and_pro_phrases_are_drafts(): void
    {
        $this->seedDemo();

        $quranLessons = Lesson::whereHas('module.course.track', fn ($q) => $q->where('code', 'quran'))->get();
        $this->assertNotEmpty($quranLessons);
        $this->assertSame(0, LessonPhrase::whereIn('lesson_id', $quranLessons->pluck('id'))->count());
        $quranLessons->each(fn (Lesson $lesson) => $this->assertStringContainsString('written by a qualified teacher', $lesson->content_en));

        $this->assertSame(66, LessonPhrase::count());
        $this->assertSame(0, PhraseVariant::where('status', '!=', PhraseVariant::DRAFT)->count());
    }

    public function test_learners_do_not_see_unreviewed_phrases(): void
    {
        $this->seedDemo();
        $student = User::where('email', 'student@lisan.test')->firstOrFail();
        $enrollment = $student->enrollments()->whereHas('course', fn ($q) => $q->where('slug', 'business-arabic-foundations'))->firstOrFail();
        $lesson = $enrollment->course->lessons()->orderBy('id')->first();

        $this->actingAs($student)->get(route('learn.lesson', [$enrollment, $lesson]))
            ->assertOk()
            ->assertSee('DEMO CONTENT')
            ->assertDontSee('صباح الخير');
    }

    public function test_admin_written_notes_are_kept_and_a_second_run_adds_nothing(): void
    {
        $lesson = Course::where('slug', 'business-arabic-foundations')->firstOrFail()->lessons()->orderBy('id')->first();
        $lesson->forceFill(['content_en' => 'Written by an admin.', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'])->save();

        $this->seedDemo();
        $this->seedDemo();

        $lesson->refresh();
        $this->assertSame('Written by an admin.', $lesson->content_en);
        $this->assertSame('https://youtu.be/dQw4w9WgXcQ', $lesson->video_url);
        $this->assertSame(66, LessonPhrase::count());
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('lisan:seed-lesson-demo')->assertFailed();
        $this->assertSame(0, Lesson::whereNotNull('video_url')->count());
    }
}
