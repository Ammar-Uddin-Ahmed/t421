<?php

namespace App\Services\Ai;

/** Result of an input or output check (docs/research/43 s3 steps 2 and 5). */
final class ModerationVerdict
{
    public const ALLOW = 'allow';

    /** Stop: refusal, and the item goes to the admin queue. */
    public const BLOCK = 'block';

    /** Self-harm or abuse: a safe reply with help, a human review item, and no model call. */
    public const CRISIS = 'crisis';

    /** A personal ruling (fatwa) request: a scholar answers, not the model (F-061). */
    public const SCHOLAR = 'scholar';

    /** @param  list<string>  $checks  decision codes for the log (no text) */
    public function __construct(
        public readonly string $action,
        public readonly ?string $category = null,
        public readonly string $text = '',
        public readonly bool $personalDataRemoved = false,
        public readonly array $checks = [],
    ) {}

    public function allowed(): bool
    {
        return $this->action === self::ALLOW;
    }
}
