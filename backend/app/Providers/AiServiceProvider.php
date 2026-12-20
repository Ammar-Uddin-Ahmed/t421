<?php

namespace App\Providers;

use App\Services\Ai\AiClient;
use App\Services\Ai\AnthropicClient;
use App\Services\Ai\ClaudeCodeClient;
use App\Services\Ai\FakeAiClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * AI tutor wiring (F-060, F-037, F-093). The model client is chosen by lisan.ai.driver; the fake (no network) is only
 * ever used in local, testing and e2e environments, and PHPUnit uses it unless a test binds something else.
 * "claude_code" (this computer's Claude login) works only in the local environment.
 */
class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiClient::class, function ($app): AiClient {
            $fakeAllowed = $app->environment(['local', 'testing', 'e2e']);
            $useFake = $fakeAllowed && ($app->runningUnitTests() || config('lisan.ai.driver') === 'fake');

            if ($useFake) {
                return new FakeAiClient;
            }

            return $app->environment('local') && config('lisan.ai.driver') === 'claude_code'
                ? new ClaudeCodeClient
                : new AnthropicClient;
        });
    }

    public function boot(): void
    {
        // Per-user limits on messages to the AI tutor (`throttle:ai`).
        RateLimiter::for('ai', function (Request $request): array {
            $key = (string) ($request->user()?->id ?? $request->ip());

            return [
                Limit::perMinute(max(1, (int) config('lisan.ai.rate_limit.per_minute')))->by('ai:minute:'.$key),
                Limit::perDay(max(1, (int) config('lisan.ai.rate_limit.per_day')))->by('ai:day:'.$key),
            ];
        });
    }
}
