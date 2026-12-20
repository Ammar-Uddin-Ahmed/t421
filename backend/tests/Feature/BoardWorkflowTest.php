<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Models\AuditLog;
use App\Models\BoardResolution;
use App\Models\ContentItem;
use App\Models\ContentSource;
use App\Models\ScholarProfile;
use App\Models\User;
use App\Services\ContentReviewService;
use App\Services\ScholarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

/**
 * Board tooling (F-094, F-063, F-039, F-058A, F-099, F-066, F-061). Every fixture is clearly fake test text: no Quran,
 * hadith or other religious wording is written by the software or its tests (ground rule 3).
 */
class BoardWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function reviews(): ContentReviewService
    {
        return app(ContentReviewService::class);
    }

    private function scholar(Madhhab $madhhab = Madhhab::Hanafi, array $specialisations = ['fiqh', 'hadith', 'quran', 'aqidah'], bool $verify = true, ?string $boardRole = 'member'): User
    {
        $user = User::factory()->create();
        $profile = app(ScholarService::class)->register($user, [
            'display_name' => 'Test Scholar '.$user->id, 'madhhab' => $madhhab, 'specialisations' => $specialisations,
            'qualifications' => 'TEST qualification record', 'board_role' => $boardRole,
        ], $this->admin);
        if ($verify) {
            app(ScholarService::class)->verify($profile, $this->admin, 'TEST evidence location');
        }

        return $user->fresh();
    }

    private function item(ContentArea $area = ContentArea::Akhlaq, array $extra = []): ContentItem
    {
        return $this->reviews()->create([
            'area' => $area, 'title_en' => 'TEST ITEM', 'body' => ['en' => 'TEST BODY, not religious text'], ...$extra,
        ], $this->admin);
    }

    private function approvedSource(): ContentSource
    {
        $resolution = BoardResolution::query()->create([
            'reference' => 'BR-TEST-1', 'kind' => 'sources', 'title' => 'TEST resolution', 'summary' => 'TEST',
            'decided_on' => now()->toDateString(), 'votes' => ['for' => [1, 2], 'against' => [], 'abstain' => []], 'minutes_reference' => 'TEST minutes',
        ]);
        $source = ContentSource::query()->create(['kind' => 'hadith_collection', 'name' => 'TEST SOURCE', 'attribution' => 'TEST attribution', 'licence_reference' => 'TEST licence letter']);
        $source->forceFill(['status' => 'approved', 'board_resolution_id' => $resolution->id, 'licence_confirmed_at' => now()])->save();

        return $source;
    }

    public function test_a_scholar_can_use_the_portal_only_after_an_admin_verifies_them_with_evidence(): void
    {
        $scholar = $this->scholar(verify: false);
        $this->actingAs($scholar)->get('/scholar')->assertForbidden();

        try {
            app(ScholarService::class)->verify($scholar->scholarProfile, $this->admin, '');
            $this->fail('Verification without evidence was accepted.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        app(ScholarService::class)->verify($scholar->scholarProfile, $this->admin, 'Identity and ijazah checked, file in HR drive');
        $this->assertTrue($scholar->fresh()->scholarProfile->isVerified());
        $this->assertDatabaseHas('audit_logs', ['action' => 'scholar.verified', 'actor_id' => $this->admin->id]);

        app(ScholarService::class)->suspend($scholar->scholarProfile, $this->admin, 'TEST suspension');
        $this->assertFalse($scholar->fresh()->scholarProfile->isVerified());
    }

    public function test_content_needs_two_verified_scholars_on_the_current_version_before_it_can_be_published(): void
    {
        $item = $this->item();
        $this->reviews()->submit($item, $this->admin);

        $first = $this->scholar();
        $this->reviews()->review($item, $first, 'approve');
        $this->assertSame(ContentStatus::InReview, $item->fresh()->status);

        try {
            $this->reviews()->publish($item->fresh(), $this->admin);
            $this->fail('Published with one approval.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->reviews()->review($item->fresh(), $this->scholar(), 'approve');
        $this->assertSame(ContentStatus::Approved, $item->fresh()->status);
        $this->reviews()->publish($item->fresh(), $this->admin);
        $this->assertSame(ContentStatus::Published, $item->fresh()->status);
    }

    public function test_editing_makes_a_new_version_that_needs_fresh_approval(): void
    {
        $item = $this->item();
        $this->reviews()->submit($item, $this->admin);
        $this->reviews()->review($item, $this->scholar(), 'approve');
        $this->reviews()->review($item->fresh(), $this->scholar(), 'approve');
        $this->reviews()->publish($item->fresh(), $this->admin);

        $edited = $this->reviews()->update($item->fresh(), ['body' => ['en' => 'TEST BODY v2']], $this->admin, 'TEST wording change');

        $this->assertSame(2, $edited->version);
        $this->assertSame(ContentStatus::Draft, $edited->status);
        $this->assertNull($edited->published_at);
        $this->assertSame(0, $edited->currentApprovals()->count());
        $this->assertCount(2, $edited->versions);
    }

    public function test_unverified_scholars_authors_and_scholars_outside_the_area_cannot_approve(): void
    {
        $item = $this->item(ContentArea::Hadith, ['content_source_id' => $this->approvedSource()->id, 'source_locator' => 'TEST 1', 'hadith_grade' => 'TEST grade', 'grading_authority' => 'TEST authority']);
        $this->reviews()->submit($item, $this->admin);

        foreach ([$this->scholar(verify: false), $this->scholar(specialisations: ['seerah'])] as $who) {
            try {
                $this->reviews()->review($item->fresh(), $who, 'approve');
                $this->fail('Review accepted from an ineligible scholar.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $author = $this->scholar();
        $own = $this->reviews()->create(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST', 'body' => ['en' => 'TEST']], $author);
        $this->reviews()->submit($own, $author);
        $this->expectException(ValidationException::class);
        $this->reviews()->review($own, $author, 'approve');
    }

    public function test_a_scholar_reviews_each_version_only_once(): void
    {
        $item = $this->item();
        $this->reviews()->submit($item, $this->admin);
        $scholar = $this->scholar();
        $this->reviews()->review($item, $scholar, 'approve');
        $this->expectValidation(fn () => $this->reviews()->review($item->fresh(), $scholar, 'approve'));
    }

    public function test_a_change_request_sends_the_item_back_and_needs_a_note(): void
    {
        $item = $this->item();
        $this->reviews()->submit($item, $this->admin);

        try {
            $this->reviews()->review($item, $this->scholar(), 'changes');
            $this->fail('Change request without a note.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->reviews()->review($item->fresh(), $this->scholar(), 'changes', 'TEST: please cite the source');
        $this->assertSame(ContentStatus::ChangesRequested, $item->fresh()->status);
    }

    public function test_source_areas_need_an_approved_licensed_source_and_hadith_needs_its_grade(): void
    {
        $noSource = $this->item(ContentArea::Translation);
        $this->expectValidation(fn () => $this->reviews()->submit($noSource, $this->admin));

        $unlicensed = ContentSource::query()->create(['kind' => 'translation', 'name' => 'TEST', 'attribution' => 'TEST']);
        $this->expectValidation(fn () => $this->reviews()->submit($this->item(ContentArea::Translation, ['content_source_id' => $unlicensed->id]), $this->admin));

        $noGrade = $this->item(ContentArea::Hadith, ['content_source_id' => $this->approvedSource()->id, 'source_locator' => 'TEST 1']);
        $this->expectValidation(fn () => $this->reviews()->submit($noGrade, $this->admin));
    }

    public function test_fiqh_shows_the_four_schools_and_each_needs_a_scholar_of_that_school(): void
    {
        $this->expectValidation(fn () => $this->reviews()->submit($this->item(ContentArea::Fiqh, ['schools' => ['hanafi', 'shafii']]), $this->admin));

        $item = $this->item(ContentArea::Fiqh, ['schools' => ['hanafi', 'shafii', 'maliki', 'hanbali']]);
        $this->reviews()->submit($item, $this->admin);
        $this->reviews()->review($item, $this->scholar(Madhhab::Hanafi), 'approve');
        $this->reviews()->review($item->fresh(), $this->scholar(Madhhab::Shafii), 'approve');
        $this->assertSame(ContentStatus::InReview, $item->fresh()->status, 'Maliki and Hanbali approvals are still missing');

        $this->reviews()->review($item->fresh(), $this->scholar(Madhhab::Maliki), 'approve');
        $this->reviews()->review($item->fresh(), $this->scholar(Madhhab::Hanbali), 'approve');
        $this->assertSame(ContentStatus::Approved, $item->fresh()->status);
    }

    public function test_jafari_content_is_blocked_until_a_verified_jafari_scholar_is_on_the_board(): void
    {
        $item = $this->item(ContentArea::Akhlaq, ['schools' => ['jafari']]);
        $this->expectValidation(fn () => $this->reviews()->submit($item, $this->admin));

        $this->scholar(Madhhab::Jafari, boardRole: null); // verified but not on the board
        $this->expectValidation(fn () => $this->reviews()->submit($item->fresh(), $this->admin));

        $this->scholar(Madhhab::Jafari, boardRole: 'member');
        $this->reviews()->submit($item->fresh(), $this->admin);
        $this->assertSame(ContentStatus::InReview, $item->fresh()->status);
    }

    public function test_depictions_of_prophets_or_companions_are_never_published(): void
    {
        $item = $this->item(ContentArea::ProphetStory, ['depicts' => 'prophet']);
        $this->reviews()->submit($item, $this->admin);
        $this->reviews()->review($item, $this->scholar(specialisations: ['seerah']), 'approve');
        $this->reviews()->review($item->fresh(), $this->scholar(specialisations: ['seerah']), 'approve');

        $this->expectValidation(fn () => $this->reviews()->publish($item->fresh(), $this->admin));
        $this->assertNotSame(ContentStatus::Published, $item->fresh()->status);
    }

    public function test_an_accepted_error_report_withdraws_the_item_until_corrected(): void
    {
        $item = $this->item();
        $this->reviews()->submit($item, $this->admin);
        $this->reviews()->review($item, $this->scholar(), 'approve');
        $this->reviews()->review($item->fresh(), $this->scholar(), 'approve');
        $this->reviews()->publish($item->fresh(), $this->admin);

        $report = $this->reviews()->report($item->fresh(), User::factory()->student()->create(), 'wording', 'TEST: a word looks wrong');
        $this->reviews()->resolveReport($report, $this->scholar(), true, 'TEST: confirmed, to be corrected');

        $this->assertSame(ContentStatus::Withdrawn, $item->fresh()->status);
        $this->assertDatabaseHas('content_reports', ['id' => $report->id, 'status' => 'accepted']);
    }

    public function test_questions_go_to_verified_scholars_and_children_cannot_ask_directly(): void
    {
        $adult = User::factory()->student()->create();
        $question = app(ScholarService::class)->ask($adult, 'TEST question text');

        $this->expectValidation(fn () => app(ScholarService::class)->answer($question, $this->scholar(verify: false), 'TEST'));
        app(ScholarService::class)->answer($question, $this->scholar(), 'TEST answer from a scholar');
        $this->assertSame('answered', $question->fresh()->status);

        $child = User::factory()->student()->create();
        $child->studentProfile()->create(['age_band' => '9-12']);
        $this->expectValidation(fn () => app(ScholarService::class)->ask($child, 'TEST'));
    }

    public function test_resolutions_and_the_audit_log_cannot_be_rewritten(): void
    {
        $this->approvedSource();
        $resolution = BoardResolution::query()->firstOrFail();
        try {
            $resolution->update(['title' => 'changed']);
            $this->fail('Resolution was changed.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        $this->item();
        $this->expectException(LogicException::class);
        AuditLog::query()->firstOrFail()->delete();
    }

    public function test_the_software_ships_no_religious_content(): void
    {
        $this->seed();
        $this->assertSame(0, ContentItem::query()->count());
        $this->assertSame(0, ContentSource::query()->count());
        $this->assertSame(0, ScholarProfile::query()->count());
        $this->assertFalse((bool) config('lisan.features.religious_content'));
        $this->assertFalse((bool) config('lisan.features.scholar_questions'));
    }

    private function expectValidation(callable $action): void
    {
        try {
            $action();
            $this->fail('Expected the action to be refused.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }
}
