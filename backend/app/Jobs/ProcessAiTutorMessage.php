<?php

namespace App\Jobs;

use App\Models\AiMessage;
use App\Services\Ai\AiTutorService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Runs the AI tutor pipeline for one learner message off the web request (AiTutorService::process): input checks,
 * retrieval, the model call and output checks can take up to three API calls. The payload is encrypted because it
 * carries the learner's raw text, which is needed for the input checks and, if the message is blocked, for its flag.
 *
 * One attempt only: a retry would call the model again and bill twice. If the attempt fails, the pending reply becomes
 * the fixed "unavailable" refusal (failed()).
 */
class ProcessAiTutorMessage implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    /** The learner deleted the conversation before the job ran: nothing to do. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public AiMessage $learnerMessage, public AiMessage $reply, public string $text)
    {
        $this->timeout = 3 * (int) config('lisan.ai.timeout_seconds', 60) + 30;
        $this->onQueue(config('lisan.ai.queue'));
    }

    public function handle(AiTutorService $tutor): void
    {
        $tutor->process($this->learnerMessage, $this->reply, $this->text);
    }

    public function failed(?Throwable $exception): void
    {
        app(AiTutorService::class)->fail($this->learnerMessage, $this->reply, 'job:failed');
    }
}
