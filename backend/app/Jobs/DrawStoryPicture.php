<?php

namespace App\Jobs;

use App\Models\ContentItem;
use App\Services\Ai\StoryIllustrator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Draws the picture of one scene, then queues the next (StoryIllustrator). One attempt: a retry would bill twice. */
class DrawStoryPicture implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Under the queue's retry_after (300 s), above two calls of the illustration time limit (130 s). */
    public int $timeout = 280;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ContentItem $item, public string $run)
    {
        $this->onQueue(config('lisan.ai.queue'));
    }

    public function handle(StoryIllustrator $illustrator): void
    {
        $illustrator->drawNext($this->item, $this->run);
    }

    public function failed(?Throwable $exception): void
    {
        app(StoryIllustrator::class)->fail($this->item, $this->run);
    }
}
