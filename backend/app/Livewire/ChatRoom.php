<?php

namespace App\Livewire;

use App\Enums\ReportReason;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Learner chat: cohort group chats + private threads with tutors.
 * Real-time via Reverb (Echo) with a polling fallback so it always works in demos.
 */
#[Layout('components.layouts.learner')]
class ChatRoom extends Component
{
    public ?int $conversationId = null;

    #[Validate('required|string|max:4000')]
    public string $body = '';

    public function mount(?Conversation $conversation = null): void
    {
        $user = auth()->user();

        if ($conversation?->exists) {
            abort_unless($conversation->hasParticipant($user) || $user->isAdmin(), 403);
            $this->conversationId = $conversation->id;
        } else {
            $this->conversationId = $user->conversations()->orderByDesc('last_message_at')->orderByDesc('conversations.id')->value('conversations.id');
        }

        $this->markRead();
    }

    public function select(int $conversationId): void
    {
        abort_unless(auth()->user()->conversations()->whereKey($conversationId)->exists(), 403);
        $this->conversationId = $conversationId;
        $this->markRead();
        $this->dispatch('conversation-changed', id: $conversationId);
    }

    public function send(ChatService $chat): void
    {
        $this->validate();
        $conversation = $this->activeConversation();
        abort_unless($conversation && $conversation->hasParticipant(auth()->user()), 403);

        $chat->send($conversation, auth()->user(), $this->body);
        $this->reset('body');
        $this->dispatch('message-sent');
    }

    /** Report a message in the open conversation (F-101). Reviewed in Admin > Safety > Reported messages. */
    public function report(int $messageId, string $reason, ChatService $chat): void
    {
        $message = Message::query()->where('conversation_id', $this->conversationId)->findOrFail($messageId);
        abort_unless($message->conversation->hasParticipant(auth()->user()), 403);

        $chat->report($message, auth()->user(), ReportReason::from($reason), null);
        session()->flash('chat-status', __('Thank you. A moderator will review this message.'));
    }

    /** Block a member of the open conversation: their messages disappear for you and direct messages stop both ways. */
    public function block(int $userId, ChatService $chat): void
    {
        $conversation = $this->activeConversation();
        $other = $conversation?->participants->firstWhere('id', $userId);
        abort_unless($other && $conversation->hasParticipant(auth()->user()), 404);

        $chat->block(auth()->user(), $other);
        session()->flash('chat-status', __('Blocked. You will not see their messages, and neither of you can message the other directly.'));
    }

    public function unblock(int $userId, ChatService $chat): void
    {
        $other = $this->activeConversation()?->participants->firstWhere('id', $userId);
        abort_unless($other, 404);

        $chat->unblock(auth()->user(), $other);
    }

    #[On('echo-message')]
    public function refreshMessages(): void
    {
        $this->markRead();
    }

    public function activeConversation(): ?Conversation
    {
        return $this->conversationId
            ? Conversation::with(['participants', 'cohort.course.track'])->find($this->conversationId)
            : null;
    }

    private function markRead(): void
    {
        if ($conversation = $this->activeConversation()) {
            app(ChatService::class)->markRead($conversation, auth()->user());
        }
    }

    /**
     * The open conversation's latest messages. Never name this messages(): Livewire validation calls a component's
     * messages() for custom validation messages, so a private one broke every update of the #[Validate] body.
     *
     * @return Collection<int, Message>
     */
    private function conversationMessages(?Conversation $conversation): Collection
    {
        if (! $conversation) {
            return collect();
        }

        return $conversation->messages()
            ->with('user')
            ->whereNotIn('user_id', app(ChatService::class)->blockedIds(auth()->user()))
            ->latest('id')->limit(100)->get()->reverse()->values();
    }

    public function render(): View
    {
        $user = auth()->user();
        $active = $this->activeConversation();

        return view('livewire.chat-room', [
            'conversations' => $user->conversations()->with(['latestMessage.user', 'participants', 'cohort.course.track'])->orderByDesc('last_message_at')->get(),
            'active' => $active,
            'messages' => $this->conversationMessages($active),
            'user' => $user,
            'blockedIds' => app(ChatService::class)->blockedIds($user),
        ])->title(__('Messages'));
    }
}
