<?php

namespace App\Filament\Tutor\Pages;

use App\Filament\Tutor\TutorScope;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

/**
 * Tutor inbox: cohort group chats and direct threads.
 *
 * Messages are sent through ChatService::send(), which broadcasts App\Events\MessageSent
 * (private channel `conversations.{id}`, event `message.sent`) via Reverb. The page itself
 * refreshes with wire:poll so it keeps working even when Reverb is not running.
 */
class Chat extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.tutor.pages.chat';

    #[Url(as: 'conversation')]
    public ?int $conversationId = null;

    public string $body = '';

    public static function getNavigationLabel(): string
    {
        return __('Chat');
    }

    public function getTitle(): string
    {
        return __('Chat');
    }

    public static function getNavigationBadge(): ?string
    {
        $unread = static::unreadTotal();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function unreadTotal(): int
    {
        $user = auth()->user();

        if (! $user) {
            return 0;
        }

        return $user->conversations()
            ->with('participants')
            ->get()
            ->sum(fn (Conversation $conversation): int => $conversation->unreadCountFor($user));
    }

    public function mount(): void
    {
        $this->ensureCohortConversations();

        if ($this->conversationId && ! $this->findConversation($this->conversationId)) {
            $this->conversationId = null;
        }

        $this->conversationId ??= $this->conversations->first()?->id;

        if ($this->conversationId) {
            $this->markSelectedAsRead();
        }
    }

    /** Make sure every cohort the tutor teaches has its group chat (the tutor is auto-added). */
    protected function ensureCohortConversations(): void
    {
        $user = TutorScope::user();
        $chat = app(ChatService::class);

        $user->taughtCohorts()
            ->with(['course', 'tutor'])
            ->whereDoesntHave('conversation')
            ->get()
            ->each(fn ($cohort) => $chat->cohortConversation($cohort));
    }

    /** @return Collection<int, Conversation> */
    #[Computed]
    public function conversations(): Collection
    {
        return TutorScope::user()->conversations()
            ->with(['participants', 'latestMessage.user', 'cohort.course'])
            ->orderByRaw('last_message_at IS NULL')
            ->orderByDesc('last_message_at')
            ->get();
    }

    #[Computed]
    public function selectedConversation(): ?Conversation
    {
        return $this->conversationId ? $this->findConversation($this->conversationId) : null;
    }

    /** @return Collection<int, Message> */
    #[Computed]
    public function threadMessages(): Collection
    {
        if (! $this->selectedConversation) {
            return new Collection;
        }

        return $this->selectedConversation->messages()
            ->with('user:id,name,role')
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
    }

    public function selectConversation(int $conversationId): void
    {
        if (! $this->findConversation($conversationId)) {
            return;
        }

        $this->conversationId = $conversationId;
        $this->body = '';
        $this->resetComputed();
        $this->markSelectedAsRead();
    }

    public function send(): void
    {
        $this->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $conversation = $this->selectedConversation;

        if (! $conversation) {
            return;
        }

        app(ChatService::class)->send($conversation, TutorScope::user(), $this->body);

        $this->body = '';
        $this->resetComputed();
    }

    /** Called by wire:poll; keeps the open thread marked as read. */
    public function refreshMessages(): void
    {
        $this->resetComputed();

        if ($this->selectedConversation) {
            $this->markSelectedAsRead();
        }
    }

    protected function markSelectedAsRead(): void
    {
        if ($conversation = $this->selectedConversation) {
            app(ChatService::class)->markRead($conversation, TutorScope::user());
            unset($this->conversations);
        }
    }

    protected function findConversation(int $conversationId): ?Conversation
    {
        return TutorScope::user()->conversations()
            ->with(['participants', 'cohort.course'])
            ->whereKey($conversationId)
            ->first();
    }

    protected function resetComputed(): void
    {
        unset($this->conversations, $this->selectedConversation, $this->threadMessages);
    }
}
