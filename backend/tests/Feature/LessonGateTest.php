<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * LessonGate: a lesson with a quiz cannot be completed, and later lessons stay locked, until the learner has
 * passed the quiz. Same rule on both tracks (Lisan Pro and Lisan Quran), on the API and on the web.
 */
class LessonGateTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    private Enrollment $enrollment;

    /** @var Collection<int, Lesson> */
    private Collection $lessons;

    private Quiz $quiz;

    /** @return array<string, array{string, string}> */
    public static function tracks(): array
    {
        return ['Lisan Pro' => ['student@lisan.test', 'pro'], 'Lisan Quran' => ['imran@lisan.test', 'quran']];
    }

    private function setUpLearner(string $email, string $track): void
    {
        $this->seed(DemoSeeder::class);
        $this->learner = User::where('email', $email)->firstOrFail();
        $this->enrollment = $this->learner->activeEnrollments()->whereHas('course.track', fn ($q) => $q->where('code', $track))->firstOrFail();
        $this->enrollment->completedLessons()->detach();
        $this->lessons = $this->enrollment->course->modules()->orderBy('sort')->with(['lessons' => fn ($q) => $q->orderBy('sort')])->get()->flatMap->lessons->values();
        $this->assertGreaterThanOrEqual(3, $this->lessons->count());

        // Only the first lesson has a quiz.
        Quiz::whereIn('lesson_id', $this->lessons->pluck('id'))->delete();
        $this->quiz = $this->lessons[0]->quiz()->create(['title_en' => 'Quiz', 'title_ar' => 'اختبار', 'pass_percent' => 70]);
        $this->quiz->questions()->create(['prompt_en' => 'Q', 'prompt_ar' => 'س', 'options' => [['en' => 'A', 'ar' => 'أ'], ['en' => 'B', 'ar' => 'ب']], 'correct_index' => 0]);
    }

    private function apiLesson(int $index): array
    {
        $lessons = $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/enrollments/{$this->enrollment->id}")->assertOk()->json('data.modules.*.lessons');

        return collect($lessons)->flatten(1)->firstWhere('id', $this->lessons[$index]->id);
    }

    private function submitQuiz(int $chosen): void
    {
        $this->actingAs($this->learner, 'sanctum')
            ->postJson("/api/v1/lessons/{$this->lessons[0]->id}/quiz/attempts", ['answers' => [$this->quiz->questions()->value('id') => $chosen]])
            ->assertOk();
    }

    #[DataProvider('tracks')]
    public function test_the_api_refuses_completion_and_locks_later_lessons_until_the_quiz_is_passed(string $email, string $track): void
    {
        $this->setUpLearner($email, $track);

        $this->actingAs($this->learner, 'sanctum')
            ->postJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[0]->id}/complete")
            ->assertStatus(422)->assertJsonPath('code', 'quiz_required');
        $this->actingAs($this->learner, 'sanctum')
            ->postJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[1]->id}/complete")
            ->assertStatus(422)->assertJsonPath('code', 'lesson_locked');
        $this->assertSame(0, $this->enrollment->completedLessons()->count());

        $first = $this->apiLesson(0);
        $this->assertFalse($first['quiz_submitted']);
        $this->assertTrue($first['quiz_required']);
        $this->assertFalse($first['locked']);
        $second = $this->apiLesson(1);
        $this->assertTrue($second['locked']);
        $this->assertSame($this->lessons[0]->id, $second['blocked_by_lesson_id']);
        $this->assertNull($second['content']);
        $this->assertNull($second['video_url']);

        $path = $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/enrollments/{$this->enrollment->id}/path")->assertOk()->json('data.units.0.steps');
        $this->assertSame('locked', collect($path)->firstWhere('id', $this->lessons[1]->id)['state']);

        // A failed attempt keeps the lesson locked.
        $this->submitQuiz(1);
        $this->assertFalse($this->apiLesson(0)['quiz_submitted']);
        $this->assertTrue($this->apiLesson(0)['quiz_required']);
        $this->assertTrue($this->apiLesson(1)['locked']);

        // A passed attempt unlocks the lesson.
        $this->submitQuiz(0);

        $this->assertTrue($this->apiLesson(0)['quiz_submitted']);
        $this->assertFalse($this->apiLesson(0)['quiz_required']);
        $this->assertFalse($this->apiLesson(1)['locked']);
        $this->actingAs($this->learner, 'sanctum')
            ->postJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[0]->id}/complete")->assertOk();
        $this->actingAs($this->learner, 'sanctum')
            ->postJson("/api/v1/enrollments/{$this->enrollment->id}/lessons/{$this->lessons[1]->id}/complete")->assertOk();
    }

    #[DataProvider('tracks')]
    public function test_the_web_blocks_completion_and_redirects_from_locked_lessons_until_the_quiz_is_passed(string $email, string $track): void
    {
        $this->setUpLearner($email, $track);
        $this->actingAs($this->learner);

        $this->get(route('learn.lesson', [$this->enrollment, $this->lessons[0]]))
            ->assertOk()->assertSee('data-testid="quiz-gate"', false)->assertSee(route('learn.quiz', [$this->enrollment, $this->lessons[0]]));
        $this->post(route('learn.complete', [$this->enrollment, $this->lessons[0]]), ['next' => $this->lessons[1]->id])
            ->assertRedirect(route('learn.lesson', [$this->enrollment, $this->lessons[0]]))->assertSessionHas('error');
        $this->get(route('learn.lesson', [$this->enrollment, $this->lessons[2]]))
            ->assertRedirect(route('learn.lesson', [$this->enrollment, $this->lessons[0]]));
        $this->get(route('learn.show', $this->enrollment))->assertOk()->assertSee('data-testid="lesson-locked"', false);
        $this->assertSame(0, $this->enrollment->completedLessons()->count());

        $this->submitQuiz(0);
        $this->actingAs($this->learner);

        $this->get(route('learn.lesson', [$this->enrollment, $this->lessons[0]]))->assertOk()->assertDontSee('data-testid="quiz-gate"', false);
        $this->post(route('learn.complete', [$this->enrollment, $this->lessons[0]]), ['next' => $this->lessons[1]->id])
            ->assertRedirect(route('learn.lesson', [$this->enrollment, $this->lessons[1]]));
        $this->get(route('learn.lesson', [$this->enrollment, $this->lessons[2]]))->assertOk();
        $this->get(route('learn.show', $this->enrollment))->assertOk()->assertDontSee('data-testid="lesson-locked"', false);
    }

    public function test_a_lesson_completed_before_the_rule_does_not_lock_anything(): void
    {
        $this->setUpLearner('student@lisan.test', 'pro');
        $this->enrollment->completedLessons()->attach($this->lessons[0]->id, ['completed_at' => now()]);

        $this->assertFalse($this->apiLesson(1)['locked']);
        $this->actingAs($this->learner)->get(route('learn.lesson', [$this->enrollment, $this->lessons[2]]))->assertOk();
    }
}
