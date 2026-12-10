<?php

namespace Tests\Feature;

use App\Console\Commands\SeedLessonPlayerDemo;
use App\Enums\AgeBand;
use App\Enums\EnrollmentStatus;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCaption;
use App\Models\LessonPosition;
use App\Models\User;
use App\Support\WebVtt;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** F-105: the lesson player, the same on the websites and in the apps of both brands. */
class LessonPlayerTest extends TestCase
{
    use RefreshDatabase;

    private const VTT = "WEBVTT\n\n00:00:00.400 --> 00:00:02.000\nDemo lesson. Greeting colleagues.\n\n00:00:03.000 --> 00:00:04.500\nصباح الخير\n";

    private User $student;

    private Enrollment $enrollment;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->student = User::where('email', 'student@lisan.test')->firstOrFail();
        $this->enrollment = $this->student->enrollments()->with('course.lessons')->firstOrFail();
        $this->lesson = $this->enrollment->course->lessons->first();
        $this->lesson->forceFill(['video_url' => '/demo-media/demo.mp4', 'is_demo' => true])->save();
        $this->lesson->chapters()->createMany([
            ['starts_at' => 0, 'title_en' => 'Introduction', 'title_ar' => 'مقدمة', 'sort' => 0],
            ['starts_at' => 75, 'title_en' => 'Good morning', 'title_ar' => 'صباح الخير', 'sort' => 1],
        ]);
        $this->lesson->captions()->create(['locale' => 'en', 'vtt' => self::VTT, 'is_draft' => true]);
        $this->lesson->vocabulary()->create(['term_ar' => 'صباح', 'meaning_en' => 'morning', 'meaning_ar' => 'الصباح', 'sort' => 0]);
        CourseMaterial::create(['course_id' => $this->enrollment->course_id, 'lesson_id' => $this->lesson->id, 'title' => 'Phrase sheet', 'type' => 'link', 'url' => 'https://example.test/sheet']);
    }

    private function apiPlayer(?User $as = null, ?Enrollment $enrollment = null): TestResponse
    {
        return $this->actingAs($as ?? $this->student, 'sanctum')
            ->getJson(route('api.v1.lessons.player', [$enrollment ?? $this->enrollment, $this->lesson]));
    }

    public function test_the_api_returns_the_whole_player(): void
    {
        $data = $this->apiPlayer()->assertOk()->json('data');

        $this->assertTrue($data['is_demo']);
        $this->assertSame('file', $data['video']['type']);
        $this->assertSame(['0:00', '1:15'], array_column($data['chapters'], 'clock'));
        $this->assertSame('en', $data['captions'][0]['locale']);
        $this->assertTrue($data['captions'][0]['is_draft']);
        $this->assertCount(2, $data['captions'][0]['cues']);
        $this->assertSame('صباح الخير', $data['transcript']['cues'][1]['text']);
        $this->assertSame('morning', $data['vocabulary'][0]['meaning']);
        $this->assertSame('Phrase sheet', $data['materials'][0]['title']);
        $this->assertFalse($data['review']['reviewed']);
        $this->assertSame(0, $data['resume_at']);
    }

    public function test_arabic_locale_gets_arabic_titles_and_meanings(): void
    {
        $data = $this->withHeader('Accept-Language', 'ar')->apiPlayer()->assertOk()->json('data');

        $this->assertSame('مقدمة', $data['chapters'][0]['title']);
        $this->assertSame('الصباح', $data['vocabulary'][0]['meaning']);
    }

    public function test_position_is_saved_and_resumed_and_the_end_starts_over(): void
    {
        $url = route('api.v1.lessons.position', [$this->enrollment, $this->lesson]);
        $this->actingAs($this->student, 'sanctum')->putJson($url, ['seconds' => 42, 'duration' => 120])->assertOk()->assertJson(['resume_at' => 42]);
        $this->assertSame(42, $this->apiPlayer()->json('data.resume_at'));

        $this->putJson($url, ['seconds' => 118, 'duration' => 120])->assertOk()->assertJson(['resume_at' => 0]);
        $this->assertSame(1, LessonPosition::count());
        $this->putJson($url, ['seconds' => -3])->assertUnprocessable();
    }

    public function test_someone_elses_enrollment_is_not_found(): void
    {
        $other = User::factory()->student()->create();

        $this->apiPlayer($other)->assertNotFound();
        $this->actingAs($other, 'sanctum')->putJson(route('api.v1.lessons.position', [$this->enrollment, $this->lesson]), ['seconds' => 5])->assertNotFound();
        $this->actingAs($other)->get(route('learn.captions', [$this->enrollment, $this->lesson, 'en']))->assertNotFound();
    }

    public function test_demo_lessons_are_never_served_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->apiPlayer()->assertNotFound();
        $this->actingAs($this->student)->get(route('learn.lesson', [$this->enrollment, $this->lesson]))->assertNotFound();
    }

    public function test_child_accounts_get_no_third_party_player_chapters_or_captions(): void
    {
        $this->lesson->forceFill(['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])->save();
        $child = User::factory()->student()->create();
        $child->studentProfile()->create(['age_band' => AgeBand::Age9To12]);
        $enrollment = $child->enrollments()->create([
            'course_id' => $this->enrollment->course_id, 'cohort_id' => $this->enrollment->cohort_id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);

        $data = $this->apiPlayer($child, $enrollment)->assertOk()->json('data');
        $this->assertNull($data['video']);
        $this->assertSame([], $data['chapters']);
        $this->assertSame([], $data['captions']);
        $this->assertNull($data['transcript']);
        $this->assertSame('صباح', $data['vocabulary'][0]['term_ar']);
        $this->actingAs($child)->get(route('learn.captions', [$enrollment, $this->lesson, 'en']))->assertNotFound();
    }

    public function test_the_web_page_shows_the_player_with_draft_captions_and_demo_label(): void
    {
        $html = $this->actingAs($this->student)->get(route('learn.lesson', [$this->enrollment, $this->lesson]))->assertOk()->getContent();

        $this->assertStringContainsString('data-demo-lesson', $html);
        $this->assertStringContainsString('<track kind="captions" src="'.route('learn.captions', [$this->enrollment, $this->lesson, 'en']).'"', $html);
        $this->assertStringContainsString('data-captions-draft', $html);
        $this->assertStringContainsString('data-chapters', $html);
        $this->assertStringContainsString('data-transcript', $html);
        $this->assertStringContainsString('data-vocabulary', $html);
        $this->assertStringContainsString('Phrase sheet', $html);
        $this->assertStringContainsString('This lesson has not been reviewed by a teacher yet.', $html);
        $this->assertStringContainsString('preload="none"', $html);

        $this->get(route('learn.captions', [$this->enrollment, $this->lesson, 'en']))
            ->assertOk()->assertHeader('Content-Type', 'text/vtt; charset=utf-8')->assertSee('WEBVTT', false);
        $this->get(route('learn.captions', [$this->enrollment, $this->lesson, 'ar']))->assertNotFound();
    }

    public function test_the_reviewer_is_named_and_editing_clears_the_review(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ustadha Amina']);
        $this->lesson->markReviewedBy($admin);

        $review = $this->apiPlayer()->json('data.review');
        $this->assertTrue($review['reviewed']);
        $this->assertSame('Ustadha Amina', $review['reviewer']);

        $this->lesson->update(['content_en' => 'Changed text']);
        $this->assertNull($this->lesson->fresh()->reviewed_at);
    }

    public function test_a_learner_cannot_mark_a_lesson_reviewed(): void
    {
        $this->expectException(HttpException::class);
        $this->lesson->markReviewedBy($this->student);
    }

    public function test_webvtt_round_trip(): void
    {
        $cues = WebVtt::parse(self::VTT);
        $this->assertSame(0.4, $cues[0]['start']);
        $this->assertSame($cues, WebVtt::parse(WebVtt::build($cues)));
        $this->assertSame([], WebVtt::parse('not captions'));
        $this->assertSame('1:01:05', WebVtt::clock(3665));
    }

    public function test_the_demo_command_builds_chapters_captions_and_vocabulary_from_the_video_timings(): void
    {
        $plan = SeedLessonPlayerDemo::plan([
            ['start' => 0.0, 'end' => 10.0, 'lines' => [['style' => 'eyebrow', 'text' => 'BUSINESS'], ['style' => 'title', 'text' => 'Greeting colleagues']],
                'speech' => [['voice' => 'en', 'text' => 'Demo lesson.', 'start' => 0.4, 'end' => 1.5]]],
            ['start' => 10.0, 'end' => 30.0, 'lines' => [['style' => 'eyebrow', 'text' => 'PHRASE 1 OF 1'], ['style' => 'arabic-xl', 'text' => 'صباح الخير'], ['style' => 'title', 'text' => 'Good morning'],
                ['style' => 'word', 'text' => 'صباح', 'gloss' => 'morning'], ['style' => 'word', 'text' => 'الخير', 'gloss' => 'the good']],
                'speech' => [['voice' => 'ar', 'text' => 'صباح الخير', 'start' => 10.4, 'end' => 11.6]]],
            ['start' => 30.0, 'end' => 35.0, 'lines' => [['style' => 'title', 'text' => 'Well done']], 'speech' => []],
        ]);

        $this->assertSame(['Introduction', 'Good morning', 'Well done'], array_column($plan['chapters'], 'title_en'));
        $this->assertSame('صباح الخير', $plan['chapters'][1]['title_ar']);
        $this->assertSame(10, $plan['chapters'][1]['starts_at']);
        $this->assertSame(['صباح', 'الخير'], array_column($plan['vocabulary'], 'term_ar'));
        $this->assertStringContainsString("00:00:10.400 --> 00:00:11.600\nصباح الخير", $plan['vtt']);
        $this->assertStringContainsString('DRAFT', $plan['vtt']);
    }

    public function test_the_demo_command_refuses_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('lisan:seed-lesson-player-demo')->assertFailed();
        $this->assertSame(0, LessonCaption::where('lesson_id', '!=', $this->lesson->id)->count());
    }
}
