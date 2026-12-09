<?php

namespace App\Console\Commands;

use App\Models\Message;
use App\Models\MessageReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * D-8 retention (interim, pending counsel): runs daily from the scheduler.
 * - Hidden chat messages (soft-deleted by a moderator) are erased for good after lisan.retention.hidden_message_days.
 *   Their reports stay, without the message text (message_id cleared, message_purged_at set).
 * - Closed reports (hidden or dismissed) are deleted after lisan.retention.report_days. Open reports are never
 *   deleted: they wait for a moderator.
 */
class PurgeModerationData extends Command
{
    protected $signature = 'lisan:purge-moderation-data {--dry-run : Report what would be deleted without deleting}';

    protected $description = 'Delete hidden chat messages and closed reports that are past their retention period';

    public function handle(): int
    {
        $messageCutoff = now()->subDays((int) config('lisan.retention.hidden_message_days'));
        $reportCutoff = now()->subDays((int) config('lisan.retention.report_days'));

        $messages = Message::onlyTrashed()->where('deleted_at', '<', $messageCutoff);
        $reports = MessageReport::query()
            ->where('status', '!=', MessageReport::STATUS_PENDING)
            ->where(fn ($q) => $q->where('reviewed_at', '<', $reportCutoff)->orWhere(fn ($w) => $w->whereNull('reviewed_at')->where('created_at', '<', $reportCutoff)));

        $messageCount = (clone $messages)->count();
        $reportCount = (clone $reports)->count();

        if ($this->option('dry-run')) {
            $this->info("Would erase {$messageCount} hidden messages and delete {$reportCount} closed reports.");

            return self::SUCCESS;
        }

        DB::transaction(function () use ($messages, $reports): void {
            $ids = (clone $messages)->pluck('id');
            MessageReport::query()->whereIn('message_id', $ids)->update(['message_purged_at' => now()]);
            Message::onlyTrashed()->whereKey($ids)->forceDelete();
            $reports->delete();
        });

        $this->info("Erased {$messageCount} hidden messages and deleted {$reportCount} closed reports.");

        return self::SUCCESS;
    }
}
