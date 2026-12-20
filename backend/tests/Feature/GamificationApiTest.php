<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Dialect;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\DialectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class GamificationApiTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** @return array{0: User, 1: Enrollment} */
    private function enrolledLearner(?User $user = null, ?Enrollment $inSameCourseAs = null): array
    {
        $cohort = $inSameCourseAs?->cohort ?? $this->createCohort();
        $user ??= User::factory()->student()->create();
        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $cohort->course_id,
            'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active,
            'enrolled_at' => now(),
        ]);

        return [$user, $enrollment];
    }

    private function completeLesson(User $user, Enrollment $enrollment, Lesson $lesson)
    {
        return $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/enrollments/{$enrollment->id}/lessons/{$lesson->id}/complete");
    }

    private function quizFor(Lesson $lesson, int $passPercent = 70): Quiz
    {
        $quiz = $lesson->quiz()->create(['title_en' => 'Check', 'title_ar' => 'اختبار', 'pass_percent' => $passPercent, 'points_reward' => 20]);
        foreach ([0, 1] as $sort => $correct) {
            $quiz->questions()->create([
                'prompt_en' => "Question {$sort}", 'prompt_ar' => "سؤال {$sort}",
                'options' => [['en' => 'A', 'ar' => 'أ'], ['en' => 'B', 'ar' => 'ب'], ['en' => 'C', 'ar' => 'ج']],
                'correct_index' => $correct, 'sort' => $sort,
            ]);
        }

        return $quiz->load('questions');
    }

    public function test_dialects_are_listed_publicly_and_only_active_ones(): void
    {
        $this->seed(DialectSeeder::class);
        Dialect::where('code', 'sudanese')->update(['is_active' => false]);

        $response = $this->getJson('/api/v1/dialects', ['Accept-Language' => 'ar'])->assertOk();

        $codes = collect($response->json('data'))->pluck('code');
        $this->assertTrue($codes->contains('saudi-najdi'));
        $this->assertFalse($codes->contains('sudanese'));
        $response->assertJsonPath('data.0.code', 'msa')->assertJsonPath('data.0.name', 'العربية الفصحى');
    }

    public function test_learner_can_pick_a_preferred_accent_but_not_an_inactive_one(): void
    {
        $this->seed(DialectSeeder::class);
        $user = User::factory()->student()->create();
        $gulf = Dialect::where('code', 'gulf')->first();
        Dialect::where('code', 'iraqi')->update(['is_active' => false]);

        $this->actingAs($user, 'sanctum')->patchJson('/api/v1/me', ['dialect_id' => $gulf->id])
            ->assertOk()->assertJsonPath('data.profile.dialect_id', $gulf->id);

        $this->actingAs($user, 'sanctum')->patchJson('/api/v1/me', ['dialect_id' => Dialect::where('code', 'iraqi')->value('id')])
            ->assertUnprocessable()->assertJsonValidationErrors('dialect_id');
    }

    public function test_courses_can_be_filtered_by_accent(): void
    {
        $this->seed(DialectSeeder::class);
        $gulfCohort = $this->createCohort();
        $gulfCohort->course->update(['dialect_id' => Dialect::where('code', 'gulf')->value('id')]);
        $this->createCohort();

        $this->getJson('/api/v1/courses?dialect=gulf')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.dialect.code', 'gulf');
        $this->getJson('/api/v1/courses')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_completing_a_lesson_awards_points_once_and_starts_a_streak(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        $lesson = $enrollment->course->lessons()->first();

        $this->completeLesson($user, $enrollment, $lesson)->assertOk()
            ->assertJsonPath('points_awarded', 10)
            ->assertJsonPath('gamification.points', 10)
            ->assertJsonPath('gamification.level', 1)
            ->assertJsonPath('gamification.current_streak', 1);

        $this->completeLesson($user, $enrollment, $lesson)->assertOk()
            ->assertJsonPath('points_awarded', 0)
            ->assertJsonPath('gamification.points', 10);

        $this->assertDatabaseCount('point_events', 1);
    }

    public function test_level_rises_every_hundred_points(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        $user->studentProfile()->create(['total_points' => 95]);
        $lesson = $enrollment->course->lessons()->first();

        $this->completeLesson($user, $enrollment, $lesson)
            ->assertJsonPath('gamification.points', 105)
            ->assertJsonPath('gamification.level', 2)
            ->assertJsonPath('gamification.points_to_next_level', 95);
    }

    public function test_streak_grows_on_consecutive_days_and_resets_after_a_gap(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        [$first, $second] = $enrollment->course->lessons()->get();

        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->completeLesson($user, $enrollment, $first)->assertJsonPath('gamification.current_streak', 1);

        Carbon::setTestNow('2026-12-02 10:00:00');
        $this->completeLesson($user, $enrollment, $second)->assertJsonPath('gamification.current_streak', 2);

        // Dec 3 and 4 would be covered by the two weekly grace days, so the gap is longer than that.
        Carbon::setTestNow('2026-12-08 10:00:00');
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/me/progress')
            ->assertJsonPath('data.current_streak', 0)
            ->assertJsonPath('data.longest_streak', 2);
    }

    public function test_quiz_requires_active_enrollment_and_hides_answers(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        $lesson = $enrollment->course->lessons()->first();
        $this->quizFor($lesson);
        $outsider = User::factory()->student()->create();

        $this->actingAs($outsider, 'sanctum')->getJson("/api/v1/lessons/{$lesson->id}/quiz")->assertNotFound();

        $response = $this->actingAs($user, 'sanctum')->getJson("/api/v1/lessons/{$lesson->id}/quiz")
            ->assertOk()->assertJsonCount(2, 'data.questions')->assertJsonPath('data.passed', false);
        $this->assertStringNotContainsString('correct_index', $response->getContent());
    }

    public function test_lesson_without_a_quiz_returns_404(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/lessons/'.$enrollment->course->lessons()->first()->id.'/quiz')->assertNotFound();
    }

    public function test_passing_a_quiz_awards_points_only_the_first_time(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        $lesson = $enrollment->course->lessons()->first();
        $quiz = $this->quizFor($lesson);
        $answers = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => $q->correct_index])->all();

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/lessons/{$lesson->id}/quiz/attempts", ['answers' => $answers])
            ->assertOk()
            ->assertJsonPath('score_percent', 100)
            ->assertJsonPath('passed', true)
            ->assertJsonPath('points_awarded', 20)
            ->assertJsonPath('results.0.is_correct', true);

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/lessons/{$lesson->id}/quiz/attempts", ['answers' => $answers])
            ->assertOk()->assertJsonPath('points_awarded', 0)->assertJsonPath('gamification.points', 20);

        $this->assertDatabaseCount('quiz_attempts', 2);
    }

    public function test_failing_a_quiz_awards_nothing_and_reveals_the_right_answers(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        $lesson = $enrollment->course->lessons()->first();
        $quiz = $this->quizFor($lesson);
        $wrong = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => 2])->all();

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/lessons/{$lesson->id}/quiz/attempts", ['answers' => $wrong])
            ->assertOk()
            ->assertJsonPath('score_percent', 0)
            ->assertJsonPath('passed', false)
            ->assertJsonPath('points_awarded', 0)
            ->assertJsonPath('results.0.correct_index', 0);

        $this->assertSame(0, $user->studentProfile()->first()->total_points);
    }

    public function test_leaderboard_hides_opted_out_learners_and_shortens_names(): void
    {
        [$me, $enrollment] = $this->enrolledLearner(User::factory()->student()->create(['name' => 'Amina Yusuf Khan']));
        [$hidden] = $this->enrolledLearner(User::factory()->student()->create(['name' => 'Hidden Child']), $enrollment);
        [$top] = $this->enrolledLearner(User::factory()->student()->create(['name' => 'Omar']), $enrollment);
        // Listing is opt-in (F-081): the two listed learners chose to appear.
        $me->studentProfile()->create(['total_points' => 50, 'show_on_leaderboard' => true]);
        $hidden->studentProfile()->create(['total_points' => 500, 'show_on_leaderboard' => false]);
        $top->studentProfile()->create(['total_points' => 120, 'show_on_leaderboard' => true]);

        $response = $this->actingAs($me, 'sanctum')->getJson('/api/v1/leaderboard')->assertOk();

        $response->assertJsonCount(2, 'data.entries')
            ->assertJsonPath('data.entries.0.name', 'Omar')
            ->assertJsonPath('data.entries.0.rank', 1)
            ->assertJsonPath('data.entries.0.level', 2)
            ->assertJsonPath('data.entries.1.name', 'Amina K.')
            ->assertJsonPath('data.entries.1.is_me', true);
        $this->assertStringNotContainsString('Hidden', $response->getContent());
    }

    public function test_weekly_leaderboard_counts_only_recent_points(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        $lesson = $enrollment->course->lessons()->first();

        Carbon::setTestNow('2026-11-01 10:00:00');
        $this->completeLesson($user, $enrollment, $lesson)->assertOk();
        $user->studentProfile()->update(['show_on_leaderboard' => true]);

        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/leaderboard?period=week')
            ->assertOk()->assertJsonCount(0, 'data.entries');
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/leaderboard?period=all')
            ->assertOk()->assertJsonCount(1, 'data.entries');
    }
}
