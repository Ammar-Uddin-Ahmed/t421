<?php

namespace App\Livewire;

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
            $this->conversationId = $user->conversations()->orderByDesc('last_message_at')->value('conversations.id');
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

    /** @return Collection<int, Message> */
    private function messages(?Conversation $conversation): Collection
    {
        if (! $conversation) {
            return collect();
        }

        return $conversation->messages()->with('user')->latest('id')->limit(100)->get()->reverse()->values();
    }

    public function render(): View
    {
        $user = auth()->user();
        $active = $this->activeConversation();

        return view('livewire.chat-room', [
            'conversations' => $user->conversations()->with(['latestMessage.user', 'participants', 'cohort.course.track'])->orderByDesc('last_message_at')->get(),
            'active' => $active,
            'messages' => $this->messages($active),
            'user' => $user,
        ])->title(__('Messages'));
    }
}
