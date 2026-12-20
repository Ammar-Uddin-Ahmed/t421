<?php

namespace App\Services;

/**
 * D-7 (accepted, pending counsel): AI policy values are settings, not hard-coded. They take effect only when the AI
 * service is built (Wave 4) and its gate in docs/research/43 s6 is met; until then every child account is refused by
 * the `adult` middleware whatever these values say.
 */
class AiPolicy
{
    /** Under-13s never use AI in v1: a lower setting is raised to this floor. */
    public const AGE_FLOOR = 13;

    public function minimumAge(): int
    {
        return max(self::AGE_FLOOR, (int) config('lisan.ai.minimum_age'));
    }

    /** @return array<string, float> pass mark per test suite (file 43 s5), as a share between 0 and 1 */
    public function passMarks(): array
    {
        return array_map(fn ($mark): float => (float) $mark, (array) config('lisan.ai.pass_marks'));
    }

    public function flaggedMessageRetentionDays(): int
    {
        return (int) config('lisan.ai.flagged_message_retention_days');
    }
}
