<?php

namespace Tests\Feature;

use App\Console\Commands\SeedLessonDemo;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Support\DemoLessonQuiz;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Demo lesson content: marked DEMO, never in production, drafts only, Quran notes and quizzes structure-only, admin text kept.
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
        $quizzesBefore = Quiz::count();

        $this->seedDemo(['--dry-run' => true]);

        $this->assertSame($before, Lesson::orderBy('id')->pluck('content_en')->all());
        $this->assertSame(0, Lesson::whereNotNull('video_url')->count());
        $this->assertSame(0, LessonPhrase::count());
        $this->assertSame($quizzesBefore, Quiz::count());
    }

    public function test_every_lesson_ends_with_a_short_published_demo_quiz(): void
    {
        $this->seedDemo();

        $this->assertSame(0, Lesson::doesntHave('quiz')->count());
        Quiz::with('questions')->where('title_en', DemoLessonQuiz::TITLE_EN)->get()->each(function (Quiz $quiz): void {
            $this->assertTrue($quiz->is_published);
            $this->assertCount(3, $quiz->questions);
            $quiz->questions->each(function (QuizQuestion $question): void {
                $this->assertCount(4, $question->options);
                $this->assertArrayHasKey($question->correct_index, $question->options);
                $this->assertNotEmpty($question->explanation_en);
            });
        });
    }

    public function test_demo_quizzes_show_no_unreviewed_phrase_and_quran_quizzes_use_lesson_content(): void
    {
        $this->seedDemo();

        $draftArabic = PhraseVariant::pluck('text_ar');
        $this->assertNotEmpty($draftArabic);
        $quizText = QuizQuestion::whereHas('quiz', fn ($q) => $q->where('title_en', DemoLessonQuiz::TITLE_EN))->get()->map(fn (QuizQuestion $q): string => $q->prompt_ar.' '.json_encode($q->options, JSON_UNESCAPED_UNICODE))->implode('
');
        // A draft phrase may match a lesson's title word for word ("next steps"); that text is already in the visible notes.
        $notes = Lesson::pluck('content_ar')->implode('
');
        $draftArabic->reject(fn (string $text): bool => str_contains($notes, $text))
            ->each(fn (string $text) => $this->assertStringNotContainsString($text, $quizText));

        $quranQuizzes = Quiz::where('title_en', DemoLessonQuiz::TITLE_EN)->whereHas('lesson.module.course.track', fn ($q) => $q->where('code', 'quran'))->with('questions')->get();
        $this->assertNotEmpty($quranQuizzes);
        $quranQuizzes->each(fn (Quiz $quiz) => $quiz->questions->each(function (QuizQuestion $question): void {
            $this->assertNotEmpty($question->prompt_en);
            $this->assertStringNotContainsString('What is the first step', $question->prompt_en);
        }));
    }

    public function test_kids_lesson_quiz_uses_the_words_in_that_lesson(): void
    {
        $this->seedDemo();

        $lesson = Lesson::findOrFail(58);
        $quiz = $lesson->quiz()->with('questions')->firstOrFail();

        $this->assertSame(
            ['What does ardun mean?', 'What does babun mean?', 'What does tinun mean?'],
            $quiz->questions->pluck('prompt_en')->all(),
        );
        $this->assertStringContainsString('the earth, the ground', json_encode($quiz->questions->flatMap->options));
    }

    public function test_pro_lesson_quiz_uses_the_phrases_in_that_lesson(): void
    {
        $this->seedDemo();

        $quizzes = Quiz::where('title_en', DemoLessonQuiz::TITLE_EN)
            ->whereHas('lesson.module.course.track', fn ($q) => $q->where('code', 'pro'))
            ->with('questions')
            ->get();

        $this->assertNotEmpty($quizzes);
        $quizzes->each(function (Quiz $quiz): void {
            $this->assertNotEmpty($quiz->questions);
            $quiz->questions->each(function (QuizQuestion $question): void {
                $this->assertStringNotContainsString('What is the first step', $question->prompt_en);
                $this->assertStringNotContainsString('Where do you bring', $question->prompt_en);
            });
        });
    }

    public function test_a_learner_can_open_and_pass_the_demo_quiz_on_web_and_api(): void
    {
        $this->seedDemo();
        $student = User::where('email', 'student@lisan.test')->firstOrFail();
        $enrollment = $student->enrollments()->whereHas('course', fn ($q) => $q->where('slug', 'business-arabic-foundations'))->firstOrFail();
        // The second lesson: its DEMO quiz opens once the first lesson's quiz is submitted (LessonGate).
        $lessons = $enrollment->course->lessons()->with('quiz.questions')->orderBy('id')->get();
        $firstAnswers = $lessons[0]->quiz->questions->mapWithKeys(
            fn (QuizQuestion $q): array => [$q->id => $q->correct_index],
        )->all();
        $this->actingAs($student, 'sanctum')->postJson(route('api.v1.quizzes.attempt', $lessons[0]), ['answers' => $firstAnswers])->assertOk();
        $lesson = $lessons[1];
        $this->assertSame(DemoLessonQuiz::TITLE_EN, $lesson->quiz->title_en);

        $this->actingAs($student)->get(route('learn.lesson', [$enrollment, $lesson]))->assertOk()->assertSee(route('learn.quiz', [$enrollment, $lesson]));

        $quiz = $lesson->quiz()->with('questions')->firstOrFail();
        $answers = $quiz->questions->mapWithKeys(fn (QuizQuestion $q): array => [$q->id => $q->correct_index])->all();
        $this->actingAs($student, 'sanctum')->postJson(route('api.v1.quizzes.attempt', $lesson), ['answers' => $answers])
            ->assertOk()
            ->assertJsonPath('passed', true)
            ->assertJsonPath('score_percent', 100);
    }

    public function test_every_lesson_gets_marked_demo_notes_and_a_demo_video_link(): void
    {
        $this->seedDemo();

        $this->assertSame(0, Lesson::where('content_en', 'not like', SeedLessonDemo::MARKER_EN.'%')->count());
        $this->assertSame(0, Lesson::where('content_ar', 'not like', SeedLessonDemo::MARKER_AR.'%')->count());
        $this->assertSame(0, Lesson::whereNull('video_url')->count());
        $this->assertSame(0, Lesson::where('video_url', 'not like', '/demo-media/%.mp4')->count());
    }

    public function test_pro_and_quran_lessons_link_their_own_narrated_video(): void
    {
        $this->seedDemo();

        foreach (['business-arabic-foundations', 'quranic-vocabulary-80', 'nahw-sarf-fundamentals', 'quran-arabic-for-kids'] as $slug) {
            $lessons = Course::where('slug', $slug)->firstOrFail()->lessons()->get();
            $this->assertNotEmpty($lessons);
            $lessons->each(fn (Lesson $lesson) => $this->assertSame("/demo-media/lesson-{$lesson->id}.mp4", $lesson->video_url));
        }
    }

    public function test_quran_notes_are_structure_only_and_every_lesson_gets_draft_phrases(): void
    {
        $this->seedDemo();

        $quranLessons = Lesson::whereHas('module.course.track', fn ($q) => $q->where('code', 'quran'))->get();
        $this->assertNotEmpty($quranLessons);
        $quranLessons->each(fn (Lesson $lesson) => $this->assertStringContainsString('written by a qualified teacher', $lesson->content_en));
        $quranLessons->each(fn (Lesson $lesson) => $this->assertNotEmpty($lesson->transcript_en));
        $this->assertSame(0, Lesson::doesntHave('phrases')->count());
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
        $lesson->quiz()->delete();
        $lesson->quiz()->create(['title_en' => 'Admin quiz', 'title_ar' => 'اختبار المشرف']);

        $this->seedDemo();
        $this->seedDemo();

        $lesson->refresh();
        $this->assertSame('Written by an admin.', $lesson->content_en);
        $this->assertSame('https://youtu.be/dQw4w9WgXcQ', $lesson->video_url);
        $this->assertSame(154, LessonPhrase::count());
        $this->assertSame('Admin quiz', $lesson->quiz()->value('title_en'));
        $this->assertSame(Lesson::count(), Quiz::count());
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('lisan:seed-lesson-demo')->assertFailed();
        $this->assertSame(0, Lesson::whereNotNull('video_url')->count());
    }
}
