<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\ContentArea;
use App\Livewire\AiTutorConversation;
use App\Models\AiConversation;
use App\Models\AiDecisionLog;
use App\Models\ContentItem;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiRequest;
use App\Services\Ai\FakeAiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Small talk and questions about the tutor itself get a fixed reply listing the approved topics, instead of the
 * "nothing approved covers this" refusal; the refusal lists them too. Fixed texts only: the model is never called for
 * them, and a question that matches approved content is still answered from it.
 */
class AiTutorSmallTalkTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiClient $ai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiClient;
        $this->app->instance(AiClient::class, $this->ai);
        config(['lisan.features.ai_tutor' => true, 'lisan.app' => 'combined']);
    }

    private function adult(): User
    {
        $user = User::factory()->student()->create();
        $user->studentProfile()->create(['age_band' => AgeBand::Adult]);

        return $user;
    }

    private function publishIntentions(?string $app = null): ContentItem
    {
        return ContentItem::query()->forceCreate([
            'area' => ContentArea::Akhlaq,
            'title_en' => 'TEST Actions are judged by intentions',
            'body' => ['en' => 'TEST text about intentions.'],
            'status' => 'published',
            'published_at' => now(),
            'app' => $app,
        ]);
    }

    /** @return array<string, mixed> the reply */
    private function ask(User $user, string $text): array
    {
        $conversationId = $this->actingAs($user, 'sanctum')->postJson('/api/v1/ai/conversations', ['mode' => 'islamic'])->json('data.id');

        return $this->actingAs($user, 'sanctum')->postJson("/api/v1/ai/conversations/{$conversationId}/messages", ['text' => $text])->assertCreated()->json('data.reply');
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function smallTalk(): array
    {
        return [
            'ok' => ['ok', 'thanks'],
            'thank you' => ['Thank you!', 'thanks'],
            'jazakallah' => ['JazakAllah khair', 'thanks'],
            'hello' => ['hello', 'greeting'],
            'salam' => ['Assalamu alaikum', 'salam'],
            'arabic salam' => ['السلام عليكم ورحمة الله', 'salam'],
            'can I ask anything' => ['and can I ask you anything about Islam?', 'help'],
            'approved lesson' => ['give me the lesson about the one that approved by scholar', 'help'],
            'what topics' => ['What topics can you explain?', 'help'],
            'arabic what topics' => ['ما المواضيع التي تعرفها؟', 'help'],
        ];
    }

    #[DataProvider('smallTalk')]
    public function test_small_talk_gets_a_fixed_reply_with_the_approved_topics_and_no_model_call(string $text, string $kind): void
    {
        $item = $this->publishIntentions();

        $reply = $this->ask($this->adult(), $text);

        $this->assertSame(['info', $kind], [$reply['status'], $reply['reason']]);
        $this->assertSame(__("ai.fixed.{$kind}"), $reply['text']);
        $this->assertSame([['content_item_id' => $item->id, 'title' => 'TEST Actions are judged by intentions']], $reply['topics']);
        $this->assertFalse($reply['can_report'], 'a fixed text is not an AI answer');
        $this->assertSame([], $this->ai->requestsFor(AiRequest::PURPOSE_TUTOR));
        $this->assertSame('small_talk', AiDecisionLog::query()->sole()->decision);
    }

    public function test_a_question_that_matches_approved_content_is_still_answered_from_it(): void
    {
        $this->publishIntentions();

        $reply = $this->ask($this->adult(), 'What is approved about actions and intentions?');

        $this->assertSame('answered', $reply['status']);
        $this->assertCount(1, $this->ai->requestsFor(AiRequest::PURPOSE_TUTOR));
    }

    public function test_the_nothing_approved_refusal_lists_the_topics_and_each_app_lists_only_its_own(): void
    {
        $quranItem = $this->publishIntentions('quran');
        $adult = $this->adult();

        config(['lisan.app' => 'quran']);
        $reply = $this->ask($adult, 'What is the weather in Makkah?');
        $this->assertSame(['refused', 'no_sources'], [$reply['status'], $reply['reason']]);
        $this->assertSame([$quranItem->id], array_column($reply['topics'], 'content_item_id'));

        config(['lisan.app' => 'pro']);
        $this->assertSame([], $this->ask($adult, 'hello')['topics']);
    }

    public function test_with_nothing_approved_the_help_reply_says_so_on_the_web(): void
    {
        $adult = $this->adult();
        $conversation = AiConversation::factory()->create(['user_id' => $adult->id, 'mode' => 'islamic', 'title' => '']);

        Livewire::actingAs($adult)->test(AiTutorConversation::class, ['conversationId' => $conversation->id])
            ->set('text', 'what can you do?')
            ->call('send')
            ->assertSee(__('ai.fixed.help'))
            ->assertSee(__('ai.no_topics'));
    }

    public function test_a_topic_button_asks_about_it_and_gets_an_answer(): void
    {
        $this->publishIntentions();
        $adult = $this->adult();
        $conversation = AiConversation::factory()->create(['user_id' => $adult->id, 'mode' => 'islamic', 'title' => '']);

        Livewire::actingAs($adult)->test(AiTutorConversation::class, ['conversationId' => $conversation->id])
            ->set('text', 'ok')
            ->call('send')
            ->assertSee('data-testid="ai-topic"', false)
            ->call('askAbout', 'TEST Actions are judged by intentions')
            ->assertSee('Tell me about TEST Actions are judged by intentions')
            ->assertSee('E2E AI ANSWER');
    }
}
