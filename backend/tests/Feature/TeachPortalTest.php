<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CohortProgressReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** The read-only tutor view at /teach. */
class TeachPortalTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private function learner(Cohort $cohort, string $name, int $enrolledDaysAgo, ?int $activeDaysAgo, int $points = 0): Enrollment
    {
        $user = User::factory()->student()->create(['name' => $name]);
        $enrollment = Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now()->subDays($enrolledDaysAgo),
        ]);
        DB::table('student_profiles')->updateOrInsert(['user_id' => $user->id], ['total_points' => $points, 'created_at' => now(), 'updated_at' => now()]);

        if ($activeDaysAgo !== null) {
            DB::table('lesson_progress')->insert([
                'enrollment_id' => $enrollment->id,
                'lesson_id' => $cohort->course->lessons()->first()->id,
                'completed_at' => now()->subDays($activeDaysAgo),
            ]);
            $enrollment->recalculateProgress();
        }

        return $enrollment;
    }

    public function test_tutor_sees_own_cohort_with_correct_numbers(): void
    {
        $cohort = $this->createCohort();
        $this->learner($cohort, 'Amina Khan', 20, 1, 120);   // on track, 1 of 2 lessons = 50%
        $this->learner($cohort, 'Bilal Hassan', 20, 4, 30);   // slowing
        $this->learner($cohort, 'Sara Ahmed', 20, null);       // no activity: needs a nudge, 0%

        $response = $this->actingAs($cohort->tutor)->get(route('teach.cohort', $cohort));

        $response->assertOk()
            ->assertSee('Amina K.')->assertSee('Bilal H.')->assertSee('Sara A.')
            ->assertDontSee('Amina Khan')
            ->assertSeeInOrder(['Learners enrolled', '3', 'Active this week', '2', 'Average progress', '33%', 'Needs a nudge', '1'])
            ->assertSee('On track')->assertSee('Slowing')
            ->assertDontSee('Export report')->assertDontSee('Send nudge');

        $report = app(CohortProgressReport::class)->forCohort($cohort);
        $this->assertSame(3, $report['learners']);
        $this->assertSame(2, $report['active_this_week']);
        $this->assertSame(33, $report['average_progress']);
        $this->assertSame(1, $report['needs_nudge']);
    }

    public function test_status_rule_boundaries(): void
    {
        $report = new CohortProgressReport;
        $now = now();

        $this->assertSame('on_track', $report->statusFor($now->copy()->subDays(2), $now->copy()->subDays(30), $now));
        $this->assertSame('slowing', $report->statusFor($now->copy()->subDays(3), $now->copy()->subDays(30), $now));
        $this->assertSame('needs_nudge', $report->statusFor($now->copy()->subDays(5), $now->copy()->subDays(30), $now));
        $this->assertSame('on_track', $report->statusFor(null, $now->copy()->subDay(), $now));
        $this->assertSame('needs_nudge', $report->statusFor(null, $now->copy()->subDays(9), $now));
    }

    public function test_empty_cohort_renders_empty_state(): void
    {
        $cohort = $this->createCohort();

        $this->actingAs($cohort->tutor)->get(route('teach.cohort', $cohort))
            ->assertOk()->assertSee('No learners are enrolled in this class yet.');
    }

    public function test_index_redirects_to_single_cohort_and_lists_several(): void
    {
        $cohort = $this->createCohort();
        $this->actingAs($cohort->tutor)->get(route('teach.index'))->assertRedirect(route('teach.cohort', $cohort));

        $second = $this->createCohort(cohortOverrides: ['tutor_id' => $cohort->tutor_id, 'name' => 'Evening group']);
        $this->actingAs($cohort->tutor)->get(route('teach.index'))->assertOk()->assertSee('Test cohort')->assertSee('Evening group');
        $this->assertSame($cohort->tutor_id, $second->tutor_id);
    }

    public function test_another_tutor_student_and_admin_are_forbidden(): void
    {
        $cohort = $this->createCohort();

        $this->actingAs(User::factory()->tutor()->create())->get(route('teach.cohort', $cohort))->assertForbidden();
        $this->actingAs(User::factory()->student()->create())->get(route('teach.cohort', $cohort))->assertForbidden();
        $this->actingAs(User::factory()->student()->create())->get(route('teach.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('teach.cohort', $cohort))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $cohort = $this->createCohort();

        $this->get(route('teach.index'))->assertRedirect(route('login'));
        $this->get(route('teach.cohort', $cohort))->assertRedirect(route('login'));
    }
}
