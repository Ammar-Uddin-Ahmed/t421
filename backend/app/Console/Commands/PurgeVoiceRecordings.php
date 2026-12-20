<?php

namespace App\Console\Commands;

use App\Models\VoiceRecording;
use App\Services\Speech\VoiceRecordingService;
use Illuminate\Console\Command;

/**
 * F-091 retention: runs daily from the scheduler. Recordings past their expiry (lisan.speech.retention_days after
 * upload) are deleted with their audio file. Teacher feedback stays, marked as having lost its audio.
 */
class PurgeVoiceRecordings extends Command
{
    protected $signature = 'lisan:purge-voice-recordings {--dry-run : Report what would be deleted without deleting}';

    protected $description = 'Delete voice recordings that are past their retention period';

    public function handle(VoiceRecordingService $recordings): int
    {
        if ($this->option('dry-run')) {
            $count = VoiceRecording::query()->where('expires_at', '<', now())->count();
            $this->info("Would delete {$count} voice recordings.");

            return self::SUCCESS;
        }

        $count = $recordings->purgeExpired();
        $this->info("Deleted {$count} voice recordings.");

        return self::SUCCESS;
    }
}
