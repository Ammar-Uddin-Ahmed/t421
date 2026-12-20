<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\QuizKind;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\GameResult;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** F-064 weak-spot detection (focus areas) and F-041 audio-first listen mode. */
class StudyToolsTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private function enroll(User $user, Cohort $cohort): Enrollment
    {
        return Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
    }

    private function quizAttempt(User $user, Lesson $lesson, array $chosen, QuizKind $kind = QuizKind::Practice): void
    {
        $quiz = Quiz::create(['lesson_id' => $lesson->id, 'title_en' => 'Quiz', 'title_ar' => 'اختبار', 'kind' => $kind]);
        $answers = [];
        foreach ($chosen as $n => $index) {
            $question = $quiz->questions()->create([
                'prompt_en' => "How do you say thank you {$n}?", 'prompt_ar' => "كيف تقول شكراً {$n}؟", 'sort' => $n, 'correct_index' => 0,
                'options' => [['en' => 'Shukran', 'ar' => 'شكراً'], ['en' => 'Afwan', 'ar' => 'عفواً']],
            ]);
            $answers[$question->id] = $index;
        }
        QuizAttempt::create(['user_id' => $user->id, 'quiz_id' => $quiz->id, 'score_percent' => 0, 'passed' => false, 'answers' => $answers]);
    }

    private function phrase(Lesson $lesson, string $text = 'شُكْرًا'): LessonPhrase
    {
        $phrase = LessonPhrase::factory()->create(['lesson_id' => $lesson->id, 'meaning_en' => 'Thank you', 'meaning_ar' => 'شكراً']);
        PhraseVariant::factory()->published(User::factory()->admin()->create())->create(['lesson_phrase_id' => $phrase->id, 'text_ar' => $text]);

        return $phrase;
    }

    public function test_focus_areas_rank_lessons_by_wrong_answers_forgotten_phrases_and_low_game_scores(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        [$first, $second] = $cohort->course->lessons()->orderBy('sort')->get()->all();

        $this->actingAs($learner)->getJson(route('api.v1.focus.index'))->assertOk()->assertExactJson(['data' => []]);
        $this->actingAs($learner)->get(route('focus'))->assertOk()->assertSee('data-testid="focus-empty"', false);

        $this->quizAttempt($learner, $first, [0, 1]);            // one of two wrong
        $phrase = $this->phrase($second);
        $item = new ReviewItem(['item_type' => ReviewItem::TYPE_PHRASE, 'item_id' => $phrase->id, 'lapses' => 3, 'due_on' => now()->toDateString()]);
        $item->user_id = $learner->id;
        $item->save();
        GameResult::create(['user_id' => $learner->id, 'lesson_id' => $second->id, 'correct' => 1, 'total' => 4, 'played_at' => now()]);

        $this->actingAs($learner)->getJson(route('api.v1.focus.index'))->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.lesson_id', $second->id)                     // 3 lapses + 3 game misses = 6
            ->assertJsonPath('data.0.enrollment_id', $enrollment->id)
            ->assertJsonPath('data.0.phrases.0.text_ar', 'شُكْرًا')
            ->assertJsonPath('data.0.game', ['correct' => 1, 'total' => 4])
            ->assertJsonPath('data.1.lesson_id', $first->id)                      // 1 wrong × 2 = 2
            ->assertJsonPath('data.1.quiz.wrong', 1)
            ->assertJsonPath('data.1.quiz.questions.0', 'How do you say thank you 1?');

        $this->actingAs($learner)->get(route('focus'))->assertOk()
            ->assertSee('Phrases you keep forgetting')->assertSee('How do you say thank you 1?')
            ->assertSee(route('learn.quiz', [$enrollment, $first]), false)->assertSee(route('learn.game', [$enrollment, $second]), false);

        $other = User::factory()->student()->create();
        $this->actingAs($other)->getJson(route('api.v1.focus.index'))->assertExactJson(['data' => []]);
    }

    public function test_focus_areas_ignore_good_results_hide_exam_questions_and_follow_reading_aids(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $this->enroll($learner, $cohort);
        [$first, $second] = $cohort->course->lessons()->orderBy('sort')->get()->all();

        $this->quizAttempt($learner, $first, [1, 1], QuizKind::Exam);
        GameResult::create(['user_id' => $learner->id, 'lesson_id' => $second->id, 'correct' => 4, 'total' => 4, 'played_at' => now()]);
        $phrase = $this->phrase($second);
        $item = new ReviewItem(['item_type' => ReviewItem::TYPE_PHRASE, 'item_id' => $phrase->id, 'lapses' => 2, 'due_on' => now()->toDateString()]);
        $item->user_id = $learner->id;
        $item->save();
        $learner->studentProfile()->updateOrCreate([], ['show_tashkeel' => false]);

        $this->actingAs($learner->fresh())->getJson(route('api.v1.focus.index'))->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.quiz.wrong', 2)->assertJsonPath('data.0.quiz.questions', [])
            ->assertJsonPath('data.1.game', null)
            ->assertJsonPath('data.1.phrases.0.text_ar', 'شكرا');
    }

    public function test_listen_mode_plays_the_lessons_reviewed_phrases_for_enrolled_learners_only(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $lesson = $cohort->course->lessons()->orderBy('sort')->first();

        $this->actingAs($learner)->get(route('learn.lesson', [$enrollment, $lesson]))->assertDontSee('data-testid="listen-link"', false);
        $this->actingAs($learner)->get(route('learn.listen', [$enrollment, $lesson]))->assertOk()->assertSee('data-testid="listen-empty"', false);

        $this->phrase($lesson, 'مَرْحَبًا');
        $this->actingAs($learner)->get(route('learn.lesson', [$enrollment, $lesson]))->assertSee('data-testid="listen-link"', false);
        $this->actingAs($learner)->get(route('learn.listen', [$enrollment, $lesson]))->assertOk()
            ->assertSee('Listen mode')->assertSee('مَرْحَبًا')->assertSee('0 of 1 phrases have a recording.');

        $this->actingAs(User::factory()->student()->create())->get(route('learn.listen', [$enrollment, $lesson]))->assertNotFound();
        $otherLesson = $this->createCohort()->course->lessons()->first();
        $this->actingAs($learner)->get(route('learn.listen', [$enrollment, $otherLesson]))->assertNotFound();
    }
}
