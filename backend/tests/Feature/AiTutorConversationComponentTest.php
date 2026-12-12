<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\ContentArea;
use App\Jobs\ProcessAiTutorMessage;
use App\Livewire\AiTutorConversation;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\ContentItem;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiTutorService;
use App\Services\Ai\FakeAiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The AI tutor conversation on the websites (App\Livewire\AiTutorConversation): sending does not reload the page, the
 * reply appears by polling, and the route's rules (flag, adults only, own conversation, rate limit) hold on every
 * Livewire request.
 */
class AiTutorConversationComponentTest extends TestCase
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

    private function conversationFor(User $user): AiConversation
    {
        return AiConversation::factory()->create(['user_id' => $user->id, 'mode' => 'islamic', 'title' => '']);
    }

    public function test_the_page_renders_the_component_and_sending_clears_the_box_and_shows_the_answer(): void
    {
        ContentItem::query()->forceCreate(['area' => ContentArea::Akhlaq, 'title_en' => 'TEST Patience', 'body' => ['en' => 'TEST text about patience.'], 'status' => 'published', 'published_at' => now()]);
        $adult = $this->adult();
        $conversation = $this->conversationFor($adult);

        $this->actingAs($adult)->get("/ai-tutor/{$conversation->id}")->assertOk()->assertSeeLivewire(AiTutorConversation::class);

        Livewire::actingAs($adult)->test(AiTutorConversation::class, ['conversationId' => $conversation->id])
            ->set('text', 'What is patience?')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('text', '')
            ->assertDispatched('ai-tutor-updated')
            ->assertSee('What is patience?')
            ->assertSee('TEST Patience');
    }

    public function test_while_the_reply_is_pending_the_component_polls_and_hides_the_box_then_shows_the_answer(): void
    {
        Queue::fake();
        $adult = $this->adult();
        $conversation = $this->conversationFor($adult);

        $component = Livewire::actingAs($adult)->test(AiTutorConversation::class, ['conversationId' => $conversation->id])
            ->set('text', 'first question')
            ->call('send')
            ->assertSee('wire:poll.2s', false)
            ->assertSee('data-testid="ai-waiting"', false)
            ->assertDontSee('wire:submit="send"', false)
            ->assertSet('waiting', true);

        Queue::assertPushed(ProcessAiTutorMessage::class, function (ProcessAiTutorMessage $job): bool {
            $job->handle(app(AiTutorService::class));

            return true;
        });

        $component->call('$refresh')
            ->assertDontSee('wire:poll.2s', false)
            ->assertSee('wire:submit="send"', false)
            ->assertSet('waiting', false)
            ->assertDispatched('ai-tutor-updated');
    }

    public function test_a_second_message_while_one_is_pending_shows_an_error_instead_of_sending(): void
    {
        Queue::fake();
        $adult = $this->adult();
        $conversation = $this->conversationFor($adult);
        $component = Livewire::actingAs($adult)->test(AiTutorConversation::class, ['conversationId' => $conversation->id]);

        $component->set('text', 'first question')->call('send');
        $component->set('text', 'second question')->call('send')->assertHasErrors('text');

        Queue::assertPushed(ProcessAiTutorMessage::class, 1);
    }

    public function test_the_same_rules_as_the_routes_apply_to_every_request(): void
    {
        $adult = $this->adult();
        $conversation = $this->conversationFor($adult);

        Livewire::actingAs($this->adult())->test(AiTutorConversation::class, ['conversationId' => $conversation->id])->assertNotFound();

        $child = User::factory()->student()->create();
        $child->studentProfile()->create(['age_band' => AgeBand::Age9To12]);
        $childConversation = $this->conversationFor($child);
        Livewire::actingAs($child)->test(AiTutorConversation::class, ['conversationId' => $childConversation->id])->assertForbidden();

        $component = Livewire::actingAs($adult)->test(AiTutorConversation::class, ['conversationId' => $conversation->id]);
        config(['lisan.features.ai_tutor' => false]);
        $component->set('text', 'hello there')->call('send')->assertNotFound();
        $this->assertSame(0, AiMessage::query()->count());
    }

    public function test_messages_are_rate_limited_per_user(): void
    {
        config(['lisan.ai.rate_limit.per_minute' => 2]);
        $adult = $this->adult();
        $conversation = $this->conversationFor($adult);
        $component = Livewire::actingAs($adult)->test(AiTutorConversation::class, ['conversationId' => $conversation->id]);

        $component->set('text', 'first question')->call('send')->assertHasNoErrors();
        $component->set('text', 'second question')->call('send')->assertHasNoErrors();
        $component->set('text', 'third question')->call('send')->assertHasErrors('text');

        $this->assertSame(4, AiMessage::query()->count(), 'two exchanges, the third never sent');
    }
}
