<?php

namespace Tests\Feature\Filament;

use App\Enums\EnrollmentStatus;
use App\Enums\LearnerType;
use App\Filament\Tutor\Widgets\CohortProgress;
use App\Filament\Tutor\Widgets\LearnerActivityChart;
use App\Filament\Tutor\Widgets\TutorStatsOverview;
use App\Filament\Tutor\Widgets\UpcomingSessions;
use App\Filament\Widgets\AdminStatsOverview;
use App\Filament\Widgets\EnrollmentsByTrackChart;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\SignupsChart;
use App\Filament\Widgets\UpcomingLiveClasses;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    public function test_admin_dashboard_renders_with_the_new_widgets(): void
    {
        $this->seed(DemoSeeder::class);
        Filament::setCurrentPanel('admin');
        $admin = User::where('email', 'admin@lisan.test')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Sales, learners and classes at a glance.')
            ->assertSeeLivewire(AdminStatsOverview::class)
            ->assertSeeLivewire(RevenueChart::class)
            ->assertSeeLivewire(EnrollmentsByTrackChart::class)
            ->assertSeeLivewire(SignupsChart::class)
            ->assertSeeLivewire(UpcomingLiveClasses::class)
            ->assertSeeLivewire(LatestOrders::class);

        Livewire::test(AdminStatsOverview::class)->assertOk()->assertSee('Net revenue this month')->assertSee('Active cohorts');
        Livewire::test(EnrollmentsByTrackChart::class)->assertOk();
        Livewire::test(SignupsChart::class)->assertOk();
        Livewire::test(UpcomingLiveClasses::class)->assertOk();
        Livewire::test(LatestOrders::class)->assertOk();

        foreach (['30d', '12w', '12m'] as $period) {
            Livewire::test(RevenueChart::class)->set('filter', $period)->assertOk();
        }

        $this->get('/admin?lang=ar')->assertOk()->assertSee('المبيعات والمتعلمون والحصص في لمحة.');
    }

    public function test_sign_up_figures_exclude_child_learners(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());

        $adult = User::factory()->student()->create();
        StudentProfile::create(['user_id' => $adult->id, 'learner_type' => LearnerType::Professional]);
        User::factory()->student()->create();
        $child = User::factory()->student()->create();
        StudentProfile::create(['user_id' => $child->id, 'learner_type' => LearnerType::Child]);
        User::factory()->parent()->create();

        $this->assertSame(2, AdminStatsOverview::adultLearners()->count());
        $this->assertFalse(AdminStatsOverview::adultLearners()->whereKey($child->id)->exists());

        $data = $this->invokeProtected(Livewire::test(SignupsChart::class)->instance(), 'getData');
        $this->assertSame(2.0, array_sum($data['datasets'][0]['data']));
    }

    public function test_tutor_dashboard_renders_with_the_new_widgets(): void
    {
        $this->seed(DemoSeeder::class);
        Filament::setCurrentPanel('tutor');
        $this->actingAs(User::where('email', 'tutor.omar@lisan.test')->firstOrFail());

        $this->get('/tutor')
            ->assertOk()
            ->assertSee('Omar')
            ->assertSeeLivewire(TutorStatsOverview::class)
            ->assertSeeLivewire(LearnerActivityChart::class)
            ->assertSeeLivewire(CohortProgress::class)
            ->assertSeeLivewire(UpcomingSessions::class);

        Livewire::test(TutorStatsOverview::class)->assertOk()->assertSee('My active cohorts');
        Livewire::test(LearnerActivityChart::class)->assertOk();
        Livewire::test(CohortProgress::class)->assertOk()->assertSee('Cohort progress');

        $this->get('/tutor?lang=ar')->assertOk()->assertSee('مجموعاتك وحصصك ونشاط متعلميك هذا الأسبوع.');
    }

    public function test_tutor_dashboard_only_counts_the_tutors_own_cohorts(): void
    {
        Filament::setCurrentPanel('tutor');
        $mine = $this->createCohort();
        $theirs = $this->createCohort('quran');

        $this->enrolWithActivity($mine, learners: 2);
        $this->enrolWithActivity($theirs, learners: 3);

        $this->actingAs($mine->tutor);

        $stats = collect($this->invokeProtected(Livewire::test(TutorStatsOverview::class)->instance(), 'getStats'))
            ->mapWithKeys(fn (Stat $stat): array => [(string) $stat->getLabel() => $stat->getValue()]);
        $this->assertSame('1', $stats['My active cohorts']);
        $this->assertSame('2', $stats['My learners']);

        $chart = $this->invokeProtected(Livewire::test(LearnerActivityChart::class)->instance(), 'getData');
        $this->assertSame(2.0, array_sum($chart['datasets'][0]['data']), 'Lesson completions are limited to my cohorts.');
        $this->assertSame(2.0, array_sum($chart['datasets'][1]['data']), 'Quiz attempts are limited to my cohorts.');

        $cohorts = Livewire::test(CohortProgress::class)->instance()->getCohorts();
        $this->assertCount(1, $cohorts);
        $this->assertSame(50, $cohorts[0]['progress']);
        $this->assertSame(2, $cohorts[0]['learners']);
    }

    /** Enrols learners at 50% progress, each with one completed lesson and one quiz attempt this week. */
    private function enrolWithActivity(Cohort $cohort, int $learners): void
    {
        /** @var Lesson $lesson */
        $lesson = $cohort->course->lessons()->firstOrFail();
        $quiz = $lesson->quiz()->create(['title_en' => 'Check', 'title_ar' => 'اختبار', 'pass_percent' => 70, 'points_reward' => 20]);

        foreach (range(1, $learners) as $i) {
            $user = User::factory()->student()->create();
            $enrollment = Enrollment::create([
                'user_id' => $user->id,
                'course_id' => $cohort->course_id,
                'cohort_id' => $cohort->id,
                'status' => EnrollmentStatus::Active,
                'progress_percent' => 50,
                'enrolled_at' => now(),
            ]);
            $enrollment->completedLessons()->attach($lesson->id, ['completed_at' => now()]);
            QuizAttempt::create(['user_id' => $user->id, 'quiz_id' => $quiz->id, 'score_percent' => 80, 'passed' => true, 'answers' => []]);
        }
    }

    private function invokeProtected(object $widget, string $method): mixed
    {
        return (fn () => $this->{$method}())->call($widget);
    }
}
