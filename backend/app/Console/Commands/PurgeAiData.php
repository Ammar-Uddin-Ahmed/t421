<?php

namespace App\Console\Commands;

use App\Models\AiConversation;
use App\Models\AiDecisionLog;
use App\Models\AiFlag;
use App\Models\ContentGap;
use App\Services\AiPolicy;
use Illuminate\Console\Command;

/**
 * AI retention (D-7/D-8 pattern, interim, pending counsel; docs/research/43 s4). Runs daily from the scheduler.
 * - Flagged AI text (blocked messages, withheld and reported answers) is erased after
 *   lisan.ai.flagged_message_retention_days; the flag row stays, without text, for the moderation record.
 * - Closed flags are deleted after lisan.retention.report_days, like chat reports. Open flags wait for a moderator.
 * - Decision logs (no text) are deleted after lisan.ai.decision_log_retention_days.
 * - Conversations not used for lisan.ai.conversation_retention_days are deleted.
 * - Gap report rows (unanswered questions, no learner linked) nobody has asked for that long are deleted too.
 */
class PurgeAiData extends Command
{
    protected $signature = 'lisan:purge-ai-data {--dry-run : Report what would be deleted without deleting}';

    protected $description = 'Erase flagged AI text, old AI decision logs, unused AI conversations and old unanswered questions past their retention period';

    public function handle(AiPolicy $policy): int
    {
        $texts = AiFlag::query()->whereNull('text_purged_at')->where('created_at', '<', now()->subDays($policy->flaggedMessageRetentionDays()));
        $flags = AiFlag::query()->where('status', '!=', AiFlag::STATUS_PENDING)->where('updated_at', '<', now()->subDays((int) config('lisan.retention.report_days')));
        $logs = AiDecisionLog::query()->where('created_at', '<', now()->subDays((int) config('lisan.ai.decision_log_retention_days')));
        $conversations = AiConversation::query()->where(fn ($q) => $q->where('last_message_at', '<', now()->subDays((int) config('lisan.ai.conversation_retention_days')))->orWhereNull('last_message_at'))
            ->where('created_at', '<', now()->subDays((int) config('lisan.ai.conversation_retention_days')));

        $gaps = ContentGap::query()->where('last_asked_at', '<', now()->subDays((int) config('lisan.ai.conversation_retention_days')));

        $counts = [(clone $texts)->count(), (clone $flags)->count(), (clone $logs)->count(), (clone $conversations)->count(), (clone $gaps)->count()];
        $summary = "{$counts[0]} flagged texts, {$counts[1]} closed flags, {$counts[2]} decision logs, {$counts[3]} conversations and {$counts[4]} unanswered questions";

        if ($this->option('dry-run')) {
            $this->info("Would erase {$summary}.");

            return self::SUCCESS;
        }

        $texts->update(['text' => null, 'text_purged_at' => now()]);
        $flags->delete();
        $logs->delete();
        $conversations->get()->each->delete();
        $gaps->delete();

        $this->info("Erased {$summary}.");

        return self::SUCCESS;
    }
}
