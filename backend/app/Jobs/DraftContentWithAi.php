<?php

namespace App\Jobs;

use App\Models\ContentDraftRequest;
use App\Models\User;
use App\Services\Ai\ContentDrafter;
use App\Services\Ai\StoryIllustrator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Writes one "Draft with AI" request off the web request (ContentDrafter::draft). One attempt only: a retry would call
 * the model again and bill twice; a failure is shown on the request, and the admin can ask again.
 */
class DraftContentWithAi implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Under the queue's retry_after (300 s), above the drafting call's own time limit (240 s). */
    public int $timeout = 280;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ContentDraftRequest $request)
    {
        $this->onQueue(config('lisan.ai.queue'));
    }

    public function handle(ContentDrafter $drafter): void
    {
        $item = $drafter->draft($this->request);

        // A story gets its pictures straight away, so scholars review text and pictures together.
        $illustrator = app(StoryIllustrator::class);
        if ($item !== null && $illustrator->canDraw($item)) {
            $illustrator->start($item, User::query()->findOrFail($item->created_by));
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(ContentDrafter::class)->fail($this->request->refresh(), 'job:failed');
    }
}
