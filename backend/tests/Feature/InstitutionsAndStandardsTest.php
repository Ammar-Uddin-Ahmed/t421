<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\LearnerType;
use App\Filament\Resources\Institutions\Pages\CreateInstitution;
use App\Filament\Resources\Institutions\Pages\ListInstitutions;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\Quiz;
use App\Models\User;
use App\Services\Standards\OneRosterExport;
use App\Services\Standards\QtiExport;
use DOMDocument;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;
use ZipArchive;

/** F-072 institution portal and F-075 standards export (OneRoster 1.1 CSV, QTI 2.1). */
class InstitutionsAndStandardsTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private function institution(User $staff, array $overrides = []): Institution
    {
        $institution = Institution::create(['name_en' => 'Riyadh Academy', 'name_ar' => 'أكاديمية الرياض', 'country' => 'SA', 'curriculum_board' => 'moe_sa', ...$overrides]);
        $institution->staff()->attach($staff, ['role' => 'admin']);

        return $institution;
    }

    private function enroll(User $user, Cohort $cohort, EnrollmentStatus $status = EnrollmentStatus::Active, int $progress = 0): Enrollment
    {
        return Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => $status, 'progress_percent' => $progress, 'enrolled_at' => now(),
        ]);
    }

    /** @return array{Institution, Cohort, User, User, User} institution, cohort, staff, adult learner, child learner */
    private function setUpInstitution(): array
    {
        $staff = User::factory()->create();
        $institution = $this->institution($staff);
        $cohort = $this->createCohort(cohortOverrides: ['institution_id' => $institution->id, 'name' => 'Grade 10 · Spring']);
        $cohort->course->update(['curriculum_codes' => [
            ['board' => 'moe_sa', 'code' => 'AR.10.2', 'label' => 'Workplace greetings'],
            ['board' => 'ib', 'code' => 'IB-B-1', 'label' => 'Language B'],
        ]]);
        $adult = User::factory()->student()->create(['name' => 'Sara Al Harbi', 'email' => 'sara@example.com']);
        $child = User::factory()->student()->create(['name' => 'Omar Khalid', 'email' => 'omar@example.com']);
        $child->studentProfile()->updateOrCreate([], ['learner_type' => LearnerType::Child]);
        $this->enroll($adult, $cohort, EnrollmentStatus::Completed, 100);
        $this->enroll($child, $cohort, EnrollmentStatus::Active, 40);
        $this->enroll(User::factory()->student()->create(), $cohort, EnrollmentStatus::Cancelled, 90);

        return [$institution, $cohort, $staff, $adult, $child];
    }

    public function test_institution_staff_see_their_cohorts_progress_and_curriculum_codes(): void
    {
        [$institution, $cohort, $staff] = $this->setUpInstitution();
        $this->createCohort(); // not linked

        $this->actingAs($staff)->get(route('institution'))->assertOk()
            ->assertSee('Riyadh Academy')->assertSee('Grade 10 · Spring')->assertSee('AR.10.2')->assertDontSee('IB-B-1')
            ->assertSee('1 of 2 completed')->assertSee('70%')->assertDontSee('sara@example.com');

        $this->actingAs($staff)->getJson(route('api.v1.institutions.index'))->assertOk()
            ->assertJsonPath('data.0.name', 'Riyadh Academy')
            ->assertJsonPath('data.0.totals', ['cohorts' => 1, 'learners' => 2, 'completed' => 1])
            ->assertJsonPath('data.0.cohorts.0.average_progress', 70)
            ->assertJsonPath('data.0.cohorts.0.codes', [['code' => 'AR.10.2', 'label' => 'Workplace greetings']]);

        $this->actingAs($staff)->get(route('dashboard'))->assertSee('data-testid="institution-link"', false);
    }

    public function test_only_active_institution_staff_can_open_the_portal_or_export(): void
    {
        [$institution, , $staff] = $this->setUpInstitution();
        $outsider = User::factory()->student()->create();
        $otherStaff = User::factory()->create();
        $other = $this->institution($otherStaff, ['name_en' => 'Jeddah College']);

        $this->actingAs($outsider)->get(route('institution'))->assertForbidden();
        $this->actingAs($outsider)->get(route('institution.oneroster', $institution))->assertForbidden();
        $this->actingAs($otherStaff)->get(route('institution', $institution))->assertForbidden();
        $this->actingAs($outsider)->getJson(route('api.v1.institutions.index'))->assertOk()->assertExactJson(['data' => []]);
        $this->actingAs($outsider)->get(route('dashboard'))->assertDontSee('data-testid="institution-link"', false);

        $institution->update(['is_active' => false]);
        $this->actingAs($staff)->get(route('institution'))->assertForbidden();
        $this->actingAs($otherStaff)->get(route('institution'))->assertOk()->assertSee('Jeddah College');
    }

    public function test_oneroster_export_follows_the_csv_layout_and_protects_minors(): void
    {
        [$institution, $cohort, $staff, $adult, $child] = $this->setUpInstitution();
        $tables = app(OneRosterExport::class)->tables($institution);

        $this->assertSame(['orgs', 'academicSessions', 'courses', 'classes', 'users', 'enrollments'], array_keys($tables));
        $this->assertSame([$institution->sourced_id, 'active'], array_slice($tables['orgs'][1], 0, 2));
        $this->assertSame('AR.10.2', $tables['courses'][1][9]);
        $this->assertSame('cohort-'.$cohort->id, $tables['classes'][1][0]);
        $this->assertCount(4, $tables['enrollments']);                     // header + tutor + 2 active/completed learners

        $users = collect(array_slice($tables['users'], 1))->keyBy(0);
        $this->assertSame(['teacher'], [$users['user-'.$cohort->tutor_id][5]]);
        $this->assertSame(['Sara', 'Al Harbi', 'sara@example.com'], [$users['user-'.$adult->id][8], $users['user-'.$adult->id][9], $users['user-'.$adult->id][12]]);
        $this->assertSame(['Omar', '', '', 'learner-'.$child->id], [$users['user-'.$child->id][8], $users['user-'.$child->id][9], $users['user-'.$child->id][12], $users['user-'.$child->id][6]]);

        $response = $this->actingAs($staff)->get(route('institution.oneroster', $institution))->assertOk()->assertDownload();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $manifest = $zip->getFromName('manifest.csv');
        $this->assertStringContainsString("oneroster.version,1.1\n", $manifest);
        $this->assertStringContainsString("file.users,bulk\n", $manifest);
        $this->assertStringContainsString("file.results,absent\n", $manifest);
        $this->assertStringStartsWith('sourcedId,status,dateLastModified,enabledUser', $zip->getFromName('users.csv'));
        $zip->close();
    }

    public function test_qti_export_has_one_choice_item_per_question_with_the_correct_answer(): void
    {
        $lesson = $this->createCohort()->course->lessons()->first();
        $quiz = Quiz::create(['lesson_id' => $lesson->id, 'title_en' => 'Greetings check', 'title_ar' => 'اختبار التحيات']);
        $question = $quiz->questions()->create([
            'prompt_en' => 'How do you greet a colleague in the morning?', 'prompt_ar' => 'كيف تحيي زميلاً في الصباح؟', 'correct_index' => 1, 'sort' => 1,
            'options' => [['en' => 'Good night', 'ar' => 'تصبح على خير'], ['en' => 'Good morning', 'ar' => 'صباح الخير']],
        ]);

        $files = app(QtiExport::class)->files($quiz, 'ar');
        $this->assertSame(["items/item-{$question->id}.xml", "test-{$quiz->id}.xml", 'imsmanifest.xml'], array_keys($files));

        $item = new DOMDocument;
        $item->loadXML($files["items/item-{$question->id}.xml"]);
        $xpath = new DOMXPath($item);
        $xpath->registerNamespace('q', QtiExport::NS);
        $this->assertSame('B', $xpath->evaluate('string(//q:correctResponse/q:value)'));
        $this->assertSame('كيف تحيي زميلاً في الصباح؟', $xpath->evaluate('string(//q:prompt)'));
        $this->assertSame(2.0, $xpath->evaluate('count(//q:simpleChoice)'));
        $this->assertSame('صباح الخير', $xpath->evaluate('string(//q:simpleChoice[@identifier="B"])'));
        $this->assertStringContainsString('match_correct', $files["items/item-{$question->id}.xml"]);

        $manifest = new DOMDocument;
        $manifest->loadXML($files['imsmanifest.xml']);
        $m = new DOMXPath($manifest);
        $m->registerNamespace('cp', 'http://www.imsglobal.org/xsd/imscp_v1p1');
        $this->assertSame(1.0, $m->evaluate('count(//cp:resource[@type="imsqti_item_xmlv2p1"])'));
        $this->assertSame(1.0, $m->evaluate('count(//cp:resource[@type="imsqti_test_xmlv2p1"])'));
    }

    public function test_admins_manage_institutions_and_staff(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());
        $staff = User::factory()->create();

        Livewire::test(CreateInstitution::class)
            ->fillForm(['name_en' => 'Dammam School', 'name_ar' => 'مدرسة الدمام', 'country' => 'sa', 'curriculum_board' => 'ib', 'staff' => [$staff->id], 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();

        $institution = Institution::sole();
        $this->assertSame('SA', $institution->country);
        $this->assertNotEmpty($institution->sourced_id);
        $this->assertTrue($institution->staff->contains($staff));
        Livewire::test(ListInstitutions::class)->assertCanSeeTableRecords([$institution]);

        Livewire::test(CreateInstitution::class)
            ->fillForm(['name_en' => 'X', 'name_ar' => 'س', 'country' => 'Saudi'])->call('create')->assertHasFormErrors(['country']);
    }
}
