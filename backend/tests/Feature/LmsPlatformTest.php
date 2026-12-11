<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Filament\Resources\TeacherRatings\Pages\ListTeacherRatings;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\ChildProfile;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\GradeProgramme;
use App\Models\GuardianConsent;
use App\Models\Institution;
use App\Models\LearnerProgression;
use App\Models\LiveSession;
use App\Models\Mission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\TeacherRating;
use App\Models\User;
use App\Services\AcademicStructureService;
use App\Services\LearningAnalytics;
use App\Services\MissionService;
use App\Services\Payments\PaymentService;
use App\Services\TeacherRatingService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * LMS and platform, part 2: F-111 ratings, F-112 academic structure and progression, F-113 objectives and prerequisites,
 * F-114 missions, F-115 analytics and F-071 the parent's view of a linked child.
 */
class LmsPlatformTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private function enroll(User $user, Cohort $cohort, array $overrides = []): Enrollment
    {
        return Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(), ...$overrides,
        ]);
    }

    private function learner(string $band = '18+', string $name = 'Amal Learner'): User
    {
        $user = User::factory()->student()->create(['name' => $name]);
        $user->studentProfile()->create(['age_band' => $band]);

        return $user;
    }

    private function gradedSubmission(Cohort $cohort, User $learner): AssignmentSubmission
    {
        $assignment = Assignment::create(['cohort_id' => $cohort->id, 'title' => 'Write an email', 'instructions' => 'Two lines.',
            'due_at' => now()->addDay(), 'max_score' => 20, 'created_by' => $cohort->tutor_id]);

        return AssignmentSubmission::create(['assignment_id' => $assignment->id, 'user_id' => $learner->id, 'body' => 'Marhaba',
            'submitted_at' => now(), 'score' => 18, 'graded_by' => $cohort->tutor_id, 'graded_at' => now()]);
    }

    // ---- F-111 ratings ----

    public function test_a_learner_rates_a_graded_assignment_and_the_comment_waits_for_moderation(): void
    {
        $cohort = $this->createCohort();
        $learner = $this->learner();
        $this->enroll($learner, $cohort);
        $submission = $this->gradedSubmission($cohort, $learner);

        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.ratings.pending'))
            ->assertOk()->assertJsonPath('data.0.subject_type', 'assignment')->assertJsonPath('data.0.subject_id', $submission->assignment_id);

        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.ratings.store'), [
            'subject_type' => 'assignment', 'subject_id' => $submission->assignment_id, 'stars' => 4, 'comment' => 'Clear feedback',
        ])->assertCreated()->assertJsonPath('data.status', 'pending');

        $teacher = $cohort->tutor;
        $summary = app(TeacherRatingService::class)->summaryFor($teacher);
        $this->assertSame(1, $summary['count']);
        $this->assertSame(4.0, (float) $summary['average']);
        $this->assertSame([], $summary['comments'], 'An unmoderated comment is not shown to the teacher.');

        app(TeacherRatingService::class)->moderate(TeacherRating::first(), User::factory()->admin()->create(), TeacherRating::APPROVED);
        $this->actingAs($teacher, 'sanctum')->getJson(route('api.v1.ratings.mine'))
            ->assertOk()->assertJsonPath('data.comments.0.comment', 'Clear feedback')->assertJsonMissing(['name' => $learner->name]);

        // Only once per thing.
        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.ratings.store'), ['subject_type' => 'assignment', 'subject_id' => $submission->assignment_id, 'stars' => 5])
            ->assertUnprocessable();
        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.ratings.pending'))->assertJsonCount(0, 'data');
    }

    public function test_only_participants_can_rate_and_children_give_stars_without_comments(): void
    {
        $cohort = $this->createCohort();
        $session = LiveSession::create(['cohort_id' => $cohort->id, 'tutor_id' => $cohort->tutor_id, 'title' => 'Week 1', 'starts_at' => now()->subDay()]);
        $outsider = $this->learner();

        $this->actingAs($outsider, 'sanctum')->postJson(route('api.v1.ratings.store'), ['subject_type' => 'live_session', 'subject_id' => $session->id, 'stars' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('subject_id');

        $child = $this->learner('9-12', 'Sara Child');
        $this->enroll($child, $cohort);
        $session->attendances()->create(['user_id' => $child->id, 'joined_at' => now()->subDay()]);

        $this->actingAs($child)->post(route('ratings.store'), ['subject_type' => 'live_session', 'subject_id' => $session->id, 'stars' => 5, 'comment' => 'my phone is 0500'])
            ->assertRedirect(route('ratings'));
        $rating = TeacherRating::firstOrFail();
        $this->assertNull($rating->comment, 'Free text from a child account is dropped.');
        $this->assertSame(TeacherRating::APPROVED, $rating->status);
        $this->actingAs($child)->get(route('ratings'))->assertOk()->assertDontSee('name="comment"', false);
    }

    public function test_admins_moderate_ratings_and_hidden_ratings_stop_counting(): void
    {
        $cohort = $this->createCohort();
        $learner = $this->learner();
        $this->enroll($learner, $cohort);
        $submission = $this->gradedSubmission($cohort, $learner);
        $rating = app(TeacherRatingService::class)->rate($learner, 'assignment', $submission->assignment_id, 1, 'Rude remark');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');
        Livewire::test(ListTeacherRatings::class)
            ->assertCanSeeTableRecords([$rating])
            ->callAction(TestAction::make('hide')->table($rating));

        $this->assertSame(TeacherRating::HIDDEN, $rating->fresh()->status);
        $this->assertSame(0, app(TeacherRatingService::class)->summaryFor($cohort->tutor)['count']);
    }

    // ---- F-113 objectives and prerequisites ----

    public function test_lesson_prerequisites_block_completion_on_the_server_and_objectives_are_shown(): void
    {
        $basics = $this->createCohort();
        $advanced = $this->createCohort();
        $learner = $this->learner();
        $this->enroll($learner, $basics);
        $enrollment = $this->enroll($learner, $advanced);

        $required = $basics->course->lessons()->first();
        $lesson = $advanced->course->lessons()->first();
        $lesson->update(['objectives_en' => ['Greet a colleague'], 'objectives_ar' => ['تحية زميل']]);
        $lesson->prerequisites()->attach($required->id);

        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.enrollments.show', $enrollment))
            ->assertJsonPath('data.modules.0.lessons.0.objectives.0', 'Greet a colleague')
            ->assertJsonPath('data.modules.0.lessons.0.prerequisite_lesson_ids', [$required->id]);

        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.lessons.complete', [$enrollment, $lesson]))
            ->assertUnprocessable()->assertJsonPath('code', 'prerequisites_required');
        $this->actingAs($learner)->post(route('learn.complete', [$enrollment, $lesson]))->assertSessionHas('error');
        $this->assertSame(0, $enrollment->completedLessons()->count());

        $this->actingAs($learner)->get(route('learn.lesson', [$enrollment, $lesson]))->assertOk()->assertSee('Greet a colleague');

        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.lessons.complete', [Enrollment::where('cohort_id', $basics->id)->first(), $required]))->assertOk();
        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.lessons.complete', [$enrollment, $lesson]))->assertOk();
    }

    public function test_a_course_prerequisite_blocks_ordering_until_the_required_course_is_completed(): void
    {
        $basics = $this->createCohort();
        $advanced = $this->createCohort();
        $advanced->course->prerequisites()->attach($basics->course_id);
        $learner = $this->learner();

        $this->get(route('courses.show', $advanced->course))->assertOk()->assertSee('data-testid="course-prerequisites"', false);
        $this->getJson(route('api.v1.courses.show', $advanced->course))->assertJsonPath('data.prerequisites.0.slug', $basics->course->slug);

        try {
            app(PaymentService::class)->createOrder($learner, $advanced);
            $this->fail('Ordering should be refused.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Complete these courses first', $e->errors()['cohort_id'][0]);
        }

        $this->enroll($learner, $basics, ['status' => EnrollmentStatus::Completed, 'progress_percent' => 100]);
        $this->assertNotNull(app(PaymentService::class)->createOrder($learner, $advanced)->id);
    }

    // ---- F-114 missions ----

    public function test_a_teacher_sets_a_team_mission_and_learners_see_only_totals(): void
    {
        $cohort = $this->createCohort();
        [$a, $b, $c] = [$this->learner('18+', 'Amal One'), $this->learner('18+', 'Bilal Two'), $this->learner('18+', 'Chadi Three')];
        $ea = $this->enroll($a, $cohort);
        $this->enroll($b, $cohort);
        $this->enroll($c, $cohort);

        $this->actingAs($cohort->tutor)->post(route('teach.missions.store', $cohort), [
            'title' => 'Ten lessons this week', 'metric' => 'lessons', 'goal' => 10, 'starts_on' => now()->subDay()->toDateString(),
            'ends_on' => now()->addDays(6)->toDateString(), 'season' => 'ramadan',
            'team_names' => ['Falcons', 'Palms', '', ''], 'team_of' => [$a->id => 0, $b->id => 1, $c->id => 1],
        ])->assertRedirect(route('teach.cohort', $cohort));

        $mission = Mission::firstOrFail();
        $this->assertSame(Mission::TEAMS, $mission->mode);
        $ea->completedLessons()->attach($cohort->course->lessons()->first()->id, ['completed_at' => now()]);

        $json = $this->actingAs($b, 'sanctum')->getJson(route('api.v1.missions.index'))->assertOk()
            ->assertJsonPath('data.0.progress.total', 1)
            ->assertJsonPath('data.0.my_team.name', 'Palms')
            ->assertJsonPath('data.0.my_contribution', 0);
        $this->assertStringNotContainsString('Amal', $json->getContent(), 'No member names are ever shown.');
        $this->actingAs($b)->get(route('missions'))->assertOk()->assertSee('Falcons: 1')->assertDontSee('Amal');

        $stranger = User::factory()->tutor()->create();
        $this->actingAs($stranger)->post(route('teach.missions.store', $cohort), ['title' => 'x', 'metric' => 'lessons', 'goal' => 1,
            'starts_on' => now()->toDateString(), 'ends_on' => now()->addDay()->toDateString()])->assertForbidden();
    }

    public function test_mission_rules_are_checked(): void
    {
        $cohort = $this->createCohort();
        $learner = $this->learner();
        $this->enroll($learner, $cohort);
        $outsider = $this->learner();
        $service = app(MissionService::class);
        $base = ['title' => 'Read', 'metric' => 'lessons', 'goal' => 5, 'starts_at' => now()->toDateTimeString(), 'ends_at' => now()->addDays(3)->toDateTimeString()];

        $this->expectException(ValidationException::class);
        $service->createForCohort($cohort->tutor, $cohort, $base, [['name' => 'A', 'user_ids' => [$learner->id]], ['name' => 'B', 'user_ids' => [$outsider->id]]]);
    }

    public function test_a_parent_sets_a_family_mission(): void
    {
        $parent = User::factory()->parent()->create();
        $this->actingAs($parent)->post(route('parent.missions.store'), ['title' => 'Family learning week', 'metric' => 'active_days', 'goal' => 5,
            'starts_on' => now()->toDateString(), 'ends_on' => now()->addDays(6)->toDateString()])->assertRedirect(route('missions'));

        $this->assertSame(Mission::COOPERATIVE, Mission::firstOrFail()->mode);
        $this->actingAs($parent)->get(route('missions'))->assertOk()->assertSee('Family learning week');
    }

    // ---- F-115 analytics and F-071 parent view ----

    public function test_learner_analytics_count_lessons_time_quizzes_and_exams(): void
    {
        $cohort = $this->createCohort();
        $learner = $this->learner();
        $enrollment = $this->enroll($learner, $cohort);
        $lesson = $cohort->course->lessons()->first();
        $enrollment->completedLessons()->attach($lesson->id, ['completed_at' => now()]);
        $practice = Quiz::create(['lesson_id' => $lesson->id, 'title_en' => 'Check', 'title_ar' => 'تحقق', 'pass_percent' => 50, 'is_published' => true]);
        QuizAttempt::create(['user_id' => $learner->id, 'quiz_id' => $practice->id, 'score_percent' => 90, 'passed' => true, 'answers' => []]);

        $a = app(LearningAnalytics::class)->forLearner($learner);
        $this->assertSame(1, $a['lessons_completed']);
        $this->assertSame($lesson->duration_minutes, $a['learning_minutes']);
        $this->assertSame(90, $a['quiz']['average_percent']);
        $this->assertSame(1, collect($a['weekly_lessons'])->sum('lessons'));

        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.analytics.me', ['days' => 7]))->assertOk()->assertJsonPath('data.period_days', 7);
        $this->actingAs($learner)->get(route('progress'))->assertOk()->assertSee('data-testid="learner-analytics"', false);
    }

    public function test_a_parent_sees_a_linked_childs_learning_only_with_consent(): void
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        $this->actingAs($parent, 'sanctum')->getJson(route('api.v1.analytics.child', $child))
            ->assertOk()->assertJsonPath('data.linked', false)->assertJsonPath('data.learning', null);

        $kid = $this->learner('9-12', 'Sara Kid');
        $this->artisan('lisan:link-child', ['child' => $child->id, 'learner' => $kid->email, '--reason' => 'Ticket 42, checked by phone'])->assertSuccessful();
        $this->assertSame($kid->id, $child->fresh()->learner_id);

        // Linked but no consent yet: nothing about the child's learning.
        $this->actingAs($parent, 'sanctum')->getJson(route('api.v1.analytics.child', $child))->assertJsonPath('data.learning', null);

        GuardianConsent::factory()->create(['child_profile_id' => $child->id]);
        $this->actingAs($parent, 'sanctum')->getJson(route('api.v1.analytics.child', $child))->assertJsonPath('data.linked', true)
            ->assertJsonStructure(['data' => ['learning' => ['learning_minutes', 'quiz', 'exams', 'attendance']]]);
        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk()->assertSee('data-testid="learner-analytics"', false);

        $otherParent = User::factory()->parent()->create();
        $this->actingAs($otherParent, 'sanctum')->getJson(route('api.v1.analytics.child', $child))->assertForbidden();

        // An adult account cannot be linked, and parents cannot set the link themselves.
        $adult = $this->learner();
        $this->artisan('lisan:link-child', ['child' => $child->id, 'learner' => $adult->email, '--reason' => 'Ticket 43, checked by phone'])->assertFailed();
        $this->actingAs($parent, 'sanctum')->patchJson(route('api.v1.children.update', $child), ['learner_id' => $adult->id]);
        $this->assertSame($kid->id, $child->fresh()->learner_id);
    }

    public function test_class_analytics_are_for_the_cohorts_own_tutor(): void
    {
        $cohort = $this->createCohort();
        $this->enroll($this->learner(), $cohort);

        $this->actingAs($cohort->tutor, 'sanctum')->getJson(route('api.v1.analytics.cohort', $cohort))->assertOk()->assertJsonPath('data.learners', 1);
        $this->actingAs(User::factory()->tutor()->create(), 'sanctum')->getJson(route('api.v1.analytics.cohort', $cohort))->assertForbidden();
        $this->actingAs($cohort->tutor)->get(route('teach.cohort', $cohort))->assertOk()
            ->assertSee('data-testid="class-analytics"', false)->assertSee('data-testid="mission-form"', false);
    }

    // ---- F-112 academic structure and progression ----

    public function test_institution_staff_see_years_and_classrooms_and_record_progression(): void
    {
        $institution = Institution::create(['name_en' => 'Riyadh School', 'name_ar' => 'مدرسة الرياض', 'country' => 'SA']);
        $staff = User::factory()->create();
        $institution->staff()->attach($staff->id, ['role' => 'admin']);
        $year = AcademicYear::create(['institution_id' => $institution->id, 'name' => '2026-2027', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30', 'is_current' => true]);
        $grade1 = GradeProgramme::create(['institution_id' => $institution->id, 'name_en' => 'Grade 1', 'name_ar' => 'الصف الأول', 'sort' => 1]);
        $grade2 = GradeProgramme::create(['institution_id' => $institution->id, 'name_en' => 'Grade 2', 'name_ar' => 'الصف الثاني', 'sort' => 2]);
        $room1 = $this->createCohort('pro', '1000.00', ['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'grade_programme_id' => $grade1->id]);
        $room2 = $this->createCohort('pro', '1000.00', ['institution_id' => $institution->id, 'academic_year_id' => $year->id, 'grade_programme_id' => $grade2->id]);
        $strong = $this->learner('13-15', 'Huda Strong');
        $this->enroll($strong, $room1, ['progress_percent' => 80]);
        $weak = $this->learner('13-15', 'Omar Slow');
        $this->enroll($weak, $room1, ['progress_percent' => 20]);
        $senior = $this->learner('13-15', 'Laila Senior');
        $this->enroll($senior, $room2, ['progress_percent' => 90]);

        $overview = app(AcademicStructureService::class)->overview($institution);
        $this->assertSame(['Grade 1', 'Grade 2'], array_column($overview['programmes'], 'name'));
        $this->assertCount(2, $overview['years'][0]['classrooms']);

        $this->actingAs($staff)->get(route('institution', $institution))->assertOk()
            ->assertSee('data-testid="academic-years"', false)->assertSee('data-testid="institution-analytics"', false);
        $this->actingAs($staff)->get(route('institution.year', [$institution, $year]))->assertOk()
            ->assertSee('Huda S.')->assertDontSee('Huda Strong');

        $this->actingAs($staff)->post(route('institution.year.decide', [$institution, $year]), ['decisions' => [
            $strong->id => 'promoted', $weak->id => 'retained', $senior->id => 'promoted',
        ]])->assertRedirect(route('institution.year', [$institution, $year]));

        $this->assertSame($grade2->id, LearnerProgression::where('user_id', $strong->id)->value('to_programme_id'));
        $this->assertSame($grade1->id, LearnerProgression::where('user_id', $weak->id)->value('to_programme_id'));
        $this->assertSame(LearnerProgression::GRADUATED, LearnerProgression::where('user_id', $senior->id)->value('decision'), 'Promotion from the last programme is graduation.');

        $outsider = $this->learner();
        $this->actingAs($staff)->post(route('institution.year.decide', [$institution, $year]), ['decisions' => [$outsider->id => 'promoted']])->assertSessionHasErrors('decisions');
        $this->actingAs(User::factory()->create())->get(route('institution.year', [$institution, $year]))->assertForbidden();
        $this->actingAs($staff, 'sanctum')->getJson(route('api.v1.analytics.institution', $institution))->assertOk()
            ->assertJsonPath('data.analytics.totals.learners', 3)->assertJsonPath('data.structure.years.0.name', '2026-2027');
    }
}
