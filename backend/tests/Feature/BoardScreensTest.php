<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Enums\UserRole;
use App\Filament\Resources\ScholarProfiles\Pages\ListScholarProfiles;
use App\Filament\Resources\ScholarProfiles\ScholarProfileResource;
use App\Filament\Scholar\Resources\ReviewQueue\Pages\ListReviewQueue;
use App\Filament\Scholar\ScholarScope;
use App\Filament\Scholar\Widgets\BoardContentChart;
use App\Filament\Scholar\Widgets\LatestQuestions;
use App\Filament\Scholar\Widgets\ReviewActivityChart;
use App\Filament\Scholar\Widgets\ScholarStatsOverview;
use App\Filament\Scholar\Widgets\WaitingForReview;
use App\Models\AuditLog;
use App\Models\ContentItem;
use App\Models\User;
use App\Services\ContentReviewService;
use App\Services\ScholarService;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Board tooling screens: admin, scholar portal and the learner pages, all behind their switches. Test text only. */
class BoardScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function scholar(Madhhab $madhhab = Madhhab::Hanafi, bool $verify = true): User
    {
        $user = User::factory()->create(['app_authentication_secret' => UserFactory::TEST_MFA_SECRET]);
        $profile = app(ScholarService::class)->register($user, ['display_name' => 'Test Scholar '.$user->id, 'madhhab' => $madhhab, 'specialisations' => ['aqidah', 'fiqh'], 'qualifications' => 'TEST', 'board_role' => 'member'], $this->admin);
        if ($verify) {
            app(ScholarService::class)->verify($profile, $this->admin, 'TEST evidence');
        }

        return $user->fresh();
    }

    private function publishedItem(bool $demo = false): ContentItem
    {
        $reviews = app(ContentReviewService::class);
        $item = $reviews->create(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST PUBLISHED ITEM', 'body' => ['en' => 'TEST BODY, not religious text', 'ar' => 'نص تجريبي'], 'is_demo' => $demo], $this->admin);
        $reviews->submit($item, $this->admin);
        $reviews->review($item, $this->scholar(), 'approve');
        $reviews->review($item->fresh(), $this->scholar(), 'approve');

        return $reviews->publish($item->fresh(), $this->admin);
    }

    public function test_admin_board_pages_load_in_english_and_arabic(): void
    {
        $this->actingAs($this->admin);
        foreach (['scholar-profiles', 'board-resolutions', 'content-sources', 'content-items', 'audit-logs'] as $page) {
            $this->get("/admin/{$page}")->assertOk();
            $this->get("/admin/{$page}?lang=ar")->assertOk()->assertSee('dir="rtl"', false);
        }
    }

    public function test_an_admin_registers_an_appointed_scholar_from_an_existing_account(): void
    {
        $account = User::factory()->create(['email' => 'appointed@example.test', 'name' => 'Appointed Account', 'role' => UserRole::Scholar]);
        $student = User::factory()->student()->create(['name' => 'Some Student']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);

        $this->assertSame([$account->id => 'Appointed Account'], ScholarProfileResource::unregisteredScholarAccounts());
        Livewire::test(ListScholarProfiles::class)
            ->callAction('register', ['user_id' => $student->id, 'display_name' => 'X', 'specialisations' => ['fiqh'], 'qualifications' => 'TEST'])
            ->assertHasActionErrors(['user_id']);
        $this->assertFalse($student->fresh()->isScholar());

        Livewire::test(ListScholarProfiles::class)
            ->callAction('register', [
                'user_id' => $account->id, 'display_name' => 'Appointed Scholar', 'madhhab' => 'hanafi',
                'specialisations' => ['fiqh'], 'qualifications' => 'TEST qualifications', 'board_role' => 'member', 'publish_profile' => true,
            ])
            ->assertHasNoActionErrors();

        $this->assertTrue($account->fresh()->isScholar());
        $this->assertSame('pending', $account->fresh()->scholarProfile->verification_status);
    }

    public function test_an_admin_edits_a_registered_scholar_and_the_change_is_audited_with_its_reason(): void
    {
        $scholar = $this->scholar()->scholarProfile;
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);

        Livewire::test(ListScholarProfiles::class)
            ->assertSee(__('Beliefs and character'))
            ->mountTableAction('edit', $scholar)
            ->assertTableActionDataSet(['display_name' => $scholar->display_name, 'specialisations' => ['aqidah', 'fiqh']])
            ->setTableActionData(['specialisations' => ['aqidah', 'fiqh', 'seerah']])
            ->callMountedTableAction()
            ->assertHasTableActionErrors(['reason']);
        $this->assertSame(['aqidah', 'fiqh'], $scholar->fresh()->specialisations);

        Livewire::test(ListScholarProfiles::class)
            ->callTableAction('edit', $scholar, [
                'specialisations' => ['aqidah', 'fiqh', 'seerah'], 'madhhab' => 'shafii', 'reason' => 'TEST: seerah ijazah checked, file in HR drive',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified(__('Saved and recorded in the audit log.'));

        $scholar->refresh();
        $this->assertSame(['aqidah', 'fiqh', 'seerah'], $scholar->specialisations);
        $this->assertSame(Madhhab::Shafii, $scholar->madhhab);
        $this->assertSame('verified', $scholar->verification_status, 'Editing details does not undo the identity check.');
        $log = AuditLog::query()->where('action', 'scholar.updated')->sole();
        $this->assertSame($this->admin->id, $log->actor_id);
        $this->assertSame('TEST: seerah ijazah checked, file in HR drive', $log->details['reason']);
        $this->assertSame(['from' => ['aqidah', 'fiqh'], 'to' => ['aqidah', 'fiqh', 'seerah']], $log->details['changes']['specialisations']);
        $this->assertSame(['from' => 'hanafi', 'to' => 'shafii'], $log->details['changes']['madhhab']);
        $this->assertArrayNotHasKey('display_name', $log->details['changes']);
    }

    public function test_only_an_admin_can_change_a_scholars_details_and_a_scholar_keeps_at_least_one_specialisation(): void
    {
        $scholar = $this->scholar()->scholarProfile;

        try {
            app(ScholarService::class)->update($scholar, ['specialisations' => ['quran']], User::factory()->tutor()->create(), 'TEST reason');
            $this->fail('A tutor changed a scholar.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('admin', $e->errors());
        }
        try {
            app(ScholarService::class)->update($scholar, ['specialisations' => []], $this->admin, 'TEST reason');
            $this->fail('A scholar was left with no specialisation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('specialisations', $e->errors());
        }
        $this->assertSame(['aqidah', 'fiqh'], $scholar->fresh()->specialisations);
        $this->assertSame(0, AuditLog::query()->where('action', 'scholar.updated')->count());
    }

    public function test_the_scholar_portal_is_for_verified_scholars_only_and_a_scholar_can_approve_there(): void
    {
        $this->actingAs($this->scholar(verify: false))->get('/scholar')->assertForbidden();
        $this->actingAs(User::factory()->tutor()->create())->get('/scholar')->assertForbidden();

        $item = app(ContentReviewService::class)->create(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST QUEUED ITEM', 'body' => ['en' => 'TEST']], $this->admin);
        app(ContentReviewService::class)->submit($item, $this->admin);

        $scholar = $this->scholar();
        $this->actingAs($scholar)->get('/scholar/review-queue')->assertOk()->assertSee('TEST QUEUED ITEM');
        $this->get('/scholar/questions?lang=ar')->assertOk()->assertSee('dir="rtl"', false);
        $this->get('/scholar/content-reports')->assertOk();

        Filament::setCurrentPanel(Filament::getPanel('scholar'));
        Livewire::test(ListReviewQueue::class)
            ->assertSee('0 / 2')
            ->assertTableActionVisible('approve', $item)
            ->assertTableActionHidden('reviewed', $item)
            ->callTableAction('approve', $item);
        $this->assertSame(1, $item->fresh()->approvals()->count());
        $this->assertSame(ContentStatus::InReview, $item->fresh()->status);

        Livewire::test(ListReviewQueue::class)
            ->assertSee('1 / 2')
            ->assertSee(__('You approved'))
            ->assertTableActionHidden('approve', $item->fresh())
            ->assertTableActionHidden('changes', $item->fresh())
            ->assertTableActionHidden('reject', $item->fresh());

        $this->actingAs($this->scholar());
        Livewire::test(ListReviewQueue::class)
            ->assertTableActionVisible('approve', $item->fresh())
            ->callTableAction('approve', $item->fresh());
        $this->assertSame(ContentStatus::Approved, $item->fresh()->status);
    }

    public function test_learners_find_published_content_from_a_dashboard_button_and_each_site_lists_its_own_items(): void
    {
        config(['lisan.app_hosts' => ['pro' => ['pro.test'], 'quran' => ['quran.test']]]);
        $quranItem = $this->publishedItem();
        $quranItem->forceFill(['app' => 'quran'])->save();
        $bothItem = $this->publishedItem();
        $bothItem->forceFill(['title_en' => 'TEST ITEM FOR BOTH APPS'])->save();
        $draft = app(ContentReviewService::class)->create(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST DRAFT ITEM', 'body' => ['en' => 'TEST']], $this->admin);
        $learner = User::factory()->student()->create();
        $this->actingAs($learner);

        $this->get('http://quran.test/dashboard?lang=en')->assertOk()->assertDontSee('religious-content-link', false);
        $this->get('http://quran.test/content')->assertNotFound();

        config(['lisan.features.religious_content' => true]);
        $this->get('http://quran.test/dashboard?lang=en')->assertOk()->assertSee(route('content.index'), false);
        $this->get('http://quran.test/content?lang=en')->assertOk()
            ->assertSee('TEST PUBLISHED ITEM')->assertSee('TEST ITEM FOR BOTH APPS')->assertDontSee($draft->title_en)
            ->assertSee(route('content.show', $quranItem), false);
        $this->get('http://pro.test/content?lang=en')->assertOk()
            ->assertSee('TEST ITEM FOR BOTH APPS')->assertDontSee('TEST PUBLISHED ITEM');
    }

    public function test_published_content_is_hidden_until_its_switch_is_on_then_shows_reviewers_and_can_be_reported(): void
    {
        $item = $this->publishedItem();
        $learner = User::factory()->student()->create();

        $this->actingAs($learner)->get("/content/{$item->id}")->assertNotFound();
        $this->actingAs($learner, 'sanctum')->getJson("/api/v1/content/{$item->id}")->assertNotFound();

        config(['lisan.features.religious_content' => true]);
        // Scholars are named only when their "publish name and qualifications" switch is on.
        $this->actingAs($learner)->get("/content/{$item->id}?lang=en")->assertOk()->assertSee('TEST PUBLISHED ITEM')->assertSee('Reviewed by')
            ->assertSee('A verified scholar')->assertDontSee('Test Scholar');
        $this->actingAs($learner, 'sanctum')->getJson("/api/v1/content/{$item->id}")
            ->assertOk()->assertJsonCount(2, 'data.reviewed_by')->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.reviewed_by.0.name', null)->assertJsonPath('data.reviewed_by.0.qualifications', null);

        $named = $item->approvals()->with('scholar')->first()->scholar;
        $named->update(['publish_profile' => true, 'qualifications' => 'TEST Ijazah in fiqh']);
        $this->actingAs($learner)->get("/content/{$item->id}?lang=en")->assertSee($named->display_name)->assertSee('TEST Ijazah in fiqh')->assertSee('A verified scholar');
        $this->actingAs($learner, 'sanctum')->getJson("/api/v1/content/{$item->id}")
            ->assertJsonFragment(['name' => $named->display_name, 'qualifications' => 'TEST Ijazah in fiqh']);

        $this->actingAs($learner)->post("/content/{$item->id}/report", ['category' => 'wording', 'note' => 'TEST: this looks wrong'])->assertRedirect();
        $this->actingAs($learner, 'sanctum')->postJson("/api/v1/content/{$item->id}/report", ['category' => 'source', 'note' => 'TEST: the reference looks wrong'])->assertCreated();
        $this->assertSame(2, $item->reports()->count());
    }

    public function test_unpublished_and_demo_content_never_reaches_learners_in_production(): void
    {
        config(['lisan.features.religious_content' => true]);
        $draft = app(ContentReviewService::class)->create(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST DRAFT', 'body' => ['en' => 'TEST']], $this->admin);
        $learner = User::factory()->student()->create();
        $this->actingAs($learner)->get("/content/{$draft->id}")->assertNotFound();

        $demo = $this->publishedItem(demo: true);
        $this->actingAs($learner)->get("/content/{$demo->id}?lang=en")->assertOk()->assertSee('DEMO content');
        $this->app['env'] = 'production';
        $this->actingAs($learner)->get("/content/{$demo->id}")->assertNotFound();
    }

    public function test_a_content_address_without_a_number_is_not_found_rather_than_a_database_error(): void
    {
        config(['lisan.features.religious_content' => true]);
        $learner = User::factory()->student()->create();

        $this->actingAs($learner)->get('/content/ID')->assertNotFound();
        $this->actingAs($learner)->post('/content/ID/report', ['category' => 'wording', 'note' => 'TEST: not a real item'])->assertNotFound();
        $this->actingAs($learner, 'sanctum')->getJson('/api/v1/content/ID')->assertNotFound();
        $this->actingAs($learner, 'sanctum')->postJson('/api/v1/content/ID/report', ['category' => 'source', 'note' => 'TEST: not a real item'])->assertNotFound();
    }

    public function test_ask_a_scholar_is_off_by_default_and_closed_to_children(): void
    {
        $adult = User::factory()->student()->create();
        $this->actingAs($adult)->get('/ask-a-scholar')->assertNotFound();

        config(['lisan.features.scholar_questions' => true]);
        $this->actingAs($adult)->get('/ask-a-scholar?lang=ar')->assertOk()->assertSee('dir="rtl"', false);
        $this->actingAs($adult)->post('/ask-a-scholar', ['question' => 'TEST question for a scholar'])->assertRedirect();
        $this->actingAs($adult, 'sanctum')->postJson('/api/v1/scholar-questions', ['question' => 'TEST second question'])->assertCreated();
        $this->actingAs($adult, 'sanctum')->getJson('/api/v1/scholar-questions')->assertJsonCount(2, 'data');

        $child = User::factory()->student()->create();
        $child->studentProfile()->create(['age_band' => '9-12']);
        $this->actingAs($child)->get('/ask-a-scholar')->assertForbidden();
        $this->actingAs($child, 'sanctum')->postJson('/api/v1/scholar-questions', ['question' => 'TEST child question'])->assertForbidden();
    }

    public function test_edited_content_leaves_publication_until_approved_again(): void
    {
        config(['lisan.features.religious_content' => true]);
        $item = $this->publishedItem();
        app(ContentReviewService::class)->update($item->fresh(), ['body' => ['en' => 'TEST v2']], $this->admin, 'TEST change');

        $this->assertSame(ContentStatus::Draft, $item->fresh()->status);
        $this->actingAs(User::factory()->student()->create())->get("/content/{$item->id}")->assertNotFound();
    }

    public function test_a_scholar_signs_up_as_a_scholar_and_lands_on_the_scholar_side_not_on_courses(): void
    {
        $this->get(route('register'))->assertSee(route('register.scholar'), false);
        $this->post(route('register.scholar'), ['name' => 'Sheikh Test', 'email' => 'appointed@lisan.test', 'password' => 'Scholar-Test-2026!', 'password_confirmation' => 'Scholar-Test-2026!'])
            ->assertSessionHasErrors('adult');
        $this->post(route('register.scholar'), ['name' => 'Sheikh Test', 'email' => 'appointed@lisan.test', 'password' => 'Scholar-Test-2026!', 'password_confirmation' => 'Scholar-Test-2026!', 'adult' => '1'])
            ->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'appointed@lisan.test')->sole();
        $this->assertSame(UserRole::Scholar, $user->role);
        $this->assertNull($user->studentProfile);
        $this->assertSame([$user->id => 'Sheikh Test'], ScholarProfileResource::unregisteredScholarAccounts());
        $this->get(route('dashboard'))->assertOk()->assertSee('data-status="unregistered"', false)->assertDontSee('My learning');

        $profile = app(ScholarService::class)->register($user, ['display_name' => 'Sheikh Test', 'specialisations' => ['fiqh'], 'qualifications' => 'TEST'], $this->admin);
        $this->assertSame([], ScholarProfileResource::unregisteredScholarAccounts());
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk()->assertSee('data-status="pending"', false)->assertSee('Your scholar account is being checked');

        app(ScholarService::class)->verify($profile, $this->admin, 'TEST evidence');
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect('/scholar');

        app(ScholarService::class)->suspend($profile->fresh(), $this->admin, 'TEST');
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk()->assertSee('data-status="suspended"', false);

        auth()->logout();
        $this->post(route('login'), ['email' => 'appointed@lisan.test', 'password' => 'Scholar-Test-2026!'])->assertRedirect(route('dashboard'));
    }

    public function test_the_scholar_dashboard_shows_figures_charts_and_what_is_waiting(): void
    {
        $reviews = app(ContentReviewService::class);
        $waiting = $reviews->create(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST WAITING ITEM', 'body' => ['en' => 'TEST']], $this->admin);
        $reviews->submit($waiting, $this->admin);
        $done = $reviews->create(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST ALREADY REVIEWED', 'body' => ['en' => 'TEST']], $this->admin);
        $reviews->submit($done, $this->admin);
        $outside = $reviews->create(['area' => ContentArea::Seerah, 'title_en' => 'TEST OTHER AREA', 'body' => ['en' => 'TEST']], $this->admin);
        $reviews->submit($outside, $this->admin);

        $scholar = $this->scholar();   // covers aqidah (akhlaq) and fiqh, not seerah
        $reviews->review($done->fresh(), $scholar, 'approve');
        app(ScholarService::class)->ask(User::factory()->student()->create(), 'TEST: is this a question for a scholar?');

        Filament::setCurrentPanel(Filament::getPanel('scholar'));
        $this->actingAs($scholar);
        $this->get('/scholar')->assertOk()->assertSee('As-salamu alaykum');

        Livewire::test(ScholarStatsOverview::class)->assertSee('Waiting for your review')->assertSee('Your reviews this month');
        Livewire::test(ReviewActivityChart::class)->assertOk();
        Livewire::test(BoardContentChart::class)->assertOk();
        Livewire::test(WaitingForReview::class)
            ->assertCanSeeTableRecords([$waiting])->assertCanNotSeeTableRecords([$done, $outside]);
        Livewire::test(LatestQuestions::class)->assertSee('TEST: is this a question for a scholar?');
        $this->assertSame(1, ScholarScope::waitingForMe()->count());

        $this->get('/scholar?lang=ar')->assertOk()->assertSee('dir="rtl"', false);
    }
}
