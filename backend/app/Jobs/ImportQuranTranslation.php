<?php

namespace App\Jobs;

use App\Models\ContentImport;
use App\Services\QuranTranslationFetcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Fetches a whole Quran translation from QuranEnc and imports it (QuranTranslationFetcher::run). One attempt; the admin
 * can start it again, and a repeat import of the same version replaces the edition.
 */
class ImportQuranTranslation implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Under the queue's retry_after (300 s): 114 surahs, 8 at a time, then the import. */
    public int $timeout = 280;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ContentImport $import) {}

    public function handle(QuranTranslationFetcher $fetcher): void
    {
        $fetcher->run($this->import);
    }

    public function failed(?Throwable $exception): void
    {
        app(QuranTranslationFetcher::class)->fail($this->import->refresh(), 'job:failed');
    }
}
