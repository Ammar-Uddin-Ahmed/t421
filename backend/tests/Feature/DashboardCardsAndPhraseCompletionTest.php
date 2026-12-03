<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Dialect;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\PhraseService;
use Database\Seeders\DialectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** The web dashboard's Streak and Daily goal cards, and the lesson page's phrase completion call. */
class DashboardCardsAndPhraseCompletionTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private User $learner;

    private Enrollment $enrollment;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DialectSeeder::class);
        $this->travelTo(now('UTC')->setDate(2026, 12, 3)->setTime(12, 0));   // a Thursday
        $cohort = $this->createCohort();
        $this->lesson = $cohort->course->lessons()->first();
        $this->learner = User::factory()->student()->create(['timezone' => 'UTC']);
        $this->enrollment = Enrollment::create([
            'user_id' => $this->learner->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function profile(array $attributes): void
    {
        StudentProfile::updateOrCreate(['user_id' => $this->learner->id], $attributes);
    }

    private function phrase(string $state = 'published', ?Lesson $lesson = null): LessonPhrase
    {
        $phrase = LessonPhrase::factory()->create(['lesson_id' => ($lesson ?? $this->lesson)->id]);
        PhraseVariant::factory()->{$state}()->create(['lesson_phrase_id' => $phrase->id, 'dialect_id' => Dialect::where('code', 'gulf')->value('id')]);

        return $phrase;
    }

    private function dashboard()
    {
        return $this->actingAs($this->learner)->get(route('dashboard'));
    }

    private function completeUrl(LessonPhrase $phrase): string
    {
        return route('learn.phrase.complete', [$this->enrollment, $this->lesson, $phrase]);
    }

    public function test_streak_card_shows_each_day_state_and_the_grace_sentence(): void
    {
        $this->profile(['current_streak' => 3, 'longest_streak' => 3, 'last_activity_on' => '2026-12-02']);
        DB::table('streak_grace_uses')->insert(['user_id' => $this->learner->id, 'used_on' => '2026-12-01']);

        $this->dashboard()->assertOk()
            ->assertSee('Streak')
            ->assertSee('Grace day: Grace day', false)
            ->assertSee('Wed: Done', false)
            ->assertSee('Mon: No activity', false)
            ->assertSee('Today: Today', false)
            ->assertSee('Fri: Upcoming', false)
            ->assertSee('Tuesday used a grace day, so your streak is safe.');
    }

    public function test_grace_sentence_is_absent_when_the_week_has_no_grace_day(): void
    {
        $this->profile(['current_streak' => 2, 'longest_streak' => 2, 'last_activity_on' => '2026-12-02']);

        $this->dashboard()->assertOk()
            ->assertSee('Wed: Done', false)
            ->assertDontSee('grace day, so your streak is safe');
    }

    public function test_quiet_mode_hides_the_streak_card_and_the_streak_nudge_but_keeps_the_daily_goal(): void
    {
        $this->profile(['quiet_mode' => true, 'last_activity_on' => '2026-12-02', 'current_streak' => 3]);
        DB::table('streak_grace_uses')->insert(['user_id' => $this->learner->id, 'used_on' => '2026-12-01']);

        $this->dashboard()->assertOk()
            ->assertDontSee('Wed: Done', false)
            ->assertDontSee('grace day, so your streak is safe')
            ->assertSee('Daily goal');

        $this->profile(['quiet_mode' => true, 'current_streak' => 0, 'last_activity_on' => null]);
        $this->dashboard()->assertOk()->assertDontSee('Start a streak today');

        $this->profile(['quiet_mode' => false]);
        $this->dashboard()->assertOk()->assertSee('Start a streak today');
    }

    public function test_daily_goal_card_shows_done_of_target_and_what_is_left(): void
    {
        $this->profile(['daily_goal' => 3]);
        $service = app(PhraseService::class);
        $service->complete($this->learner, $this->phrase());
        $service->complete($this->learner, $this->phrase());

        $this->dashboard()->assertOk()
            ->assertSee('2/3', false)
            ->assertSee('1 phrase left')
            ->assertDontSee('Daily goal reached');

        $service->complete($this->learner, $this->phrase());
        $this->dashboard()->assertOk()->assertSee('3/3', false)->assertSee('Daily goal reached');
    }

    public function test_complete_route_records_the_phrase_once_per_day_and_returns_the_daily_goal(): void
    {
        $this->profile(['daily_goal' => 3]);
        $phrase = $this->phrase();

        $this->actingAs($this->learner)->postJson($this->completeUrl($phrase))
            ->assertOk()->assertJson(['recorded' => true, 'daily_goal' => ['target' => 3, 'done' => 1, 'remaining' => 2]]);
        $this->actingAs($this->learner)->postJson($this->completeUrl($phrase))
            ->assertOk()->assertJson(['recorded' => false, 'daily_goal' => ['done' => 1]]);

        $this->assertSame(1, DB::table('phrase_progress')->where('user_id', $this->learner->id)->count());
        $this->assertSame('listen', DB::table('phrase_progress')->value('mode'));
    }

    public function test_complete_route_rules(): void
    {
        $phrase = $this->phrase();

        $this->postJson($this->completeUrl($phrase))->assertUnauthorized();
        $this->post($this->completeUrl($phrase))->assertRedirect(route('login'));

        $other = User::factory()->student()->create();
        $this->actingAs($other)->postJson($this->completeUrl($phrase))->assertNotFound();

        $this->actingAs($this->learner)->postJson($this->completeUrl($this->phrase('draft')))->assertNotFound();
        $this->actingAs($this->learner)->postJson($this->completeUrl($this->phrase('inReview')))->assertNotFound();

        $this->enrollment->update(['status' => EnrollmentStatus::Cancelled]);
        $this->actingAs($this->learner)->postJson($this->completeUrl($phrase))->assertNotFound();

        $this->assertSame(0, DB::table('phrase_progress')->count());
    }

    public function test_lesson_page_hands_the_complete_url_to_the_phrase_section(): void
    {
        $this->phrase();

        $this->actingAs($this->learner)->get(route('learn.lesson', [$this->enrollment, $this->lesson]))
            ->assertOk()->assertSee('phrases\/PHRASE\/complete', false);
    }

    public function test_dev_dashboard_cards_route_is_local_only(): void
    {
        $this->assertFalse(Route::has('dev.dashboard-cards'));
        $this->get('/dev/dashboard-cards')->assertNotFound();

        $this->app['env'] = 'local';
        Route::middleware('web')->group(base_path('routes/web.php'));
        Route::getRoutes()->refreshNameLookups();

        $this->get('/dev/dashboard-cards')->assertOk()->assertSee('Streak')->assertSee('Daily goal');
        $this->get('/dev/dashboard-cards?quiet=1')->assertOk()->assertDontSee('grace day, so your streak is safe');
    }
}
