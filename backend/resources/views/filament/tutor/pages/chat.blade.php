<x-filament-panels::page>
    @php
        $me = auth()->user();
        $tz = $me->timezone ?: config('app.timezone');
        $selected = $this->selectedConversation;
        $messages = $this->threadMessages;
    @endphp

    <style>
        .lc-wrap { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; min-height: 65vh; }
        @media (min-width: 1024px) { .lc-wrap { grid-template-columns: 300px minmax(0, 1fr); } }
        .lc-card { background: #fff; border: 1px solid rgba(0, 0, 0, .08); border-radius: .75rem; overflow: hidden; display: flex; flex-direction: column; }
        .dark .lc-card { background: var(--gray-900); border-color: rgba(255, 255, 255, .1); }
        .lc-list { max-height: 70vh; overflow-y: auto; }
        .lc-item { display: flex; gap: .75rem; width: 100%; padding: .75rem 1rem; text-align: start; border-bottom: 1px solid rgba(0, 0, 0, .05); cursor: pointer; background: transparent; }
        .dark .lc-item { border-color: rgba(255, 255, 255, .06); }
        .lc-item:hover { background: var(--gray-50); }
        .dark .lc-item:hover { background: rgba(255, 255, 255, .04); }
        .lc-item.is-active { background: var(--primary-50); box-shadow: inset 3px 0 0 var(--primary-600); }
        [dir="rtl"] .lc-item.is-active { box-shadow: inset -3px 0 0 var(--primary-600); }
        .dark .lc-item.is-active { background: rgba(255, 255, 255, .06); }
        .lc-avatar { flex: none; width: 2.25rem; height: 2.25rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center; font-size: .75rem; font-weight: 600; color: #fff; background: var(--primary-600); }
        .lc-avatar.is-group { background: #0B2733; }
        .lc-meta { min-width: 0; flex: 1; }
        .lc-title { display: flex; justify-content: space-between; gap: .5rem; font-weight: 600; font-size: .875rem; color: var(--gray-950); }
        .dark .lc-title { color: #fff; }
        .lc-title span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .lc-preview { font-size: .8125rem; color: var(--gray-500); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .lc-badge { flex: none; min-width: 1.25rem; padding: 0 .375rem; border-radius: 9999px; background: var(--danger-600); color: #fff; font-size: .75rem; font-weight: 600; text-align: center; line-height: 1.25rem; }
        .lc-time { flex: none; font-size: .75rem; font-weight: 400; color: var(--gray-400); }
        .lc-head { padding: .875rem 1rem; border-bottom: 1px solid rgba(0, 0, 0, .06); }
        .dark .lc-head { border-color: rgba(255, 255, 255, .08); }
        .lc-head h2 { font-weight: 600; color: var(--gray-950); }
        .dark .lc-head h2 { color: #fff; }
        .lc-head p { font-size: .8125rem; color: var(--gray-500); }
        .lc-thread { flex: 1; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: .75rem; max-height: 58vh; min-height: 40vh; background: var(--gray-50); }
        .dark .lc-thread { background: rgba(0, 0, 0, .2); }
        .lc-row { display: flex; justify-content: flex-start; }
        .lc-row.is-mine { justify-content: flex-end; }
        .lc-bubble { max-width: min(36rem, 80%); padding: .5rem .75rem; border-radius: .875rem; background: #fff; color: var(--gray-900); border: 1px solid rgba(0, 0, 0, .06); border-start-start-radius: .25rem; unicode-bidi: plaintext; }
        .dark .lc-bubble { background: var(--gray-800); color: var(--gray-100); border-color: transparent; }
        .lc-row.is-mine .lc-bubble { background: var(--primary-600); color: #fff; border-color: transparent; border-start-start-radius: .875rem; border-start-end-radius: .25rem; }
        .lc-sender { display: flex; gap: .5rem; align-items: baseline; font-size: .75rem; font-weight: 600; margin-bottom: .125rem; opacity: .85; }
        .lc-sender time { font-weight: 400; opacity: .8; }
        .lc-text { white-space: pre-line; word-break: break-word; font-size: .9rem; line-height: 1.6; }
        .lc-text:lang(ar), [dir="rtl"] .lc-text { line-height: 1.8; }
        .lc-composer { display: flex; gap: .5rem; align-items: flex-end; padding: .75rem; border-top: 1px solid rgba(0, 0, 0, .06); }
        .dark .lc-composer { border-color: rgba(255, 255, 255, .08); }
        .lc-composer textarea { flex: 1; resize: none; border-radius: .5rem; border: 1px solid var(--gray-300); padding: .5rem .75rem; font-size: .9rem; background: transparent; color: inherit; unicode-bidi: plaintext; }
        .lc-composer textarea:focus { outline: 2px solid var(--primary-600); outline-offset: -1px; border-color: transparent; }
        .lc-empty { padding: 2rem 1rem; text-align: center; color: var(--gray-500); font-size: .875rem; }
        .lc-error { color: var(--danger-600); font-size: .8125rem; padding: 0 .75rem .5rem; }
    </style>

    <div class="lc-wrap" wire:poll.5s="refreshMessages">
        {{-- Conversation list --}}
        <aside class="lc-card" aria-label="{{ __('Conversations') }}">
            <div class="lc-head">
                <h2>{{ __('Conversations') }}</h2>
            </div>
            <div class="lc-list">
                @forelse ($this->conversations as $conversation)
                    @php
                        $unread = $conversation->id === $this->conversationId ? 0 : $conversation->unreadCountFor($me);
                        $isGroup = $conversation->type === 'cohort';
                        $title = $conversation->displayTitle($me);
                        $latest = $conversation->latestMessage;
                    @endphp
                    <button
                        type="button"
                        wire:key="conversation-{{ $conversation->id }}"
                        wire:click="selectConversation({{ $conversation->id }})"
                        @class(['lc-item', 'is-active' => $conversation->id === $this->conversationId])
                    >
                        <span @class(['lc-avatar', 'is-group' => $isGroup])>
                            @if ($isGroup)
                                <x-filament::icon icon="heroicon-o-user-group" style="width: 1.1rem; height: 1.1rem;" />
                            @else
                                {{ collect(explode(' ', $title))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                            @endif
                        </span>
                        <span class="lc-meta">
                            <span class="lc-title">
                                <span><bdi>{{ $title }}</bdi></span>
                                @if ($latest)
                                    <span class="lc-time">{{ $latest->created_at->timezone($tz)->isToday() ? $latest->created_at->timezone($tz)->format('H:i') : $latest->created_at->timezone($tz)->format('M j') }}</span>
                                @endif
                            </span>
                            <span style="display: flex; gap: .5rem; align-items: center;">
                                <span class="lc-preview" style="flex: 1;">
                                    @if ($latest)
                                        <bdi>{{ $latest->user_id === $me->id ? __('You') : $latest->user?->name }}:</bdi>
                                        <bdi>{{ \Illuminate\Support\Str::limit($latest->body, 60) }}</bdi>
                                    @else
                                        {{ $isGroup ? __('Cohort group chat') : __('No messages yet') }}
                                    @endif
                                </span>
                                @if ($unread > 0)
                                    <span class="lc-badge" aria-label="{{ __(':count unread', ['count' => $unread]) }}">{{ $unread }}</span>
                                @endif
                            </span>
                        </span>
                    </button>
                @empty
                    <div class="lc-empty">{{ __('No conversations yet. Group chats appear here once you are assigned to a cohort.') }}</div>
                @endforelse
            </div>
        </aside>

        {{-- Message pane --}}
        <section class="lc-card" aria-live="polite">
            @if ($selected)
                <div class="lc-head">
                    <h2><bdi>{{ $selected->displayTitle($me) }}</bdi></h2>
                    <p>
                        @if ($selected->type === 'cohort')
                            {{ __('Group chat') }} · {{ trans_choice(':count participant|:count participants', $selected->participants->count(), ['count' => $selected->participants->count()]) }}
                        @else
                            {{ __('Direct message') }}
                        @endif
                    </p>
                </div>

                <div
                    class="lc-thread"
                    wire:key="thread-{{ $selected->id }}-{{ $messages->last()?->id ?? 0 }}"
                    x-data
                    x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                >
                    @forelse ($messages as $message)
                        @php $mine = $message->user_id === $me->id; @endphp
                        <div wire:key="message-{{ $message->id }}" @class(['lc-row', 'is-mine' => $mine])>
                            <div class="lc-bubble">
                                <div class="lc-sender">
                                    <bdi>{{ $mine ? __('You') : ($message->user?->name ?? __('Deleted user')) }}</bdi>
                                    <time datetime="{{ $message->created_at->toIso8601String() }}">
                                        {{ $message->created_at->timezone($tz)->isToday() ? $message->created_at->timezone($tz)->format('H:i') : $message->created_at->timezone($tz)->format('M j, H:i') }}
                                    </time>
                                </div>
                                <div class="lc-text" dir="auto">{{ $message->body }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="lc-empty">{{ __('No messages yet. Say hello!') }}</div>
                    @endforelse
                </div>

                <form wire:submit="send">
                    <div class="lc-composer">
                        <textarea
                            wire:model="body"
                            rows="2"
                            dir="auto"
                            maxlength="2000"
                            placeholder="{{ __('Write a message…') }}"
                            aria-label="{{ __('Message') }}"
                            x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.send() }"
                        ></textarea>
                        <x-filament::button type="submit" icon="heroicon-o-paper-airplane" wire:loading.attr="disabled" wire:target="send">
                            {{ __('Send') }}
                        </x-filament::button>
                    </div>
                    @error('body')
                        <div class="lc-error">{{ $message }}</div>
                    @enderror
                </form>
            @else
                <div class="lc-empty" style="margin: auto;">{{ __('Select a conversation to start chatting.') }}</div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
