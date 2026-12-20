<?php

namespace App\Services\Ai;

/**
 * One Messages API call. The system prompt is fixed in code (cacheable); everything that varies goes in $messages.
 */
final class AiRequest
{
    public const PURPOSE_TUTOR = 'tutor';

    public const PURPOSE_ROLEPLAY = 'roleplay';

    public const PURPOSE_MODERATION = 'moderation';

    /** "Draft with AI" (F-063): a first draft of religious content from approved texts, for scholar review. */
    public const PURPOSE_DRAFTING = 'drafting';

    /** The picture of one story scene, as SVG (StoryIllustrator). */
    public const PURPOSE_ILLUSTRATION = 'illustration';

    /**
     * @param  list<array{role: 'user'|'assistant', content: string}>  $messages
     * @param  array<string, mixed>|null  $schema  JSON schema for structured output (output_config.format)
     */
    public function __construct(
        public readonly string $purpose,
        public readonly string $system,
        public readonly array $messages,
        public readonly ?array $schema = null,
    ) {}
}
