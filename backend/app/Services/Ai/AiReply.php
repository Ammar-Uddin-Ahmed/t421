<?php

namespace App\Services\Ai;

final class AiReply
{
    public function __construct(
        public readonly string $text,
        public readonly string $stopReason,
        public readonly ?string $model = null,
        public readonly ?int $inputTokens = null,
        public readonly ?int $outputTokens = null,
    ) {}

    /** The model's safety classifiers declined (stop_reason "refusal"); content is not an answer. */
    public function isRefusal(): bool
    {
        return $this->stopReason === 'refusal';
    }

    /** Cut off at max_tokens: an incomplete answer is never shown. */
    public function isTruncated(): bool
    {
        return $this->stopReason === 'max_tokens';
    }

    /** @return array<string, mixed>|null the structured-output JSON, or null when it does not parse */
    public function json(): ?array
    {
        $decoded = json_decode($this->text, true);

        return is_array($decoded) ? $decoded : null;
    }
}
