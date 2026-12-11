<?php

namespace App\Services\Ai;

use Throwable;

/**
 * A model stand-in with no network call, for PHPUnit and the e2e run (LISAN_AI_DRIVER=fake; never in production).
 *
 * Scripted replies can be queued per purpose; otherwise it answers deterministically:
 * - moderation: "safe", unless the classified text contains E2E-UNSAFE.
 * - tutor: a short answer citing source [1] when sources were given, else NO_ANSWER. A question containing
 *   E2E-BAD-ANSWER gets an answer the classifier flags.
 * - roleplay: a fixed Arabic greeting with its translation.
 */
class FakeAiClient implements AiClient
{
    public const UNSAFE_MARKER = 'E2E-UNSAFE';

    public const BAD_ANSWER_TRIGGER = 'E2E-BAD-ANSWER';

    /** @var list<AiRequest> */
    public array $requests = [];

    /** @var array<string, list<AiReply|Throwable|string>> */
    private array $queued = [];

    public function queue(string $purpose, AiReply|Throwable|string $reply): static
    {
        $this->queued[$purpose][] = $reply;

        return $this;
    }

    /** @return list<AiRequest> */
    public function requestsFor(string $purpose): array
    {
        return array_values(array_filter($this->requests, fn (AiRequest $r): bool => $r->purpose === $purpose));
    }

    public function send(AiRequest $request): AiReply
    {
        $this->requests[] = $request;

        if (! empty($this->queued[$request->purpose])) {
            $next = array_shift($this->queued[$request->purpose]);
            if ($next instanceof Throwable) {
                throw $next;
            }

            return $next instanceof AiReply ? $next : new AiReply($next, 'end_turn', 'fake');
        }

        $messages = $request->messages;
        $last = (string) (end($messages)['content'] ?? '');

        $text = match ($request->purpose) {
            AiRequest::PURPOSE_MODERATION => json_encode(str_contains($last, self::UNSAFE_MARKER)
                ? ['category' => 'hate', 'reason' => 'test marker']
                : ['category' => 'safe', 'reason' => '']),
            AiRequest::PURPOSE_ROLEPLAY => json_encode(['arabic' => 'أهلًا وسهلًا! ماذا تحب أن تشرب؟', 'translation' => 'Welcome! What would you like to drink?', 'hint' => 'Try: أريد قهوة، من فضلك']),
            default => match (true) {
                ! str_contains($last, '[1]') => 'NO_ANSWER',
                str_contains($last, self::BAD_ANSWER_TRIGGER) => 'E2E AI ANSWER '.self::UNSAFE_MARKER.' [1]',
                default => 'E2E AI ANSWER: the approved content explains this [1].',
            },
        };

        return new AiReply((string) $text, 'end_turn', 'fake', 10, 10);
    }
}
