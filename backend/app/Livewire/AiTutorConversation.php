<?php

namespace App\Livewire;

use App\Models\AiConversation;
use App\Services\Ai\AiTutorService;
use App\Services\Features;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The messages and the reply box of one AI tutor conversation on both websites (F-060, F-037): sending does not reload
 * the page, and while the queued job writes the reply the component polls until it is in.
 *
 * Livewire requests do not pass through the route's middleware, so every request repeats its checks here: the
 * ai_tutor flag, adult accounts only (`adult`, a hard rule), the learner's own conversation, and the `ai` rate limit.
 * Without JavaScript the form still posts to the ai-tutor.send route.
 */
class AiTutorConversation extends Component
{
    public int $conversationId;

    public string $text = '';

    /** Whether a reply was pending on the last render, to scroll to it once it arrives. */
    public bool $waiting = false;

    public function mount(int $conversationId): void
    {
        $this->conversationId = $conversationId;
        $this->conversation();
    }

    public function send(AiTutorService $tutor): void
    {
        $conversation = $this->conversation();
        $this->validate(['text' => ['required', 'string', 'min:2', 'max:2000']]);
        $this->hitRateLimit();

        try {
            $tutor->send($conversation, $this->text);
        } catch (ValidationException $e) {
            $this->addError('text', (string) collect($e->errors())->flatten()->first());

            return;
        }

        $this->reset('text');
        $this->dispatch('ai-tutor-updated');
    }

    /** A topic button under a reply: asks "Tell me about <title>" like a typed message. */
    public function askAbout(string $title, AiTutorService $tutor): void
    {
        $this->text = __('ai.ask_about', ['title' => mb_substr(trim($title), 0, 200)]);
        $this->send($tutor);
    }

    public function render(AiTutorService $tutor): View
    {
        $conversation = $this->conversation();
        $tutor->expireStale($conversation);
        $presented = $tutor->presentConversation($conversation->load('messages'), true);

        if ($this->waiting && ! $presented['waiting']) {
            $this->dispatch('ai-tutor-updated');
        }
        $this->waiting = $presented['waiting'];

        return view('livewire.ai-tutor-conversation', ['conversation' => $presented]);
    }

    private function conversation(): AiConversation
    {
        $user = auth()->user();
        abort_unless(app(Features::class)->enabled('ai_tutor'), 404);
        abort_if($user === null || $user->isMinor(), 403, __('This feature is not available for child accounts.'));

        $conversation = AiConversation::query()->find($this->conversationId);
        abort_unless($conversation !== null && $conversation->user_id === $user->id, 404);

        return $conversation;
    }

    /** The same per-user limits as `throttle:ai` on the send routes (App\Providers\AiServiceProvider). */
    private function hitRateLimit(): void
    {
        $limits = RateLimiter::limiter('ai')(request());

        foreach ($limits as $limit) {
            if (RateLimiter::tooManyAttempts('livewire:'.$limit->key, $limit->maxAttempts)) {
                throw ValidationException::withMessages(['text' => __('ai.errors.rate_limited')]);
            }
        }
        foreach ($limits as $limit) {
            RateLimiter::hit('livewire:'.$limit->key, $limit->decaySeconds);
        }
    }
}
