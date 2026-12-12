<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Anthropic Claude Messages API over Laravel's Http client (owner decision: no SDK package).
 *
 * - Adaptive thinking is the default on the configured models, so `thinking` is not sent; depth is set with
 *   output_config.effort per purpose (lisan.ai.purposes). No temperature or prefill (rejected by current models).
 * - The fixed system prompt carries cache_control so repeated calls reuse the cached prefix.
 * - On models that support it, a safety decline is re-run on a fallback model server-side (fallbacks: "default").
 *   A decline that survives comes back as stop_reason "refusal" and is treated as a refusal by the caller.
 * - 429, 5xx and 529 (overloaded) are retried twice with back-off, honouring retry-after. Anything else fails closed.
 */
class AnthropicClient implements AiClient
{
    /** Models that accept the server-side fallback parameter. */
    private const FALLBACK_MODELS = ['claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5', 'claude-fable-5-2', 'claude-fable-5-1'];

    private const RETRY_STATUSES = [429, 500, 502, 503, 504, 529];

    public function send(AiRequest $request): AiReply
    {
        $config = (array) config('lisan.ai');
        if (blank($config['api_key'] ?? null)) {
            throw new AiUnavailableException('not_configured');
        }

        $model = $request->purpose === AiRequest::PURPOSE_MODERATION ? $config['moderation_model'] : $config['model'];
        $purpose = (array) ($config['purposes'][$request->purpose] ?? []);
        $payload = [
            'model' => $model,
            'max_tokens' => (int) ($purpose['max_tokens'] ?? 4000),
            'system' => [['type' => 'text', 'text' => $request->system, 'cache_control' => ['type' => 'ephemeral']]],
            'messages' => $request->messages,
            'output_config' => array_filter([
                'effort' => $purpose['effort'] ?? null,
                'format' => $request->schema ? ['type' => 'json_schema', 'schema' => $request->schema] : null,
            ]),
        ];
        if ($payload['output_config'] === []) {
            unset($payload['output_config']);
        }

        $headers = ['anthropic-version' => (string) $config['api_version']];
        if (($config['refusal_fallback'] ?? false) && in_array($model, self::FALLBACK_MODELS, true)) {
            $headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
            $payload['fallbacks'] = 'default';
        }

        try {
            $response = Http::baseUrl(rtrim((string) $config['base_url'], '/'))
                ->withHeaders([...$headers, 'x-api-key' => (string) $config['api_key']])
                ->acceptJson()
                ->asJson()
                ->timeout((int) ($purpose['timeout_seconds'] ?? $config['timeout_seconds'] ?? 60))
                ->retry(3, fn (int $attempt, Throwable $e): int => $this->backoff($attempt, $e), fn (Throwable $e): bool => $this->shouldRetry($e), throw: false)
                ->post('/v1/messages', $payload);
        } catch (ConnectionException) {
            throw new AiUnavailableException('connection');
        }

        if ($response->failed()) {
            throw new AiUnavailableException((string) ($response->json('error.type') ?? 'http_error'), $response->status());
        }

        return $this->reply($response);
    }

    private function reply(Response $response): AiReply
    {
        $text = collect((array) $response->json('content'))
            ->filter(fn ($block): bool => is_array($block) && ($block['type'] ?? null) === 'text')
            ->map(fn (array $block): string => (string) ($block['text'] ?? ''))
            ->implode('');

        return new AiReply(
            text: trim($text),
            stopReason: (string) ($response->json('stop_reason') ?? 'unknown'),
            model: $response->json('model'),
            inputTokens: $response->json('usage.input_tokens'),
            outputTokens: $response->json('usage.output_tokens'),
        );
    }

    private function shouldRetry(Throwable $e): bool
    {
        return $e instanceof ConnectionException
            || ($e instanceof RequestException && in_array($e->response->status(), self::RETRY_STATUSES, true));
    }

    private function backoff(int $attempt, Throwable $e): int
    {
        $retryAfter = $e instanceof RequestException ? (int) $e->response->header('retry-after') : 0;

        return $retryAfter > 0 ? min($retryAfter, 10) * 1000 : 500 * (2 ** ($attempt - 1));
    }
}
