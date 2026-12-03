<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\LessonPhrase;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * Reference calendar (learner in Asia/Riyadh, UTC+3): Monday 7 Dec 2026 to Sunday 13 Dec 2026.
 * Tests pin "now" to 10:00 UTC, which is 13:00 in Riyadh, on the day they call "today".
 */
class StreakGraceAndSettingsTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->learner = User::factory()->student()->create(['timezone' => 'Asia/Riyadh']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function today(string $date): void
    {
        Carbon::setTestNow("{$date} 10:00:00");
    }

    private function lastActive(string $date, int $streak = 5, array $extra = []): StudentProfile
    {
        return StudentProfile::updateOrCreate(['user_id' => $this->learner->id], [
            'last_activity_on' => $date, 'current_streak' => $streak, 'longest_streak' => $streak, ...$extra,
        ]);
    }

    private function graceDays(): array
    {
        return DB::table('streak_grace_uses')->where('user_id', $this->learner->id)->orderBy('used_on')
            ->pluck('used_on')->map(fn ($d) => substr((string) $d, 0, 10))->all();
    }

    private function record(): StudentProfile
    {
        return app(GamificationService::class)->recordActivity($this->learner->fresh())->fresh();
    }

    private function summary(): array
    {
        return app(GamificationService::class)->summary($this->learner->fresh());
    }

    public function test_a_covered_gap_spends_grace_days_and_continues_the_streak(): void
    {
        $this->lastActive('2026-12-07');
        $this->today('2026-12-09');

        $profile = $this->record();

        $this->assertSame(6, $profile->current_streak);
        $this->assertSame(['2026-12-08'], $this->graceDays());
        $this->assertSame('2026-12-09', $profile->last_activity_on->toDateString());
    }

    public function test_a_gap_longer_than_the_allowance_restarts_the_streak(): void
    {
        $this->lastActive('2026-12-07');
        $this->today('2026-12-11');   // Tue, Wed, Thu missed: three days, two allowed

        $profile = $this->record();

        $this->assertSame(1, $profile->current_streak);
        $this->assertSame(5, $profile->longest_streak);
        $this->assertSame([], $this->graceDays());
    }

    public function test_the_weekly_allowance_can_be_used_up(): void
    {
        $this->lastActive('2026-12-09', 5);
        DB::table('streak_grace_uses')->insert([
            ['user_id' => $this->learner->id, 'used_on' => '2026-12-07'],
            ['user_id' => $this->learner->id, 'used_on' => '2026-12-08'],
        ]);
        $this->today('2026-12-11');   // Thu missed, but Monday and Tuesday already used the two grace days

        $this->assertSame(0, $this->summary()['current_streak']);
        $this->assertSame(1, $this->record()->current_streak);
        $this->assertCount(2, $this->graceDays());
    }

    public function test_the_allowance_starts_again_on_monday(): void
    {
        $this->lastActive('2026-12-13', 8);
        DB::table('streak_grace_uses')->insert([
            ['user_id' => $this->learner->id, 'used_on' => '2026-12-07'],
            ['user_id' => $this->learner->id, 'used_on' => '2026-12-08'],
        ]);
        $this->today('2026-12-16');   // Mon and Tue of the new week missed: a fresh allowance of two

        $this->assertSame(8, $this->summary()['current_streak']);
        $profile = $this->record();

        $this->assertSame(9, $profile->current_streak);
        $this->assertSame(['2026-12-07', '2026-12-08', '2026-12-14', '2026-12-15'], $this->graceDays());
    }

    public function test_sunday_belongs_to_the_week_that_just_ended(): void
    {
        $this->lastActive('2026-12-12', 4);   // Saturday
        $this->today('2026-12-14');           // Monday: only Sunday missed, spent from the old week

        $this->assertSame(5, $this->record()->current_streak);
        $this->assertSame(['2026-12-13'], $this->graceDays());
    }

    public function test_a_gap_that_straddles_two_weeks_uses_each_weeks_allowance(): void
    {
        $this->lastActive('2026-12-10', 3);   // Thursday
        $this->today('2026-12-15');           // Fri, Sat, Sun (old week: three days) then Monday (new week)

        $this->assertSame(1, $this->record()->current_streak);
        $this->assertSame([], $this->graceDays());
    }

    public function test_grace_can_be_turned_off(): void
    {
        $this->lastActive('2026-12-07', 5, ['grace_days_enabled' => false]);
        $this->today('2026-12-09');

        $this->assertSame(0, $this->summary()['current_streak']);
        $this->assertSame(1, $this->record()->current_streak);
        $this->assertSame([], $this->graceDays());
    }

    public function test_a_day_already_covered_is_not_spent_twice(): void
    {
        $this->lastActive('2026-12-07');
        DB::table('streak_grace_uses')->insert(['user_id' => $this->learner->id, 'used_on' => '2026-12-08']);
        $this->today('2026-12-10');   // Tue (already covered) and Wed missed

        $profile = $this->record();

        $this->assertSame(6, $profile->current_streak);
        $this->assertSame(['2026-12-08', '2026-12-09'], $this->graceDays());

        $this->record();   // same day again changes nothing
        $this->assertCount(2, $this->graceDays());
        $this->assertSame(6, $this->learner->fresh()->studentProfile->current_streak);
    }

    public function test_the_streak_is_alive_while_the_gap_can_still_be_covered(): void
    {
        $this->lastActive('2026-12-07', 5);

        $this->today('2026-12-08');
        $this->assertSame(5, $this->summary()['current_streak']);
        $this->today('2026-12-09');   // one missed day, still covered (and nothing written by reading)
        $this->assertSame(5, $this->summary()['current_streak']);
        $this->assertSame([], $this->graceDays());
        $this->today('2026-12-11');
        $this->assertSame(0, $this->summary()['current_streak']);
    }

    public function test_week_lists_seven_days_with_derived_states_from_every_activity_source(): void
    {
        $this->today('2026-12-13');   // Sunday
        $cohort = $this->createCohort();
        $enrollment = Enrollment::create(['user_id' => $this->learner->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id, 'status' => EnrollmentStatus::Active, 'enrolled_at' => now()]);
        $lesson = $cohort->course->lessons()->first();
        $phrase = LessonPhrase::factory()->create(['lesson_id' => $lesson->id]);
        $quiz = $lesson->quiz()->create(['title_en' => 'Check', 'title_ar' => 'اختبار', 'pass_percent' => 70, 'points_reward' => 20]);

        // Monday: a phrase. Tuesday: a lesson. Wednesday: points at 01:00 Riyadh (22:00 UTC the evening before).
        // Thursday: a quiz attempt. Friday: nothing. Saturday: a grace day. Sunday: today, nothing yet.
        DB::table('phrase_progress')->insert(['user_id' => $this->learner->id, 'lesson_phrase_id' => $phrase->id, 'completed_on' => '2026-12-07', 'completed_at' => '2026-12-07 08:00:00']);
        $enrollment->completedLessons()->attach($lesson->id, ['completed_at' => '2026-12-08 09:00:00']);
        DB::table('point_events')->insert(['user_id' => $this->learner->id, 'reason' => 'lesson_completed', 'subject_type' => 'lesson', 'subject_id' => $lesson->id, 'points' => 10, 'created_at' => '2026-12-08 22:00:00']);
        DB::table('quiz_attempts')->insert(['user_id' => $this->learner->id, 'quiz_id' => $quiz->id, 'score_percent' => 50, 'passed' => false, 'answers' => '{}', 'created_at' => '2026-12-10 12:00:00', 'updated_at' => '2026-12-10 12:00:00']);
        DB::table('streak_grace_uses')->insert(['user_id' => $this->learner->id, 'used_on' => '2026-12-12']);

        $week = $this->summary()['week'];

        $this->assertSame([
            ['date' => '2026-12-07', 'state' => 'done'],
            ['date' => '2026-12-08', 'state' => 'done'],
            ['date' => '2026-12-09', 'state' => 'done'],
            ['date' => '2026-12-10', 'state' => 'done'],
            ['date' => '2026-12-11', 'state' => 'missed'],
            ['date' => '2026-12-12', 'state' => 'grace'],
            ['date' => '2026-12-13', 'state' => 'today'],
        ], $week);
    }

    public function test_week_shows_today_and_future_days_and_flips_today_to_done_after_activity(): void
    {
        $this->today('2026-12-09');   // Wednesday
        $this->lastActive('2026-12-07');
        DB::table('streak_grace_uses')->insert(['user_id' => $this->learner->id, 'used_on' => '2026-12-08']);
        DB::table('point_events')->insert(['user_id' => $this->learner->id, 'reason' => 'lesson_completed', 'subject_type' => 'lesson', 'subject_id' => 1, 'points' => 10, 'created_at' => '2026-12-07 08:00:00']);

        $states = fn () => array_column($this->summary()['week'], 'state');

        $this->assertSame(['done', 'grace', 'today', 'future', 'future', 'future', 'future'], $states());

        $this->record();
        $this->assertSame(['done', 'grace', 'done', 'future', 'future', 'future', 'future'], $states());
    }

    public function test_existing_summary_fields_keep_their_shape(): void
    {
        $this->today('2026-12-09');

        $summary = $this->summary();

        $this->assertSame(['points', 'level', 'level_progress_percent', 'points_to_next_level', 'current_streak', 'longest_streak', 'week'], array_keys($summary));
        $this->assertSame(0, $summary['current_streak']);
        $this->assertSame(1, $summary['level']);
    }

    public function test_settings_update_the_profile_and_come_back_in_the_user_resource(): void
    {
        $this->actingAs($this->learner, 'sanctum')
            ->patchJson('/api/v1/me/settings', ['quiet_mode' => true, 'grace_days_enabled' => false, 'teacher_gender_preference' => 'women', 'daily_goal' => 7])
            ->assertOk()
            ->assertJsonPath('data.profile.quiet_mode', true)
            ->assertJsonPath('data.profile.grace_days_enabled', false)
            ->assertJsonPath('data.profile.teacher_gender_preference', 'women')
            ->assertJsonPath('data.profile.daily_goal', 7);

        $this->actingAs($this->learner, 'sanctum')->patchJson('/api/v1/me/settings', ['daily_goal' => 4])
            ->assertJsonPath('data.profile.daily_goal', 4)
            ->assertJsonPath('data.profile.quiet_mode', true);

        $this->actingAs($this->learner, 'sanctum')->getJson('/api/v1/me')
            ->assertJsonPath('data.profile.teacher_gender_preference', 'women');
    }

    public function test_new_profiles_have_the_documented_defaults(): void
    {
        $this->actingAs($this->learner, 'sanctum')->patchJson('/api/v1/me/settings', [])->assertOk()
            ->assertJsonPath('data.profile.quiet_mode', false)
            ->assertJsonPath('data.profile.grace_days_enabled', true)
            ->assertJsonPath('data.profile.teacher_gender_preference', 'any')
            ->assertJsonPath('data.profile.daily_goal', 3);
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs($this->learner, 'sanctum');

        $this->patchJson('/api/v1/me/settings', ['quiet_mode' => 'maybe'])->assertJsonValidationErrors('quiet_mode');
        $this->patchJson('/api/v1/me/settings', ['grace_days_enabled' => 'x'])->assertJsonValidationErrors('grace_days_enabled');
        $this->patchJson('/api/v1/me/settings', ['teacher_gender_preference' => 'other'])->assertJsonValidationErrors('teacher_gender_preference');
        $this->patchJson('/api/v1/me/settings', ['daily_goal' => 0])->assertJsonValidationErrors('daily_goal');
        $this->patchJson('/api/v1/me/settings', ['daily_goal' => 21])->assertJsonValidationErrors('daily_goal');
        $this->patchJson('/api/v1/me/settings', ['daily_goal' => 'abc'])->assertJsonValidationErrors('daily_goal');
        $this->patchJson('/api/v1/me/settings', ['daily_goal' => 20])->assertOk();
    }

    public function test_settings_require_a_login(): void
    {
        $this->patchJson('/api/v1/me/settings', ['daily_goal' => 5])->assertUnauthorized();
    }

    public function test_the_existing_patch_me_still_works_and_ignores_the_new_settings(): void
    {
        $this->actingAs($this->learner, 'sanctum')
            ->patchJson('/api/v1/me', ['show_on_leaderboard' => false, 'teacher_gender_preference' => 'men', 'daily_goal' => 9])
            ->assertOk()
            ->assertJsonPath('data.profile.show_on_leaderboard', false)
            ->assertJsonPath('data.profile.teacher_gender_preference', 'any')
            ->assertJsonPath('data.profile.daily_goal', 3);
    }

    public function test_teacher_gender_preference_is_never_shown_to_other_users_or_on_leaderboards(): void
    {
        $this->learner->studentProfile()->create(['teacher_gender_preference' => 'women', 'total_points' => 50, 'show_on_leaderboard' => true]);
        $other = User::factory()->student()->create();
        $other->studentProfile()->create(['total_points' => 10]);

        foreach (['all', 'week'] as $period) {
            $body = $this->actingAs($other, 'sanctum')->getJson("/api/v1/leaderboard?period={$period}")->assertOk()->getContent();
            $this->assertStringNotContainsString('teacher_gender_preference', $body);
            $this->assertStringNotContainsString('women', $body);
        }
        $this->assertStringContainsString(User::shortDisplayName($this->learner->name), $this->actingAs($other, 'sanctum')->getJson('/api/v1/leaderboard')->getContent());

        $this->actingAs($other, 'sanctum')->getJson('/api/v1/me')->assertJsonPath('data.profile.teacher_gender_preference', 'any');
    }

    public function test_web_account_saves_the_four_settings_with_validation(): void
    {
        $payload = ['name' => $this->learner->name, 'locale' => 'en', 'timezone' => 'Asia/Riyadh', 'learner_type' => 'professional'];

        $this->actingAs($this->learner)->put(route('account.update'), [
            ...$payload, 'quiet_mode' => '1', 'grace_days_enabled' => '0', 'teacher_gender_preference' => 'men', 'daily_goal' => '6',
        ])->assertSessionHasNoErrors();

        $profile = $this->learner->fresh()->studentProfile;
        $this->assertTrue($profile->quiet_mode);
        $this->assertFalse($profile->grace_days_enabled);
        $this->assertSame('men', $profile->teacher_gender_preference);
        $this->assertSame(6, $profile->daily_goal);

        $this->put(route('account.update'), [...$payload, 'daily_goal' => '99'])->assertSessionHasErrors('daily_goal');
        $this->put(route('account.update'), [...$payload, 'teacher_gender_preference' => 'x'])->assertSessionHasErrors('teacher_gender_preference');

        $this->get(route('account'))->assertOk()->assertSee('Quiet mode')->assertSee('Grace days')->assertSee('Daily goal')->assertSee('Teacher preference');
    }
}
