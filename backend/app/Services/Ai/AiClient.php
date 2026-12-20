<?php

namespace App\Services\Ai;

/**
 * The one door to a language model. Bound in App\Providers\AiServiceProvider: AnthropicClient in real environments,
 * FakeAiClient (no network) in tests and the e2e run.
 */
interface AiClient
{
    /** @throws AiUnavailableException when the service is not configured, unreachable or fails */
    public function send(AiRequest $request): AiReply;
}
