<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ContentDraftRequest;
use App\Models\ContentGap;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The gap report (F-060): questions the AI tutor could not answer from approved content, so the board knows what to add.
 * The tutor records the question after moderation has removed personal data. Rows are grouped by site and wording (case,
 * punctuation and spacing ignored) and carry no learner: only the text, how often it was asked and when.
 */
class ContentGaps
{
    /** Called by the AI tutor when no approved content answers a question. */
    public function record(string $question, ?string $app): void
    {
        $question = trim((string) preg_replace('/\s+/u', ' ', $question));
        $normalised = trim((string) preg_replace(['/[\p{P}\p{S}]+/u', '/\s+/u'], ['', ' '], mb_strtolower($question)));
        if (mb_strlen($normalised) < 3) {
            return;
        }
        $fingerprint = sha1(($app ?? 'both').'|'.$normalised);

        if ($this->countAgain($fingerprint)) {
            return;
        }
        try {
            ContentGap::query()->create([
                'app' => $app,
                'question' => mb_substr($question, 0, 300),
                'fingerprint' => $fingerprint,
                'times_asked' => 1,
                'first_asked_at' => now(),
                'last_asked_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->countAgain($fingerprint); // asked twice at the same moment
        }
    }

    /** The admin asked the AI to draft content for this question. */
    public function markDrafted(ContentGap $gap, ContentDraftRequest $request, User $admin): void
    {
        $gap->forceFill([
            'status' => ContentGap::STATUS_DRAFTED,
            'content_draft_request_id' => $request->id,
            'handled_by' => $admin->id,
            'handled_at' => now(),
        ])->save();
        AuditLog::record($admin, 'content_gap.drafted', $gap, ['content_draft_request_id' => $request->id]);
    }

    /** Not something to add (off-topic, or a question for a scholar rather than content). */
    public function dismiss(ContentGap $gap, User $admin): void
    {
        $gap->forceFill(['status' => ContentGap::STATUS_DISMISSED, 'handled_by' => $admin->id, 'handled_at' => now()])->save();
        AuditLog::record($admin, 'content_gap.dismissed', $gap);
    }

    public function reopen(ContentGap $gap, User $admin): void
    {
        $gap->forceFill(['status' => ContentGap::STATUS_OPEN, 'handled_by' => null, 'handled_at' => null])->save();
        AuditLog::record($admin, 'content_gap.reopened', $gap);
    }

    private function countAgain(string $fingerprint): bool
    {
        return ContentGap::query()->where('fingerprint', $fingerprint)
            ->update(['times_asked' => DB::raw('times_asked + 1'), 'last_asked_at' => now(), 'updated_at' => now()]) > 0;
    }
}
