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
            AiRequest::PURPOSE_DRAFTING => $this->draft($last),
            AiRequest::PURPOSE_ILLUSTRATION => '<svg viewBox="0 0 800 450"><rect width="800" height="450" fill="#f7f1e1"/>'.str_repeat('<circle cx="400" cy="225" r="60" fill="#1b7a57"/>', 6).'</svg>',
            AiRequest::PURPOSE_ROLEPLAY => json_encode(['arabic' => 'أهلًا وسهلًا! ماذا تحب أن تشرب؟', 'translation' => 'Welcome! What would you like to drink?', 'hint' => 'Try: أريد قهوة، من فضلك']),
            default => match (true) {
                ! str_contains($last, '[1]') => 'NO_ANSWER',
                str_contains($last, self::BAD_ANSWER_TRIGGER) => 'E2E AI ANSWER '.self::UNSAFE_MARKER.' [1]',
                default => 'E2E AI ANSWER: the approved content explains this [1].',
            },
        };

        return new AiReply((string) $text, 'end_turn', 'fake', 10, 10);
    }

    /**
     * A test draft for "Draft with AI": it quotes the first approved text word for word and cites it as [1], so its
     * checks pass. A topic with BAD_ANSWER_TRIGGER gets an invented quotation instead, so the quotation check fails.
     */
    private function draft(string $prompt): string
    {
        preg_match('/^Topic: (.*)$/mu', $prompt, $topic);
        preg_match('/^Languages: (.*)$/mu', $prompt, $languages);
        preg_match('/text \(en\):\n(.*)$/mu', $prompt, $source);
        $topic = trim($topic[1] ?? 'TEST');
        $wanted = array_map('trim', explode(',', $languages[1] ?? 'English'));
        $segments = array_values(array_filter(preg_split('/["“”«»]/u', $source[1] ?? '') ?: [], fn (string $s): bool => mb_strlen(trim($s)) >= 12));
        $quote = trim(mb_substr(trim($segments[0] ?? 'the approved text'), 0, 60));
        $quote = str_contains($topic, self::BAD_ANSWER_TRIGGER) ? 'The Prophet said this invented saying in a test' : $quote;
        $quiz = fn (string $language): array => ['language' => $language, 'question' => "E2E question ({$language}) about {$topic}?", 'options' => ['E2E option A', 'E2E option B', 'E2E option C'], 'answer' => 0, 'explanation' => 'E2E explanation [1].'];

        return (string) json_encode([
            'title_en' => "E2E AI DRAFT: {$topic}",
            'title_ar' => in_array('Arabic', $wanted, true) ? 'مسودة تجريبية' : '',
            'body_en' => "E2E AI DRAFT about {$topic}. The approved text says: \"{$quote}\" [1]. It teaches a simple lesson [1].",
            'body_ar' => in_array('Arabic', $wanted, true) ? 'مسودة تجريبية عن الدرس [1].' : '',
            'body_ur' => in_array('Urdu', $wanted, true) ? 'آزمائشی مسودہ [1]۔' : '',
            'quiz' => [$quiz('en'), ...(in_array('Arabic', $wanted, true) ? [$quiz('ar')] : [])],
        ], JSON_UNESCAPED_UNICODE);
    }
}
