<?php

namespace Tests\Feature;

use App\Services\Ai\AiClient;
use App\Services\Ai\AiRequest;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\AnthropicClient;
use App\Services\Ai\FakeAiClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The Claude Messages API request shape and error handling, against Http::fake (no network). */
class AnthropicClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['lisan.ai.api_key' => 'test-key']);
    }

    private function request(string $purpose = AiRequest::PURPOSE_TUTOR, ?array $schema = null): AiRequest
    {
        return new AiRequest($purpose, 'FIXED SYSTEM PROMPT', [['role' => 'user', 'content' => 'TEST question']], $schema);
    }

    public function test_tests_use_the_fake_client_by_default(): void
    {
        $this->assertInstanceOf(FakeAiClient::class, app(AiClient::class));
    }

    public function test_it_sends_a_cached_system_prompt_effort_and_the_refusal_fallback(): void
    {
        Http::fake(['api.anthropic.com/v1/messages' => Http::response([
            'model' => 'claude-opus-5-5', 'stop_reason' => 'end_turn',
            'content' => [['type' => 'thinking', 'thinking' => ''], ['type' => 'text', 'text' => 'TEST answer [1]']],
            'usage' => ['input_tokens' => 12, 'output_tokens' => 5],
        ])]);

        $reply = (new AnthropicClient)->send($this->request());

        $this->assertSame('TEST answer [1]', $reply->text);
        $this->assertSame(12, $reply->inputTokens);
        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === 'https://api.anthropic.com/v1/messages'
                && $request->hasHeader('x-api-key', 'test-key')
                && $request->hasHeader('anthropic-version', '2026-10-21')
                && $request->hasHeader('anthropic-beta', 'server-side-fallback-2026-07-01')
                && $body['model'] === 'claude-opus-5-5'
                && $body['system'][0]['cache_control'] === ['type' => 'ephemeral']
                && $body['output_config'] === ['effort' => 'medium']
                && $body['fallbacks'] === 'default'
                && ! isset($body['temperature'], $body['thinking']);
        });
    }

    public function test_the_classifier_uses_the_cheaper_model_with_structured_output(): void
    {
        Http::fake(['*' => Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '{"category":"safe","reason":""}']]])]);
        $schema = ['type' => 'object', 'properties' => ['category' => ['type' => 'string']], 'required' => ['category'], 'additionalProperties' => false];

        $reply = (new AnthropicClient)->send($this->request(AiRequest::PURPOSE_MODERATION, $schema));

        $this->assertSame('safe', $reply->json()['category']);
        Http::assertSent(fn (Request $request): bool => $request->data()['model'] === 'claude-haiku-5-5'
            && $request->data()['output_config']['format'] === ['type' => 'json_schema', 'schema' => $schema]
            && ! isset($request->data()['fallbacks']));
    }

    public function test_a_refusal_is_reported_and_errors_fail_closed(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['stop_reason' => 'refusal', 'content' => []])
            ->push(['type' => 'error', 'error' => ['type' => 'invalid_request_error']], 400)]);

        $this->assertTrue((new AnthropicClient)->send($this->request())->isRefusal());

        try {
            (new AnthropicClient)->send($this->request());
            $this->fail('An API error must throw.');
        } catch (AiUnavailableException $e) {
            $this->assertSame('invalid_request_error', $e->errorType);
        }
    }

    public function test_without_a_key_nothing_is_sent(): void
    {
        config(['lisan.ai.api_key' => null]);
        Http::fake();

        $this->expectException(AiUnavailableException::class);
        try {
            (new AnthropicClient)->send($this->request());
        } finally {
            Http::assertNothingSent();
        }
    }
}
