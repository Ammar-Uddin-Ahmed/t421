<?php

namespace App\Jobs;

use App\Models\ContentImport;
use App\Services\HadithImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Runs one hadith file import off the web request (HadithImporter::run). One attempt: hadith already imported are
 * skipped on a second upload, so the admin can simply upload the file again after a failure.
 */
class ImportHadith implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Under the queue's retry_after (300 s); a full file of HadithImporter::MAX_ROWS rows takes well under a minute. */
    public int $timeout = 280;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ContentImport $import) {}

    public function handle(HadithImporter $importer): void
    {
        $importer->run($this->import);
    }

    public function failed(?Throwable $exception): void
    {
        app(HadithImporter::class)->fail($this->import->refresh(), 'job:failed');
    }
}
