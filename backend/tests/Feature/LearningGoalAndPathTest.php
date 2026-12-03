<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class LearningGoalAndPathTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private Lesson $lesson;

    private User $learner;

    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();

        $cohort = $this->createCohort();
        $this->lesson = $cohort->course->lessons()->first();
        $this->learner = User::factory()->student()->create(['timezone' => 'Asia/Riyadh']);
        $this->enrollment = $this->enroll($this->learner, $cohort);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function enroll(User $user, $cohort, EnrollmentStatus $status = EnrollmentStatus::Active): Enrollment
    {
        return Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => $status, 'enrolled_at' => now(),
        ]);
    }

    private function publishedPhrase(?Lesson $lesson = null): LessonPhrase
    {
        $phrase = LessonPhrase::factory()->create(['lesson_id' => ($lesson ?? $this->lesson)->id]);
        PhraseVariant::factory()->published()->create(['lesson_phrase_id' => $phrase->id]);

        return $phrase;
    }

    private function complete(LessonPhrase $phrase, array $body = ['mode' => 'listen'], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->learner, 'sanctum')->postJson("/api/v1/phrases/{$phrase->id}/complete", $body);
    }

    public function test_completing_a_phrase_is_idempotent_per_day_and_counts_the_goal(): void
    {
        Carbon::setTestNow('2026-12-09 10:00:00');
        $phrase = $this->publishedPhrase();

        $first = $this->complete($phrase)->assertOk()
            ->assertJsonPath('recorded', true)
            ->assertJsonPath('points_awarded', 0)
            ->assertJsonPath('daily_goal', ['target' => 3, 'done' => 1, 'remaining' => 2, 'date' => '2026-12-09'])
            ->assertJsonPath('gamification.current_streak', 1);
        $this->assertCount(7, $first->json('gamification.week'));

        $this->complete($phrase)->assertOk()
            ->assertJsonPath('recorded', false)
            ->assertJsonPath('daily_goal.done', 1);

        $this->assertSame(1, DB::table('phrase_progress')->count());
        $this->assertNull(DB::table('phrase_progress')->value('score_percent'));
    }

    public function test_the_day_boundary_follows_the_learners_timezone(): void
    {
        $phrase = $this->publishedPhrase();

        // 21:30 UTC is 00:30 the next day in Riyadh.
        Carbon::setTestNow('2026-12-09 21:30:00');
        $this->complete($phrase)->assertJsonPath('daily_goal.date', '2026-12-10')->assertJsonPath('recorded', true);

        // Still the same Riyadh day, although UTC rolled over.
        Carbon::setTestNow('2026-12-10 02:00:00');
        $this->complete($phrase)->assertJsonPath('recorded', false);

        // 21:30 UTC the same evening is a new Riyadh day, so it counts again.
        Carbon::setTestNow('2026-12-10 21:30:00');
        $this->complete($phrase)->assertJsonPath('recorded', true)->assertJsonPath('daily_goal.done', 1);

        $this->assertSame(['2026-12-10', '2026-12-11'], DB::table('phrase_progress')->orderBy('id')->pluck('completed_on')->all());
    }

    public function test_access_rules_and_unpublished_phrases_return_404(): void
    {
        $phrase = $this->publishedPhrase();
        $stranger = User::factory()->student()->create();
        $this->complete($phrase, as: $stranger)->assertNotFound();

        $this->enroll($stranger, $this->createCohort(), EnrollmentStatus::Cancelled);
        $this->complete($phrase, as: $stranger)->assertNotFound();

        $this->lesson->update(['is_preview' => true]);
        $this->complete($phrase, as: $stranger)->assertOk()->assertJsonPath('recorded', true);

        $draft = LessonPhrase::factory()->create(['lesson_id' => $this->lesson->id]);
        PhraseVariant::factory()->draft()->create(['lesson_phrase_id' => $draft->id]);
        $this->complete($draft)->assertNotFound();
    }

    public function test_completing_a_phrase_requires_a_login(): void
    {
        $phrase = $this->publishedPhrase();

        $this->postJson("/api/v1/phrases/{$phrase->id}/complete")->assertUnauthorized();
    }

    public function test_speak_mode_is_rejected_unless_voice_scoring_is_on(): void
    {
        $phrase = $this->publishedPhrase();

        $this->complete($phrase, ['mode' => 'speak'])->assertUnprocessable()->assertJsonValidationErrors('mode');
        $this->complete($phrase, ['mode' => 'shout'])->assertUnprocessable();
        $this->assertSame(0, DB::table('phrase_progress')->count());

        config(['lisan.features.voice_scoring' => true]);
        $this->complete($phrase, ['mode' => 'speak'])->assertOk();
        $this->assertSame('speak', DB::table('phrase_progress')->value('mode'));
    }

    public function test_completing_a_phrase_records_streak_activity(): void
    {
        Carbon::setTestNow('2026-12-09 10:00:00');
        $this->assertNull($this->learner->studentProfile?->last_activity_on);

        $this->complete($this->publishedPhrase());

        $profile = $this->learner->fresh()->studentProfile;
        $this->assertSame('2026-12-09', $profile->last_activity_on->toDateString());
        $this->assertSame(1, $profile->current_streak);
    }

    public function test_phrase_points_are_zero_by_default_and_once_per_phrase_when_configured(): void
    {
        $phrase = $this->publishedPhrase();
        $this->complete($phrase)->assertJsonPath('points_awarded', 0);
        $this->assertSame(0, DB::table('point_events')->count());

        config(['lisan.gamification.phrase_points' => 4]);
        Carbon::setTestNow('2026-12-09 10:00:00');
        $other = $this->publishedPhrase();

        $this->complete($other)->assertJsonPath('points_awarded', 4)->assertJsonPath('gamification.points', 4);
        Carbon::setTestNow('2026-12-10 10:00:00');
        $this->complete($other)->assertJsonPath('recorded', true)->assertJsonPath('points_awarded', 0)->assertJsonPath('gamification.points', 4);
        $this->assertSame('phrase_completed', DB::table('point_events')->value('reason'));
    }

    public function test_me_progress_gains_daily_goal_and_keeps_existing_fields(): void
    {
        Carbon::setTestNow('2026-12-09 10:00:00');
        $this->learner->studentProfile()->create(['daily_goal' => 2]);
        $this->complete($this->publishedPhrase());
        $this->complete($this->publishedPhrase());
        $this->complete($this->publishedPhrase());

        $response = $this->actingAs($this->learner, 'sanctum')->getJson('/api/v1/me/progress')->assertOk()
            ->assertJsonPath('data.daily_goal', ['target' => 2, 'done' => 3, 'remaining' => 0, 'date' => '2026-12-09']);

        foreach (['points', 'level', 'level_progress_percent', 'points_to_next_level', 'current_streak', 'longest_streak'] as $key) {
            $response->assertJsonStructure(['data' => [$key]]);
        }
    }

    public function test_path_states_with_sequential_unlock(): void
    {
        $course = $this->enrollment->course;
        $module2 = $course->modules()->create(['title_en' => 'Module 2', 'title_ar' => 'الوحدة ٢', 'sort' => 2]);
        $third = $module2->lessons()->create(['title_en' => 'Lesson 3', 'title_ar' => 'الدرس ٣', 'sort' => 1]);
        $this->publishedPhrase($third);
        [$l1, $l2] = $course->modules()->first()->lessons;

        $path = fn () => $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/enrollments/{$this->enrollment->id}/path")->assertOk();

        $path()->assertJsonPath('data.sequential_unlock', true)
            ->assertJsonPath('data.current_lesson_id', $l1->id)
            ->assertJsonPath('data.units.0.state', 'now')
            ->assertJsonPath('data.units.0.steps.0.state', 'now')
            ->assertJsonPath('data.units.0.steps.1.state', 'locked')
            ->assertJsonPath('data.units.1.state', 'locked')
            ->assertJsonPath('data.units.1.steps.0.state', 'locked')
            ->assertJsonPath('data.units.1.steps.0.has_phrases', true)
            ->assertJsonPath('data.units.0.steps.0.has_phrases', false);

        $this->enrollment->completedLessons()->attach([$l1->id => ['completed_at' => now()], $l2->id => ['completed_at' => now()]]);

        $path()->assertJsonPath('data.units.0.state', 'complete')
            ->assertJsonPath('data.units.0.completed_steps', 2)
            ->assertJsonPath('data.units.1.state', 'now')
            ->assertJsonPath('data.units.1.steps.0.state', 'now')
            ->assertJsonPath('data.current_lesson_id', $third->id);

        $this->enrollment->completedLessons()->attach($third->id, ['completed_at' => now()]);
        $path()->assertJsonPath('data.current_lesson_id', null)->assertJsonPath('data.units.1.state', 'complete');
    }

    public function test_nothing_is_locked_when_sequential_unlock_is_off(): void
    {
        config(['lisan.learning.sequential_unlock' => false]);

        $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/enrollments/{$this->enrollment->id}/path")->assertOk()
            ->assertJsonPath('data.sequential_unlock', false)
            ->assertJsonPath('data.units.0.steps.0.state', 'now')
            ->assertJsonPath('data.units.0.steps.1.state', 'open');
    }

    public function test_path_is_only_for_the_learners_own_active_enrollment(): void
    {
        $other = User::factory()->student()->create();

        $this->actingAs($other, 'sanctum')->getJson("/api/v1/enrollments/{$this->enrollment->id}/path")->assertNotFound();

        $this->enrollment->update(['status' => EnrollmentStatus::Cancelled]);
        $this->actingAs($this->learner, 'sanctum')->getJson("/api/v1/enrollments/{$this->enrollment->id}/path")->assertNotFound();
    }
}
