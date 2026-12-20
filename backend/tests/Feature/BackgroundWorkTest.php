<?php

namespace Tests\Feature;

use App\Enums\ContentArea;
use App\Filament\Resources\ContentItems\Pages\ListContentItems;
use App\Jobs\DrawStoryPicture;
use App\Livewire\BackgroundWork;
use App\Models\ContentDraftRequest;
use App\Models\ContentItem;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\FakeAiClient;
use App\Services\Ai\StoryIllustrator;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/** The toast that follows AI drafts, story pictures and imports on the religious content screens. Test text only. */
class BackgroundWorkTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(AiClient::class, new FakeAiClient);
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function draft(string $topic): ContentDraftRequest
    {
        return ContentDraftRequest::query()->create(['requested_by' => $this->admin->id, 'kind' => 'story', 'area' => ContentArea::Akhlaq, 'topic' => $topic, 'audience' => 'all', 'languages' => ['en'], 'based_on' => [1]])->refresh();
    }

    private function loading(string $body): Notification
    {
        return Notification::make(BackgroundWork::TOAST)->status('loading')->icon('heroicon-o-arrow-path')->iconColor('primary')->title(__('background_work.working'))->body($body)->persistent();
    }

    public function test_an_idle_page_shows_nothing_and_does_not_poll(): void
    {
        $this->get('/admin/content-items')->assertOk()->assertSee('data-testid="background-work"', false);

        Livewire::test(BackgroundWork::class)->call('check')
            ->assertNotNotified()
            ->assertDontSeeHtml('wire:poll');
    }

    public function test_a_draft_is_followed_until_it_fails_and_its_topic_is_escaped(): void
    {
        $request = $this->draft('TEST <b>topic</b>');

        $work = Livewire::test(BackgroundWork::class)->call('check')
            ->assertSeeHtml('wire:poll.3s')
            ->assertSet('lines', ['AI is writing a story: TEST <b>topic</b>'])
            ->assertNotified($this->loading('AI is writing a story: TEST &lt;b&gt;topic&lt;/b&gt;'))
            ->assertDispatched('background-work-changed');

        $work->call('check')->assertNotDispatched('background-work-changed');

        $request->forceFill(['status' => ContentDraftRequest::STATUS_FAILED])->save();
        $work->call('check')
            ->assertNotified(__('background_work.finished_with_problems'))
            ->assertDontSeeHtml('wire:poll');
    }

    public function test_pictures_are_counted_one_by_one_until_they_are_ready(): void
    {
        Queue::fake();
        $item = ContentItem::query()->forceCreate(['area' => ContentArea::QuranStory, 'title_en' => 'TEST STORY', 'body' => ['en' => "One.\n\nTwo."], 'status' => 'draft', 'created_by' => $this->admin->id]);

        Livewire::test(ListContentItems::class)->callTableAction('draw_pictures', $item)
            ->assertNotified(__('ai_drafts.pictures.started'))
            ->assertDispatched('background-work-started', keys: ["pictures:{$item->id}:1"]);
        $run = Queue::pushed(DrawStoryPicture::class)->first()->run;

        $work = Livewire::test(BackgroundWork::class)->call('check')->assertSet('lines', ['AI is drawing picture 1 of 2: TEST STORY']);
        app(StoryIllustrator::class)->drawNext($item->fresh(), $run);
        $work->call('check')->assertSet('lines', ['AI is drawing picture 2 of 2: TEST STORY']);
        app(StoryIllustrator::class)->drawNext($item->fresh(), $run);
        $work->call('check')->assertNotified(__('background_work.finished'))->assertSet('tracked', []);
    }

    public function test_a_closed_toast_stays_closed_until_the_work_ends(): void
    {
        $first = $this->draft('TEST one');
        $second = $this->draft('TEST two');
        $work = Livewire::test(BackgroundWork::class)->call('check')->assertNotified();

        $work->dispatch('notificationsClosed', ids: [BackgroundWork::TOAST])->assertSet('dismissed', true);
        $first->forceFill(['status' => ContentDraftRequest::STATUS_DONE])->save();
        $work->call('check')->assertNotNotified();
        $second->forceFill(['status' => ContentDraftRequest::STATUS_DONE])->save();
        $work->call('check')->assertNotified(__('background_work.finished'));
    }

    public function test_work_that_ended_before_the_first_check_still_shows_its_result(): void
    {
        $request = $this->draft('TEST quick');
        $request->forceFill(['status' => ContentDraftRequest::STATUS_DONE])->save();

        Livewire::test(BackgroundWork::class)
            ->dispatch('background-work-started', keys: [BackgroundWork::draftKey($request), 'nonsense'])
            ->assertNotified(__('background_work.finished'));
    }

    public function test_only_admins_can_follow_the_work(): void
    {
        $this->actingAs(User::factory()->student()->create());
        Livewire::test(BackgroundWork::class)->call('check')->assertForbidden();
    }
}
