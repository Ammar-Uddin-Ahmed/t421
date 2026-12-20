<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\Madhhab;
use App\Filament\Resources\ContentDraftRequests\Pages\ListContentDraftRequests;
use App\Filament\Resources\ContentItems\Pages\ListContentItems;
use App\Filament\Scholar\Resources\ReviewQueue\Pages\ListReviewQueue;
use App\Filament\Support\AiDraftEntries;
use App\Http\Controllers\Api\V1\ReligiousContentController;
use App\Jobs\DraftContentWithAi;
use App\Jobs\DrawStoryPicture;
use App\Models\BoardResolution;
use App\Models\ContentDraftRequest;
use App\Models\ContentItem;
use App\Models\ContentSource;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\ContentDrafter;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\StoryIllustrator;
use App\Services\ContentReviewService;
use App\Services\ScholarService;
use App\Support\SafeSvg;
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

    public function test_learners_get_the_practice_questions_and_each_reference_once(): void
    {
        config(['lisan.features.religious_content' => true]);
        $one = $this->published();
        $two = $this->published('TEST second text', ['title_en' => 'TEST SECOND']);
        $quiz = [
            ['language' => 'en', 'question' => 'TEST question?', 'options' => ['TEST wrong', 'TEST right'], 'answer' => 1, 'explanation' => 'TEST because (TEST PUBLISHED TEXT).'],
            ['language' => 'en', 'question' => 'TEST broken question', 'options' => ['only one'], 'answer' => 3, 'explanation' => ''],
        ];
        $reference = fn (ContentItem $i): array => ['content_item_id' => $i->id, 'title' => $i->title_en, 'source' => null, 'reference' => null];
        $item = $this->published('TEST first (TEST PUBLISHED TEXT). TEST next (TEST PUBLISHED TEXT).', ['title_en' => 'TEST DRAFT', 'ai_draft' => ['kind' => 'quiz']]);
        $item->update(['body' => [...$item->body, 'quiz' => $quiz, 'references' => [$reference($one)]]]);
        $learner = User::factory()->student()->create();

        $this->actingAs($learner, 'sanctum')->getJson("/api/v1/content/{$item->id}")->assertOk()
            ->assertJsonPath('data.text', 'TEST first. TEST next.')
            ->assertJsonCount(1, 'data.quiz')->assertJsonPath('data.quiz.0.answer', 1)->assertJsonPath('data.quiz.0.explanation', 'TEST because.')
            ->assertJsonPath('data.references.0.content_item_id', $one->id);
        $this->actingAs($learner)->get("/content/{$item->id}?lang=en")->assertOk()
            ->assertSee('Test yourself')->assertSee('TEST question?')->assertDontSee('TEST broken question')->assertSee(route('content.show', $one), false);
        $this->assertStringContainsString('(TEST PUBLISHED TEXT)', $item->fresh()->body['en'], 'The approved text itself is not changed.');

        // Several approved texts: a number shows which one each sentence relies on.
        $item->update(['body' => ['en' => 'TEST a (TEST PUBLISHED TEXT). TEST b (TEST SECOND).', 'references' => [$reference($one), $reference($two)]]]);
        $this->actingAs($learner, 'sanctum')->getJson("/api/v1/content/{$item->id}")
            ->assertJsonPath('data.text', 'TEST a [1]. TEST b [2].')->assertJsonPath('data.quiz', []);
        $this->actingAs($learner)->get("/content/{$one->id}?lang=en")->assertOk()->assertDontSee('Test yourself');
    }

    public function test_a_story_is_shown_scene_by_scene_and_listed_under_stories(): void
    {
        config(['lisan.features.religious_content' => true]);
        $text = "TEST scene one.\n\nTEST scene two.\r\n\r\nTEST scene three.";
        $quran = $this->published($text, ['area' => ContentArea::QuranStory, 'title_en' => 'TEST QURANIC STORY']);
        $everyday = $this->published($text, ['title_en' => 'TEST EVERYDAY STORY', 'ai_draft' => ['kind' => 'story']]);
        $plain = $this->published($text);
        $learner = User::factory()->student()->create();

        foreach ([$quran, $everyday] as $story) {
            $this->actingAs($learner, 'sanctum')->getJson("/api/v1/content/{$story->id}")->assertOk()
                ->assertJsonPath('data.scenes', ['TEST scene one.', 'TEST scene two.', 'TEST scene three.']);
            $this->actingAs($learner)->get("/content/{$story->id}?lang=en")->assertOk()->assertSee('Scene 1 of 3')->assertSee('TEST scene three.');
        }
        $this->actingAs($learner, 'sanctum')->getJson("/api/v1/content/{$plain->id}")->assertJsonPath('data.scenes', []);
        $this->actingAs($learner)->get("/content/{$plain->id}?lang=en")->assertOk()->assertDontSee('Scene 1 of');

        $groups = collect($this->actingAs($learner, 'sanctum')->getJson('/api/v1/content')->json('data'))->pluck('group', 'id');
        $this->assertSame(['story', 'story', 'reminder'], [$groups[$quran->id], $groups[$everyday->id], $groups[$plain->id]]);
        $this->assertSame('quran', ContentArea::QuranStory->specialisation());
    }

    private function story(array $attributes = []): ContentItem
    {
        return $this->published("Scene one.\n\nScene two.\n\nScene three.", ['area' => ContentArea::QuranStory, 'created_by' => $this->admin->id, ...$attributes]);
    }

    public function test_pictures_are_drawn_for_every_scene_and_need_fresh_approval(): void
    {
        $item = $this->story();
        app(StoryIllustrator::class)->start($item, $this->admin);

        $item->refresh();
        $this->assertCount(3, $item->body['illustrations']);
        $this->assertSame([ContentStatus::Draft, 2], [$item->status, $item->version]);
        $this->assertSame("Scene one.\n\nScene two.\n\nScene three.", $item->body['en']);
        $this->assertFalse(StoryIllustrator::isDrawing($item));

        $item->forceFill(['status' => 'published', 'published_at' => now()])->save();
        config(['lisan.features.religious_content' => true]);
        $this->assertCount(3, ReligiousContentController::present($item)['illustrations']);

        // An edit that changes the number of scenes: the pictures no longer match, so none is shown.
        $item->forceFill(['body' => [...$item->body, 'en' => "One.\n\nTwo."]])->save();
        $this->assertSame([], ReligiousContentController::present($item)['illustrations']);
    }

    public function test_a_story_cannot_be_submitted_while_drawing_and_an_edit_meanwhile_wins(): void
    {
        Queue::fake();
        $item = $this->story(['status' => 'draft']);
        $illustrator = app(StoryIllustrator::class);
        $illustrator->start($item, $this->admin);
        $run = Queue::pushed(DrawStoryPicture::class)->first()->run;

        try {
            $this->reviews()->submit($item, $this->admin);
            $this->fail('Submitted while the pictures were being drawn.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pictures', $e->errors());
        }

        $this->reviews()->update($item, ['title_en' => 'TEST EDITED'], $this->admin, 'TEST');
        $illustrator->drawNext($item->fresh(), $run);
        $this->assertArrayNotHasKey('illustrations', $item->fresh()->body);
        $this->assertFalse(StoryIllustrator::isDrawing($item));
    }

    public function test_a_drawing_that_cannot_be_used_fails_and_saves_nothing(): void
    {
        $fake = new FakeAiClient;
        $this->app->instance(AiClient::class, $fake->queue('illustration', 'Sorry.')->queue('illustration', '<svg><script>alert(1)</script></svg>'));
        $item = $this->story();
        app(StoryIllustrator::class)->start($item, $this->admin);

        $this->assertSame(ContentStatus::Published, $item->fresh()->status);
        $this->assertSame(__('ai_drafts.pictures.failed'), StoryIllustrator::progress($item->fresh()));
    }

    public function test_only_plain_shapes_survive_in_a_drawing(): void
    {
        $shapes = str_repeat('<rect width="5" height="5" fill="url(#sky)" onclick="alert(1)" style="x"/>', 6);
        $clean = SafeSvg::clean('Here: <svg onload="alert(1)"><defs><linearGradient id="sky"><stop offset="0" stop-color="#fff"/></linearGradient></defs><script>alert(1)</script><image href="https://example.com/a.png"/><text>TEST</text><circle r="1" fill="url(https://example.com)"/>'.$shapes.'</svg>');

        $this->assertStringContainsString('fill="url(#sky)"', $clean);
        foreach (['alert', 'script', 'example.com', 'TEST', 'style', 'image'] as $bad) {
            $this->assertStringNotContainsString($bad, $clean);
        }
        $this->assertNull(SafeSvg::clean('<!DOCTYPE svg [<!ENTITY x "y">]><svg>&x;'.$shapes.'</svg>'));
    }

    public function test_admin_draws_pictures_and_scholars_see_them(): void
    {
        $item = $this->story();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListContentItems::class)->callTableAction('draw_pictures', $item)->assertHasNoErrors();

        $this->assertStringContainsString('data:image/svg+xml;base64,', (string) AiDraftEntries::pictures($item->fresh())[0]->getState());
    }
}
