<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\ContentArea;
use App\Filament\Resources\ContentGaps\Pages\ListContentGaps;
use App\Models\ContentDraftRequest;
use App\Models\ContentGap;
use App\Models\ContentItem;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\FakeAiClient;
use App\Services\ContentGaps;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The gap report (F-060): questions the AI tutor could not answer from approved content, without the learner, grouped
 * by wording and site, and the admin's next step (Draft with AI, or dismiss). Test text only.
 */
class ContentGapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(AiClient::class, new FakeAiClient);
        config(['lisan.features.ai_tutor' => true, 'lisan.app' => 'combined']);
    }

    private function adult(): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => AgeBand::Adult]);

        return $user;
    }

    private function ask(User $user, string $text): array
    {
        $id = $this->actingAs($user, 'sanctum')->postJson('/api/v1/ai/conversations', ['mode' => 'islamic'])->assertCreated()->json('data.id');

        return $this->actingAs($user, 'sanctum')->postJson("/api/v1/ai/conversations/{$id}/messages", ['text' => $text])->assertCreated()->json('data.reply');
    }

    public function test_an_unanswered_question_is_recorded_without_the_learner_and_repeats_are_counted(): void
    {
        $this->ask($this->adult(), 'TEST: what is the meaning of patience?');
        $this->ask($this->adult(), 'test what is the meaning of   PATIENCE');

        $gap = ContentGap::query()->sole();
        $this->assertSame('TEST: what is the meaning of patience?', $gap->question);
        $this->assertSame(2, $gap->times_asked);
        $this->assertSame(ContentGap::STATUS_OPEN, $gap->status);
        $this->assertFalse(Schema::hasColumn('content_gaps', 'user_id'), 'No learner is stored with a gap.');
    }

    public function test_greetings_and_answered_questions_are_not_gaps(): void
    {
        ContentItem::query()->forceCreate(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST patience', 'body' => ['en' => 'TEST: patience is taught in this test text.'], 'status' => 'published', 'published_at' => now()]);

        $this->ask($this->adult(), 'Assalamu alaikum');
        $this->ask($this->adult(), 'What does the test text say about patience?');

        $this->assertSame(0, ContentGap::query()->count());
    }

    public function test_personal_details_are_removed_before_the_question_is_stored(): void
    {
        $this->ask($this->adult(), 'TEST question about fasting, email me at someone@example.com');

        $this->assertStringNotContainsString('someone@example.com', ContentGap::query()->sole()->question);
    }

    public function test_the_same_question_on_each_site_is_a_separate_gap(): void
    {
        app(ContentGaps::class)->record('TEST question', 'quran');
        app(ContentGaps::class)->record('TEST question', 'pro');
        app(ContentGaps::class)->record('?!', 'pro');

        $this->assertSame(['pro', 'quran'], ContentGap::query()->orderBy('app')->pluck('app')->all());
    }

    public function test_admin_drafts_content_for_a_gap_with_the_question_as_the_topic(): void
    {
        $text = ContentItem::query()->forceCreate(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST PUBLISHED TEXT', 'body' => ['en' => 'TEST: "kindness is part of every good deed" in this text.'], 'status' => 'published', 'published_at' => now()]);
        app(ContentGaps::class)->record('TEST: what is kindness?', 'quran');
        $gap = ContentGap::query()->sole();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListContentGaps::class)
            ->assertSee('TEST: what is kindness?')
            ->mountTableAction('draft', $gap)
            ->assertTableActionDataSet(['topic' => 'TEST: what is kindness?', 'app' => 'quran'])
            ->setTableActionData(['area' => 'akhlaq', 'based_on' => [$text->id]])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $request = ContentDraftRequest::query()->sole();
        $this->assertSame('TEST: what is kindness?', $request->topic);
        $this->assertSame([ContentGap::STATUS_DRAFTED, $request->id, $admin->id], [$gap->fresh()->status, $gap->fresh()->content_draft_request_id, $gap->fresh()->handled_by]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'content_gap.drafted', 'subject_id' => $gap->id]);
    }

    public function test_admin_dismisses_and_reopens_a_gap_and_the_list_shows_open_gaps_by_default(): void
    {
        app(ContentGaps::class)->record('TEST off-topic question', null);
        $gap = ContentGap::query()->sole();
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ListContentGaps::class)->callTableAction('dismiss', $gap);
        $this->assertSame(ContentGap::STATUS_DISMISSED, $gap->fresh()->status);
        Livewire::test(ListContentGaps::class)->assertCanNotSeeTableRecords([$gap]);

        Livewire::test(ListContentGaps::class)->filterTable('status', ContentGap::STATUS_DISMISSED)->callTableAction('reopen', $gap);
        $this->assertSame(ContentGap::STATUS_OPEN, $gap->fresh()->status);
        $this->get('/admin/content-gaps')->assertOk();
    }

    public function test_gaps_nobody_asked_for_a_year_are_deleted(): void
    {
        app(ContentGaps::class)->record('TEST old question', null);
        app(ContentGaps::class)->record('TEST recent question', null);
        ContentGap::query()->where('question', 'TEST old question')->update(['last_asked_at' => now()->subDays((int) config('lisan.ai.conversation_retention_days') + 1)]);

        $this->artisan('lisan:purge-ai-data')->expectsOutputToContain('1 unanswered questions')->assertSuccessful();

        $this->assertSame(['TEST recent question'], ContentGap::query()->pluck('question')->all());
    }
}
