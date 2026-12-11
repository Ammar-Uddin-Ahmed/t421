<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Dialect;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\DialectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** The web student portal gets the same points, streaks, quizzes, accents and leaderboard as the API. */
class WebGamificationTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    /** @return array{0: User, 1: Enrollment, 2: Lesson} */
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

        return [$user, $enrollment, $enrollment->course->lessons()->first()];
    }

    private function profileOf(User $user): StudentProfile
    {
        return StudentProfile::where('user_id', $user->id)->firstOrFail();
    }

    private function quizFor(Lesson $lesson): Quiz
    {
        $quiz = $lesson->quiz()->create(['title_en' => 'Check', 'title_ar' => 'اختبار', 'pass_percent' => 70, 'points_reward' => 20]);
        foreach ([0, 1] as $sort => $correct) {
            $quiz->questions()->create([
                'prompt_en' => "Question {$sort}", 'prompt_ar' => "سؤال {$sort}",
                'options' => [['en' => 'A', 'ar' => 'أ'], ['en' => 'B', 'ar' => 'ب'], ['en' => 'C', 'ar' => 'ج']],
                'correct_index' => $correct, 'sort' => $sort,
            ]);
        }

        return $quiz->load('questions');
    }

    public function test_completing_a_lesson_on_the_web_awards_points_once_and_starts_a_streak(): void
    {
        [$user, $enrollment, $lesson] = $this->enrolledLearner();

        $this->actingAs($user)
            ->post(route('learn.complete', [$enrollment, $lesson]))
            ->assertRedirect(route('learn.show', $enrollment))
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, '+10 points'));

        $profile = $this->profileOf($user);
        $this->assertSame(10, $profile->total_points);
        $this->assertSame(1, $profile->current_streak);

        // Completing the same lesson again must not pay out twice.
        $this->post(route('learn.complete', [$enrollment, $lesson]))
            ->assertSessionHas('status', fn (string $status): bool => ! str_contains($status, 'points'));
        $this->assertSame(10, $this->profileOf($user)->total_points);
    }

    public function test_dashboard_shows_level_points_and_streak(): void
    {
        [$user, $enrollment, $lesson] = $this->enrolledLearner();
        $this->actingAs($user)->post(route('learn.complete', [$enrollment, $lesson]));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Level 1')
            ->assertSee('10 points')
            ->assertSee('1-day streak');
    }

    public function test_lesson_page_links_to_the_quiz_only_when_one_is_published(): void
    {
        [$user, $enrollment, $lesson] = $this->enrolledLearner();

        $this->actingAs($user)->get(route('learn.lesson', [$enrollment, $lesson]))
            ->assertOk()->assertDontSee('Take the quiz');

        $quiz = $this->quizFor($lesson);
        $this->get(route('learn.lesson', [$enrollment, $lesson]))->assertSee('Take the quiz');

        $quiz->update(['is_published' => false]);
        $this->get(route('learn.lesson', [$enrollment, $lesson]))->assertDontSee('Take the quiz');
    }

    public function test_quiz_page_never_reveals_correct_answers_and_pass_awards_points_once(): void
    {
        [$user, $enrollment, $lesson] = $this->enrolledLearner();
        $quiz = $this->quizFor($lesson);
        [$q1, $q2] = $quiz->questions;

        $this->actingAs($user)->get(route('learn.quiz', [$enrollment, $lesson]))
            ->assertOk()
            ->assertSee('Question 0')
            ->assertDontSee('correct_index');

        $this->post(route('learn.quiz.attempt', [$enrollment, $lesson]), ['answers' => [$q1->id => 0, $q2->id => 1]])
            ->assertRedirect(route('learn.quiz', [$enrollment, $lesson]))
            ->assertSessionHas('quiz_result.passed', true)
            ->assertSessionHas('quiz_result.points_awarded', 20);

        $this->get(route('learn.quiz', [$enrollment, $lesson]))->assertOk()->assertSee('You scored 100%');

        $this->post(route('learn.quiz.attempt', [$enrollment, $lesson]), ['answers' => [$q1->id => 0, $q2->id => 1]])
            ->assertSessionHas('quiz_result.points_awarded', 0);
        $this->assertSame(20, $this->profileOf($user)->total_points);
    }

    public function test_failed_quiz_awards_nothing(): void
    {
        [$user, $enrollment, $lesson] = $this->enrolledLearner();
        $quiz = $this->quizFor($lesson);

        $this->actingAs($user)
            ->post(route('learn.quiz.attempt', [$enrollment, $lesson]), ['answers' => [$quiz->questions[0]->id => 2]])
            ->assertSessionHas('quiz_result.passed', false);

        $this->actingAs($user)
            ->get(route('learn.quiz', [$enrollment, $lesson]))
            ->assertOk()
            ->assertSee('Your answer: C')
            ->assertSee('Not correct');

        $this->assertSame(0, $this->profileOf($user)->total_points);
    }

    public function test_quiz_is_not_available_to_other_learners_or_when_unpublished(): void
    {
        [$owner, $enrollment, $lesson] = $this->enrolledLearner();
        $quiz = $this->quizFor($lesson);
        $stranger = User::factory()->student()->create();

        $this->actingAs($stranger)->get(route('learn.quiz', [$enrollment, $lesson]))->assertNotFound();
        $this->post(route('learn.quiz.attempt', [$enrollment, $lesson]), ['answers' => []])->assertNotFound();

        $quiz->update(['is_published' => false]);
        $this->actingAs($owner)->get(route('learn.quiz', [$enrollment, $lesson]))->assertNotFound();
    }

    public function test_leaderboard_lists_short_names_and_hides_opted_out_learners(): void
    {
        [$me, $myEnrollment, $lesson] = $this->enrolledLearner();
        $me->update(['name' => 'Amina Khan']);
        [$other, $otherEnrollment] = $this->enrolledLearner(inSameCourseAs: $myEnrollment);
        $other->update(['name' => 'Bilal Hassan']);
        [$hidden, $hiddenEnrollment] = $this->enrolledLearner(inSameCourseAs: $myEnrollment);
        $hidden->update(['name' => 'Secret Person']);

        $this->actingAs($hidden)->post(route('learn.complete', [$hiddenEnrollment, $lesson]));
        $this->profileOf($hidden)->update(['show_on_leaderboard' => false]);
        $this->actingAs($other)->post(route('learn.complete', [$otherEnrollment, $lesson]));
        $this->actingAs($me)->post(route('learn.complete', [$myEnrollment, $lesson]));
        // Listing is opt-in (F-081).
        $this->profileOf($other)->update(['show_on_leaderboard' => true]);
        $this->profileOf($me)->update(['show_on_leaderboard' => true]);

        // Other learners appear as "First L." only; opted-out learners do not appear at all.
        $this->get(route('leaderboard'))
            ->assertOk()
            ->assertSee('Amina K.')
            ->assertSee('Bilal H.')
            ->assertSee('You')
            ->assertDontSee('Bilal Hassan')
            ->assertDontSee('Secret');

        $this->get(route('leaderboard', ['period' => 'week']))->assertOk()->assertSee('Bilal H.');
    }

    public function test_account_saves_accent_and_leaderboard_opt_out(): void
    {
        $this->seed(DialectSeeder::class);
        [$user] = $this->enrolledLearner();
        $dialectId = Dialect::where('code', 'sudanese')->value('id');

        $payload = [
            'name' => $user->name, 'locale' => 'en', 'timezone' => 'Asia/Riyadh', 'learner_type' => 'professional',
            'dialect_id' => $dialectId, 'show_on_leaderboard' => '0',
        ];

        $this->actingAs($user)->put(route('account.update'), $payload)->assertSessionHasNoErrors();
        $profile = $this->profileOf($user);
        $this->assertSame($dialectId, $profile->dialect_id);
        $this->assertFalse($profile->show_on_leaderboard);

        $this->get(route('account'))->assertOk()->assertSee('Preferred accent');

        $this->put(route('account.update'), [...$payload, 'dialect_id' => '', 'show_on_leaderboard' => '1']);
        $this->assertNull($profile->fresh()->dialect_id);
        $this->assertTrue($profile->fresh()->show_on_leaderboard);

        $this->put(route('account.update'), [...$payload, 'dialect_id' => 9999])->assertSessionHasErrors('dialect_id');
    }

    public function test_new_pages_render_in_arabic(): void
    {
        $this->seed(DialectSeeder::class);
        [$user, $enrollment, $lesson] = $this->enrolledLearner();
        $this->quizFor($lesson);

        $this->actingAs($user)->withSession(['locale' => 'ar']);
        $this->get(route('dashboard'))->assertOk()->assertSee('المستوى 1');
        $this->get(route('leaderboard'))->assertOk()->assertSee('لوحة المتصدرين');
        $this->get(route('learn.quiz', [$enrollment, $lesson]))->assertOk()->assertSee('سؤال 0');
        $this->get(route('account'))->assertOk()->assertSee('اللهجة المفضلة');
    }
}
