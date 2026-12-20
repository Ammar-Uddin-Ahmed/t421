<?php

namespace Tests\Feature;

use App\Enums\CohortAudience;
use App\Enums\EnrollmentStatus;
use App\Enums\Gender;
use App\Enums\QuizKind;
use App\Filament\Tutor\Resources\Assignments\Pages\CreateAssignment;
use App\Filament\Tutor\Resources\Assignments\Pages\EditAssignment;
use App\Filament\Tutor\Resources\Assignments\Pages\ListAssignments;
use App\Filament\Tutor\Resources\Assignments\RelationManagers\SubmissionsRelationManager;
use App\Models\Assignment;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\User;
use App\Services\AssignmentService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** LMS basics: assignments and grading (F-070), exams and transcript (F-073), certificates (F-074), groups (F-076). */
class LmsTest extends TestCase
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

    private function assignment(Cohort $cohort, array $overrides = []): Assignment
    {
        return $cohort->assignments()->create([
            'title' => 'Write a short email', 'instructions' => 'Greet your manager in Arabic.',
            'due_at' => now()->addDays(3), 'max_score' => 20, 'created_by' => $cohort->tutor_id, ...$overrides,
        ]);
    }

    /** A two-question exam on the course's first lesson; option 1 is correct for both. */
    private function exam(Cohort $cohort, array $overrides = []): Quiz
    {
        $lesson = $cohort->course->lessons()->orderBy('sort')->first();
        $quiz = Quiz::create([
            'lesson_id' => $lesson->id, 'title_en' => 'Final exam', 'title_ar' => 'الاختبار النهائي', 'pass_percent' => 50,
            'kind' => QuizKind::Exam, 'time_limit_minutes' => 10, 'max_attempts' => 2, ...$overrides,
        ]);
        foreach ([1, 2] as $n) {
            $quiz->questions()->create([
                'prompt_en' => "Question $n", 'prompt_ar' => "سؤال $n", 'sort' => $n, 'correct_index' => 1,
                'options' => [['en' => 'A', 'ar' => 'أ'], ['en' => 'B', 'ar' => 'ب'], ['en' => 'C', 'ar' => 'ج']],
            ]);
        }

        return $quiz;
    }

    private function completeAllLessons(User $user, Enrollment $enrollment): void
    {
        foreach ($enrollment->course->lessons as $lesson) {
            $this->actingAs($user)->post(route('learn.complete', [$enrollment, $lesson]));
        }
    }

    // ---- F-070 assignments ----

    public function test_a_learner_hands_in_an_assignment_and_can_change_it_until_it_is_graded(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $assignment = $this->assignment($cohort);

        $this->actingAs($learner)->get(route('learn.show', $enrollment))->assertOk()->assertSee('Write a short email');
        $this->get(route('learn.assignment', [$enrollment, $assignment]))->assertOk()->assertSee('Greet your manager in Arabic.');
        $this->post(route('learn.assignment.submit', [$enrollment, $assignment]), ['body' => 'first draft'])->assertRedirect();
        $this->post(route('learn.assignment.submit', [$enrollment, $assignment]), ['body' => 'final answer'])->assertRedirect();

        $this->assertSame(1, $assignment->submissions()->count());
        $submission = $assignment->submissions()->first();
        $this->assertSame('final answer', $submission->body);

        app(AssignmentService::class)->grade($cohort->tutor, $submission, 18, 'Very good');

        $this->post(route('learn.assignment.submit', [$enrollment, $assignment]), ['body' => 'sneaky change'])->assertSessionHasErrors('body');
        $this->assertSame('final answer', $submission->fresh()->body);
        $this->get(route('learn.assignment', [$enrollment, $assignment]))->assertSee('18 / 20')->assertSee('Very good');
    }

    public function test_assignments_stay_inside_their_cohort(): void
    {
        $cohort = $this->createCohort();
        $other = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $foreign = $this->assignment($other);
        $hidden = $this->assignment($cohort, ['is_published' => false]);

        $this->actingAs($learner)->get(route('learn.assignment', [$enrollment, $foreign]))->assertNotFound();
        $this->actingAs($learner)->get(route('learn.assignment', [$enrollment, $hidden]))->assertNotFound();
        $this->actingAs($learner)->postJson(route('api.v1.assignments.submit', $foreign), ['body' => 'x'])->assertNotFound();

        $stranger = User::factory()->student()->create();
        $this->actingAs($stranger)->get(route('learn.assignment', [$enrollment, $this->assignment($cohort)]))->assertNotFound();
    }

    public function test_only_the_cohorts_tutor_or_an_admin_can_grade(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $this->enroll($learner, $cohort);
        $assignment = $this->assignment($cohort);
        $submission = app(AssignmentService::class)->submit($learner, $assignment, 'answer');

        $this->expectException(HttpException::class);
        app(AssignmentService::class)->grade(User::factory()->tutor()->create(), $submission, 10, null);
    }

    public function test_a_score_above_the_maximum_is_refused(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $this->enroll($learner, $cohort);
        $submission = app(AssignmentService::class)->submit($learner, $this->assignment($cohort), 'answer');

        $this->expectException(ValidationException::class);
        app(AssignmentService::class)->grade($cohort->tutor, $submission, 21, null);
    }

    public function test_the_mobile_api_lists_and_hands_in_assignments(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $assignment = $this->assignment($cohort);

        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.assignments.index', $enrollment))
            ->assertOk()->assertJsonPath('data.0.title', 'Write a short email')->assertJsonPath('data.0.submission', null);
        $this->postJson(route('api.v1.assignments.submit', $assignment), ['body' => 'my answer'])
            ->assertOk()->assertJsonPath('data.submission.body', 'my answer');
    }

    public function test_a_tutor_sets_and_grades_assignments_only_for_their_own_cohorts_in_the_panel(): void
    {
        Filament::setCurrentPanel('tutor');
        $cohort = $this->createCohort();
        $otherCohort = $this->createCohort();
        $tutor = $cohort->tutor;
        $mine = $this->assignment($cohort);
        $theirs = $this->assignment($otherCohort, ['title' => 'Not my class']);
        $learner = User::factory()->student()->create(['name' => 'Sara Learner']);
        $this->enroll($learner, $cohort);
        $submission = app(AssignmentService::class)->submit($learner, $mine, 'my essay');

        $this->actingAs($tutor);
        $this->get('/tutor/assignments')->assertOk();
        Livewire::test(ListAssignments::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
        $this->get("/tutor/assignments/{$theirs->id}/edit")->assertNotFound();

        Livewire::test(CreateAssignment::class)
            ->fillForm(['cohort_id' => $otherCohort->id, 'title' => 'Sneaky', 'instructions' => 'x', 'max_score' => 10])
            ->call('create')->assertHasFormErrors(['cohort_id']);
        Livewire::test(CreateAssignment::class)
            ->fillForm(['cohort_id' => $cohort->id, 'title' => 'Homework 2', 'instructions' => 'Read lesson 2.', 'max_score' => 10])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('assignments', ['title' => 'Homework 2', 'cohort_id' => $cohort->id, 'created_by' => $tutor->id]);

        Livewire::test(SubmissionsRelationManager::class, ['ownerRecord' => $mine, 'pageClass' => EditAssignment::class])
            ->assertCanSeeTableRecords([$submission])
            ->callAction(TestAction::make('grade')->table($submission), ['score' => 15, 'feedback' => 'Good work'])
            ->assertHasNoFormErrors();

        $this->assertSame(15, $submission->fresh()->score);
        $this->assertSame($tutor->id, $submission->fresh()->graded_by);
    }

    // ---- F-073 exams and transcript ----

    public function test_an_exam_is_timed_by_the_server_and_never_reveals_the_answers(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $this->enroll($learner, $cohort);
        $quiz = $this->exam($cohort);
        $lesson = $quiz->lesson;
        $answers = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => 1])->all();

        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.quizzes.attempt', $lesson), ['answers' => $answers])
            ->assertUnprocessable()->assertJsonValidationErrors('exam');

        $this->postJson(route('api.v1.quizzes.start', $lesson))->assertCreated()->assertJsonPath('data.attempts_left', 2);
        $this->getJson(route('api.v1.quizzes.show', $lesson))->assertOk()->assertJsonPath('data.kind', 'exam')
            ->assertJsonMissingPath('data.questions.0.correct_index');

        $this->postJson(route('api.v1.quizzes.attempt', $lesson), ['answers' => $answers])
            ->assertOk()->assertJsonPath('passed', true)->assertJsonPath('score_percent', 100)
            ->assertJsonPath('attempts_left', 1)->assertJsonMissingPath('results');
    }

    public function test_answers_sent_after_the_time_limit_are_not_counted(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $this->enroll($learner, $cohort);
        $quiz = $this->exam($cohort);
        $answers = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => 1])->all();

        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.quizzes.start', $quiz->lesson))->assertCreated();
        $this->travel(12)->minutes();

        $this->postJson(route('api.v1.quizzes.attempt', $quiz->lesson), ['answers' => $answers])
            ->assertOk()->assertJsonPath('late', true)->assertJsonPath('score_percent', 0)->assertJsonPath('passed', false);
    }

    public function test_the_attempt_limit_is_enforced_and_a_reload_does_not_reset_the_clock(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $quiz = $this->exam($cohort, ['max_attempts' => 1]);
        $lesson = $quiz->lesson;

        $this->actingAs($learner)->post(route('learn.exam.start', [$enrollment, $lesson]))->assertRedirect();
        $this->post(route('learn.exam.start', [$enrollment, $lesson]))->assertRedirect();
        $this->assertSame(1, $quiz->examSessions()->count());

        $this->get(route('learn.quiz', [$enrollment, $lesson]))->assertOk()->assertSee('Time left');
        $this->post(route('learn.quiz.attempt', [$enrollment, $lesson]), ['answers' => []])->assertRedirect();
        $this->post(route('learn.exam.start', [$enrollment, $lesson]))->assertSessionHasErrors('exam');
        $this->get(route('learn.quiz', [$enrollment, $lesson]))->assertSee('You have used all your attempts for this exam.');
    }

    public function test_practice_quizzes_still_show_the_review(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $this->enroll($learner, $cohort);
        $quiz = $this->exam($cohort, ['kind' => QuizKind::Practice]);
        $answers = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => 0])->all();

        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.quizzes.attempt', $quiz->lesson), ['answers' => $answers])
            ->assertOk()->assertJsonPath('results.0.correct_index', 1);
    }

    public function test_the_transcript_shows_results_on_web_and_api_even_after_a_refund(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $assignment = $this->assignment($cohort);
        $submission = app(AssignmentService::class)->submit($learner, $assignment, 'answer');
        app(AssignmentService::class)->grade($cohort->tutor, $submission, 17, null);
        $this->exam($cohort);
        $enrollment->update(['status' => EnrollmentStatus::Refunded]);

        $this->actingAs($learner)->get(route('transcript'))->assertOk()
            ->assertSee('Business Arabic Foundations')->assertSee('17 / 20')->assertSee('Final exam')->assertSee('Not taken');
        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.transcript'))->assertOk()
            ->assertJsonPath('data.0.assignments.0.score', 17)->assertJsonPath('data.0.status', 'refunded');
    }

    // ---- F-074 certificates ----

    public function test_a_certificate_is_issued_only_when_every_lesson_is_done_and_every_exam_is_passed(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create(['name' => 'Huda Example']);
        $enrollment = $this->enroll($learner, $cohort);
        $quiz = $this->exam($cohort);

        $this->completeAllLessons($learner, $enrollment);
        $this->assertNull($enrollment->fresh()->certificate);

        $answers = $quiz->questions->mapWithKeys(fn ($q) => [$q->id => 1])->all();
        $this->actingAs($learner, 'sanctum')->postJson(route('api.v1.quizzes.start', $quiz->lesson));
        $this->postJson(route('api.v1.quizzes.attempt', $quiz->lesson), ['answers' => $answers])->assertJsonPath('passed', true);

        $certificate = $enrollment->fresh()->certificate;
        $this->assertNotNull($certificate);
        $this->assertSame(EnrollmentStatus::Completed, $enrollment->fresh()->status);
        $this->assertMatchesRegularExpression('/^LSN-\d{4}-[A-Z0-9]{8}$/', $certificate->number);

        $this->actingAs($learner)->get(route('learn.show', $enrollment))->assertOk()->assertSee($certificate->number);
        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.enrollments.show', $enrollment))->assertOk()
            ->assertJsonPath('data.certificate.number', $certificate->number)->assertJsonPath('data.modules.0.lessons.0.has_exam', true);
    }

    public function test_without_exams_finishing_the_lessons_is_enough(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);

        $this->completeAllLessons($learner, $enrollment);

        $this->assertNotNull($enrollment->fresh()->certificate);
    }

    public function test_the_public_certificate_page_shows_initials_to_strangers_and_the_full_name_to_the_owner(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create(['name' => 'Huda Example']);
        $enrollment = $this->enroll($learner, $cohort);
        $this->completeAllLessons($learner, $enrollment);
        $number = $enrollment->fresh()->certificate->number;

        auth()->logout();
        $this->get(route('certificates.show', $number))->assertOk()
            ->assertSee('Business Arabic Foundations')->assertSee('HE')->assertDontSee('Huda Example');
        $this->actingAs($learner)->get(route('certificates.show', $number))->assertOk()->assertSee('Huda Example');
        $this->get(route('certificates.show', 'LSN-2026-NOTREAL1'))->assertNotFound();
    }

    public function test_the_new_learner_pages_render_in_arabic_right_to_left(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $assignment = $this->assignment($cohort);
        $quiz = $this->exam($cohort);
        $this->completeAllLessons($learner, $enrollment);
        $this->actingAs($learner)->post(route('learn.exam.start', [$enrollment, $quiz->lesson]));
        $this->post(route('learn.quiz.attempt', [$enrollment, $quiz->lesson]), ['answers' => $quiz->questions->mapWithKeys(fn ($q) => [$q->id => 1])->all()]);
        $number = $enrollment->fresh()->certificate->number;

        $this->get(route('transcript').'?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('سجلي الدراسي');
        $this->get(route('learn.assignment', [$enrollment, $assignment]).'?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('إجابتك');
        $this->get(route('learn.quiz', [$enrollment, $quiz->lesson]).'?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('ابدأ الاختبار');
        $this->get(route('certificates.show', $number).'?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('شهادة إتمام');
        $this->get(route('learn.show', $enrollment).'?lang=ar')->assertOk()->assertSee('الواجبات')->assertSee('عرض الشهادة');
    }

    // ---- F-076 gender-specific groups ----

    public function test_a_women_only_group_admits_only_learners_who_said_they_are_women(): void
    {
        $cohort = $this->createCohort(cohortOverrides: ['audience' => CohortAudience::Women]);
        $unknown = User::factory()->student()->create();
        $man = User::factory()->student()->create();
        $man->studentProfile()->updateOrCreate(['user_id' => $man->id], ['gender' => Gender::Male]);
        $woman = User::factory()->student()->create();

        $this->actingAs($unknown)->post(route('checkout.start', $cohort))->assertSessionHasErrors('cohort_id');
        $this->actingAs($man)->post(route('checkout.start', $cohort))->assertSessionHasErrors('cohort_id');
        $this->actingAs($man, 'sanctum')->postJson(route('api.v1.orders.store'), ['cohort_id' => $cohort->id])->assertUnprocessable();

        $this->actingAs($woman, 'sanctum')->patchJson(route('api.v1.me.update'), ['gender' => 'female'])->assertOk()
            ->assertJsonPath('data.profile.gender', 'female');
        $this->actingAs($woman)->post(route('checkout.start', $cohort))->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_mixed_groups_never_ask_for_gender(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();

        $this->actingAs($learner)->post(route('checkout.start', $cohort))->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.courses.show', $cohort->course->slug))->assertOk();
    }
}
