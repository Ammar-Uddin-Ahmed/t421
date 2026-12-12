<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Filament\Resources\ContentDraftRequests\Pages\ListContentDraftRequests;
use App\Filament\Resources\ContentItems\Pages\ListContentItems;
use App\Filament\Scholar\Resources\ReviewQueue\Pages\ListReviewQueue;
use App\Jobs\DraftContentWithAi;
use App\Models\BoardResolution;
use App\Models\ContentDraftRequest;
use App\Models\ContentItem;
use App\Models\ContentSource;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\ContentDrafter;
use App\Services\Ai\FakeAiClient;
use App\Services\ContentReviewService;
use App\Services\ScholarService;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * "Draft with AI" (F-063): the AI writes first drafts from published items only, automatic checks run on every draft,
 * and scholars still approve before anything is published. The model is always the FakeAiClient. Test text only.
 */
class DraftWithAiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(AiClient::class, new FakeAiClient);
        $this->admin = User::factory()->admin()->create();
    }

    private function drafter(): ContentDrafter
    {
        return app(ContentDrafter::class);
    }

    private function reviews(): ContentReviewService
    {
        return app(ContentReviewService::class);
    }

    /** @param  array<string, mixed>  $attributes */
    private function published(string $body = 'TEST: the teacher said "kindness is part of every good deed" to the class.', array $attributes = []): ContentItem
    {
        return ContentItem::query()->forceCreate([
            'area' => ContentArea::Akhlaq,
            'title_en' => 'TEST PUBLISHED TEXT',
            'body' => ['en' => $body],
            'status' => 'published',
            'published_at' => now(),
            ...$attributes,
        ]);
    }

    private function hadithSource(): ContentSource
    {
        $resolution = BoardResolution::query()->forceCreate(['reference' => 'TEST-1', 'kind' => 'sources', 'title' => 'TEST', 'summary' => 'TEST', 'decided_on' => now()->toDateString(), 'votes' => ['for' => []], 'minutes_reference' => 'TEST']);
        $source = ContentSource::query()->create(['kind' => 'hadith_collection', 'name' => 'TEST Collection', 'attribution' => 'TEST attribution']);
        $source->forceFill(['status' => 'approved', 'board_resolution_id' => $resolution->id, 'licence_confirmed_at' => now()])->save();

        return $source;
    }

    private function scholar(): User
    {
        $user = User::factory()->create(['app_authentication_secret' => UserFactory::TEST_MFA_SECRET]);
        $profile = app(ScholarService::class)->register($user, [
            'display_name' => 'Test Scholar '.$user->id, 'madhhab' => Madhhab::Hanafi, 'specialisations' => ['aqidah', 'hadith', 'fiqh'],
            'qualifications' => 'TEST', 'board_role' => 'member',
        ], $this->admin);
        app(ScholarService::class)->verify($profile, $this->admin, 'TEST evidence');

        return $user->fresh();
    }

    /** @param  array<string, mixed>  $data */
    private function request(array $data, bool $onePerText = false): ContentDraftRequest
    {
        return $this->drafter()->request($this->admin, [
            'kind' => 'explanation', 'area' => ContentArea::Akhlaq->value, 'topic' => 'Kindness', 'languages' => ['en'], ...$data,
        ], $onePerText)->first();
    }

    public function test_a_request_writes_a_labelled_draft_from_the_approved_text_and_its_checks_pass(): void
    {
        $text = $this->published();

        $request = $this->request(['based_on' => [$text->id], 'languages' => ['en', 'ar']])->fresh();

        $this->assertSame(ContentDraftRequest::STATUS_DONE, $request->status);
        $item = $request->contentItem;
        $this->assertSame(ContentStatus::Draft, $item->status);
        $this->assertTrue($item->isAiDraft());
        $this->assertSame($this->admin->id, $item->created_by);
        $this->assertSame([$text->id], $item->ai_draft['based_on']);
        $this->assertSame(['en', 'ar'], $item->ai_draft['languages']);
        $this->assertStringContainsString('"TEST: the teacher said"', $item->body['en'], 'Quotations are copied word for word from the approved text.');
        $this->assertStringNotContainsString('[1]', $item->body['en'], 'Citation numbers become readable references.');
        $this->assertStringContainsString('(TEST PUBLISHED TEXT)', $item->body['en']);
        $this->assertNotEmpty($item->body['ar']);
        $this->assertCount(2, $item->body['quiz']);
        $this->assertSame($text->id, $item->body['references'][0]['content_item_id']);
        $this->assertTrue($item->ai_checks['passed'], json_encode($item->ai_checks));
    }

    public function test_one_draft_per_text_queues_a_job_for_each_selected_text(): void
    {
        Queue::fake();
        $first = $this->published();
        $second = $this->published(attributes: ['title_en' => 'TEST SECOND TEXT']);

        $requests = $this->drafter()->request($this->admin, ['kind' => 'story', 'area' => 'akhlaq', 'topic' => 'Kindness', 'based_on' => [$first->id, $second->id]], true);

        $this->assertCount(2, $requests);
        $this->assertSame([[$first->id], [$second->id]], $requests->pluck('based_on')->all());
        $this->assertTrue($requests->every(fn (ContentDraftRequest $r): bool => $r->status === ContentDraftRequest::STATUS_QUEUED));
        Queue::assertPushed(DraftContentWithAi::class, 2);
    }

    public function test_areas_that_come_only_from_a_source_or_need_each_school_cannot_be_drafted(): void
    {
        $text = $this->published();

        foreach ([ContentArea::Hadith, ContentArea::Fiqh] as $area) {
            try {
                $this->request(['area' => $area->value, 'based_on' => [$text->id]]);
                $this->fail("{$area->value} was accepted.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('area', $e->errors());
            }
        }
        $this->assertSame(0, ContentDraftRequest::query()->count());
    }

    public function test_only_published_items_can_be_used_as_the_basis_of_a_draft(): void
    {
        $draft = $this->published(attributes: ['status' => 'draft', 'published_at' => null]);

        try {
            $this->request(['based_on' => [$draft->id]]);
            $this->fail('An unpublished item was accepted.');
        } catch (ValidationException $e) {
            $this->assertSame([__('ai_drafts.errors.not_approved')], $e->errors()['based_on']);
        }
    }

    public function test_an_invented_quotation_fails_the_checks_and_the_draft_cannot_be_sent_for_review(): void
    {
        $text = $this->published();
        $item = $this->request(['topic' => 'Kindness '.FakeAiClient::BAD_ANSWER_TRIGGER, 'based_on' => [$text->id]])->fresh()->contentItem;

        $quotations = collect($item->ai_checks['results'])->firstWhere('key', 'quotations');
        $this->assertFalse($item->ai_checks['passed']);
        $this->assertFalse($quotations['passed']);
        $this->assertSame('unverified_quotation', $quotations['detail']);

        $this->expectException(ValidationException::class);
        $this->reviews()->submit($item, $this->admin);
    }

    public function test_fixing_the_text_and_submitting_runs_the_checks_again(): void
    {
        $text = $this->published();
        $item = $this->request(['topic' => 'Kindness '.FakeAiClient::BAD_ANSWER_TRIGGER, 'based_on' => [$text->id]])->fresh()->contentItem;
        $quiz = $item->body['quiz'];
        $references = $item->body['references'];

        $item = $this->reviews()->update($item, ['body' => ['en' => 'TEST: a fixed draft that quotes "kindness is part of every good deed" (TEST PUBLISHED TEXT).']], $this->admin, 'Removed the invented quotation');
        $this->assertSame($quiz, $item->body['quiz'], 'Editing the text keeps the questions.');
        $this->assertSame($references, $item->body['references']);

        $this->reviews()->submit($item, $this->admin);
        $this->assertSame(ContentStatus::InReview, $item->fresh()->status);
        $this->assertTrue($item->fresh()->ai_checks['passed']);
        $this->assertSame((int) $item->fresh()->version, $item->fresh()->ai_checks['version']);
    }

    public function test_ruling_wording_addressed_to_the_reader_fails_the_checks(): void
    {
        $text = $this->published();
        $item = $this->request(['based_on' => [$text->id]])->fresh()->contentItem;
        $item = $this->reviews()->update($item, ['body' => ['en' => 'TEST: you must do this every day (TEST PUBLISHED TEXT).']], $this->admin, 'TEST edit');

        $report = $this->drafter()->recheck($item);

        $this->assertFalse($report['passed']);
        $this->assertFalse(collect($report['results'])->firstWhere('key', 'rulings')['passed']);
    }

    public function test_a_hadith_without_a_grade_fails_the_grade_check(): void
    {
        $hadith = $this->published(attributes: ['area' => ContentArea::Hadith, 'content_source_id' => $this->hadithSource()->id, 'source_locator' => 'TEST 1']);

        $item = $this->request(['based_on' => [$hadith->id]])->fresh()->contentItem;

        $grades = collect($item->ai_checks['results'])->firstWhere('key', 'grades');
        $this->assertFalse($grades['passed']);
        $this->assertSame('missing_grade', $grades['detail']);
    }

    public function test_with_auto_publish_on_the_second_approval_publishes_the_item(): void
    {
        config(['lisan.board.auto_publish' => true]);
        $text = $this->published();
        $item = $this->request(['based_on' => [$text->id]])->fresh()->contentItem;
        $this->reviews()->submit($item, $this->admin);

        $this->reviews()->review($item->fresh(), $this->scholar(), 'approve');
        $this->assertSame(ContentStatus::InReview, $item->fresh()->status);
        $this->reviews()->review($item->fresh(), $this->scholar(), 'approve');

        $this->assertSame(ContentStatus::Published, $item->fresh()->status);
    }

    public function test_without_auto_publish_an_approved_draft_waits_for_an_admin(): void
    {
        $text = $this->published();
        $item = $this->request(['based_on' => [$text->id]])->fresh()->contentItem;
        $this->reviews()->submit($item, $this->admin);

        $this->reviews()->review($item->fresh(), $this->scholar(), 'approve');
        $this->reviews()->review($item->fresh(), $this->scholar(), 'approve');

        $this->assertSame(ContentStatus::Approved, $item->fresh()->status);
    }

    public function test_a_failed_job_marks_the_request_failed_with_the_reason(): void
    {
        Queue::fake();
        $request = $this->request(['based_on' => [$this->published()->id]]);

        (new DraftContentWithAi($request))->failed(new RuntimeException('TEST'));

        $this->assertSame(ContentDraftRequest::STATUS_FAILED, $request->fresh()->status);
        $this->assertSame('job:failed', $request->fresh()->error);
        $this->assertNull($request->fresh()->content_item_id);
    }

    public function test_admin_starts_a_draft_from_the_content_screen_and_sees_the_request(): void
    {
        $text = $this->published();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListContentItems::class)
            ->callAction('draft_with_ai', [
                'kind' => 'explanation', 'area' => 'akhlaq', 'topic' => 'TEST kindness', 'based_on' => [$text->id],
                'audience' => 'all', 'languages' => ['en'],
            ])
            ->assertHasNoActionErrors()
            ->assertNotified(__('ai_drafts.queued', ['count' => 1]));

        $item = ContentItem::query()->whereNotNull('ai_draft')->firstOrFail();
        Livewire::test(ListContentItems::class)
            ->assertSee('E2E AI DRAFT: TEST kindness')
            ->assertSee(__('ai_drafts.ai_draft'))
            ->assertTableActionVisible('ai_checks', $item)
            ->callTableAction('ai_checks', $item);

        Livewire::test(ListContentDraftRequests::class)
            ->assertSee('TEST kindness')
            ->assertSee(__('ai_drafts.requests.statuses.done'));
        $this->get('/admin/content-draft-requests')->assertOk();
    }

    public function test_scholars_see_the_ai_label_checks_and_based_on_texts_when_reading_a_draft(): void
    {
        $text = $this->published();
        $item = $this->request(['based_on' => [$text->id]])->fresh()->contentItem;
        $this->reviews()->submit($item, $this->admin);

        $this->actingAs($this->scholar());
        Filament::setCurrentPanel(Filament::getPanel('scholar'));
        Livewire::test(ListReviewQueue::class)
            ->assertSee(__('ai_drafts.ai_draft'))
            ->mountTableAction('read', $item)
            ->assertMountedActionModalSee([__('ai_drafts.scholar_notice'), __('ai_drafts.checks.quotations'), 'TEST PUBLISHED TEXT']);
    }
}
