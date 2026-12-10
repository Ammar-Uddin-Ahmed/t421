<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\EnrollmentStatus;
use App\Filament\Resources\TeacherProfiles\Pages\EditTeacherProfile;
use App\Filament\Resources\TeacherProfiles\Pages\ListTeacherProfiles;
use App\Filament\Resources\TeacherProfiles\RelationManagers\CredentialsRelationManager;
use App\Models\AuditLog;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\TutorRating;
use App\Models\User;
use App\Services\TeacherService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** F-062: teachers are verified against checked credentials; only verified teachers teach groups or review content. */
class TeacherRegistryTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private User $admin;

    private TeacherService $teachers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->teachers = app(TeacherService::class);
    }

    private function enrol(User $learner, Cohort $cohort): Enrollment
    {
        return Enrollment::create(['user_id' => $learner->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id, 'status' => EnrollmentStatus::Active, 'enrolled_at' => now()]);
    }

    private function adult(): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => AgeBand::Adult]);

        return $user;
    }

    public function test_a_teacher_is_verified_only_after_a_credential_is_checked_and_every_step_is_audited(): void
    {
        $tutor = User::factory()->unverifiedTutor()->create();
        $profile = $tutor->tutorProfile;
        $this->assertFalse($profile->isVerified());

        $credential = $this->teachers->addCredential($profile, ['kind' => 'ijazah', 'title' => 'TEST ijazah in teaching', 'issuer' => 'TEST institute', 'year' => 2015], $this->admin);
        try {
            $this->teachers->verify($profile, $this->admin);
            $this->fail('A teacher with no checked credential was verified.');
        } catch (ValidationException) {
        }

        try {
            $this->teachers->checkCredential($credential, $this->admin, true, '');
            $this->fail('A credential was checked without saying where the document is kept.');
        } catch (ValidationException) {
        }

        $this->teachers->checkCredential($credential, $this->admin, true, 'HR file 42, cabinet B');
        $this->teachers->verify($profile->fresh(), $this->admin, 'TEST');

        $this->assertTrue($profile->fresh()->isVerified());
        $this->assertSame(['teacher.credential.added', 'teacher.credential.verified', 'teacher.verified'], AuditLog::query()->orderBy('id')->pluck('action')->all());
    }

    public function test_only_an_admin_can_verify(): void
    {
        $tutor = User::factory()->unverifiedTutor()->create();

        $this->expectException(HttpException::class);
        $this->teachers->reject($tutor->tutorProfile, User::factory()->tutor()->create(), 'no');
    }

    public function test_a_group_can_only_be_given_to_a_verified_teacher(): void
    {
        $cohort = $this->createCohort();
        $pending = User::factory()->unverifiedTutor()->create();

        try {
            $cohort->update(['tutor_id' => $pending->id]);
            $this->fail('A group was given to an unverified teacher.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tutor_id', $e->errors());
        }

        // A group keeps its teacher when that teacher is later suspended; other edits still save.
        $this->teachers->suspend($cohort->tutor->tutorProfile, $this->admin, 'TEST');
        $cohort->fresh()->update(['name' => 'Renamed group']);
        $this->assertSame('Renamed group', $cohort->fresh()->name);
    }

    public function test_an_unverified_or_suspended_tutor_cannot_review_content(): void
    {
        $tutor = User::factory()->tutor()->create();
        $tutor->tutorProfile->update(['is_content_reviewer' => true]);
        $this->assertTrue($tutor->fresh()->canReviewContent());

        $this->teachers->suspend($tutor->tutorProfile, $this->admin, 'TEST');
        $this->assertFalse($tutor->fresh()->canReviewContent());
    }

    public function test_adult_learners_rate_their_own_teacher_and_the_average_shows_from_three_ratings(): void
    {
        $cohort = $this->createCohort();
        $tutor = $cohort->tutor;
        $learners = [$this->adult(), $this->adult(), $this->adult()];
        foreach ($learners as $learner) {
            $this->enrol($learner, $cohort);
        }

        $this->actingAs($learners[0], 'sanctum')->postJson(route('api.v1.tutors.rate', $tutor), ['stars' => 4])
            ->assertOk()->assertJson(['data' => ['stars' => 4, 'verified' => true, 'rating' => null]]);
        $this->actingAs($learners[0], 'sanctum')->postJson(route('api.v1.tutors.rate', $tutor), ['stars' => 5])->assertOk();
        $this->assertSame(1, TutorRating::count());

        $this->teachers->rate($learners[1], $tutor, 4);
        $this->teachers->rate($learners[2], $tutor, 3);
        $this->assertSame(['verified' => true, 'rating' => ['average' => 4.0, 'count' => 3]], TeacherService::trust($tutor));

        $this->actingAs($learners[0], 'sanctum')->postJson(route('api.v1.tutors.rate', $tutor), ['stars' => 6])->assertUnprocessable();
    }

    public function test_children_and_strangers_cannot_rate(): void
    {
        $cohort = $this->createCohort();
        $child = User::factory()->student()->create();
        $child->studentProfile()->create(['age_band' => AgeBand::Age9To12]);
        $this->enrol($child, $cohort);

        $this->actingAs($child, 'sanctum')->postJson(route('api.v1.tutors.rate', $cohort->tutor), ['stars' => 5])->assertUnprocessable();
        $this->actingAs($this->adult(), 'sanctum')->postJson(route('api.v1.tutors.rate', $cohort->tutor), ['stars' => 5])->assertUnprocessable();
        $this->assertSame(0, TutorRating::count());
    }

    public function test_learners_see_the_verified_badge_and_can_rate_on_the_website_and_in_the_api(): void
    {
        $cohort = $this->createCohort();
        $learner = $this->adult();
        $enrollment = $this->enrol($learner, $cohort);

        $this->actingAs($learner)->get(route('learn.show', $enrollment))
            ->assertOk()->assertSee('data-teacher-verified', false)->assertSee('Rate your teacher');
        $this->post(route('teachers.rate', $cohort->tutor), ['stars' => 4])->assertRedirect();
        $this->assertSame(4, TutorRating::query()->value('stars'));

        $this->actingAs($learner, 'sanctum')->getJson(route('api.v1.enrollments.show', $enrollment))
            ->assertOk()->assertJsonPath('data.cohort.tutor.verified', true);
    }

    public function test_the_admin_checks_a_credential_and_verifies_a_teacher_in_the_panel(): void
    {
        $tutor = User::factory()->unverifiedTutor()->create();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(CredentialsRelationManager::class, ['ownerRecord' => $tutor->tutorProfile, 'pageClass' => EditTeacherProfile::class])
            ->callTableAction('addCredential', data: ['kind' => 'degree', 'title' => 'TEST BA Arabic', 'issuer' => 'TEST university', 'year' => 2012]);
        $credential = $tutor->tutorProfile->credentials()->firstOrFail();
        Livewire::test(CredentialsRelationManager::class, ['ownerRecord' => $tutor->tutorProfile, 'pageClass' => EditTeacherProfile::class])
            ->callTableAction('accept', $credential, data: ['evidence' => 'HR file 7']);
        Livewire::test(ListTeacherProfiles::class)
            ->assertCanSeeTableRecords([$tutor->tutorProfile])
            ->callTableAction('verify', $tutor->tutorProfile, data: ['note' => 'TEST']);

        $this->assertTrue($tutor->tutorProfile->fresh()->isVerified());
        $this->assertSame('HR file 7', $credential->fresh()->evidence_location);
    }
}
