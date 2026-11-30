<div class="mx-auto max-w-7xl px-4 py-6 sm:px-6"
     x-data="{
        channel: null,
        subscribe(id) {
            if (!window.Echo || !id) return;
            if (this.channel) window.Echo.leave(this.channel);
            this.channel = 'conversations.' + id;
            try { window.Echo.private(this.channel).listen('.message.sent', () => $wire.$refresh()); } catch (e) {}
        },
        scroll() { this.$nextTick(() => { const el = this.$refs.list; if (el) el.scrollTop = el.scrollHeight; }); }
     }"
     x-init="subscribe({{ $active?->id ?? 'null' }}); scroll()"
     @conversation-changed.window="subscribe($event.detail.id); scroll()"
     @message-sent.window="scroll()">
    <div class="card grid h-[calc(100vh-9rem)] min-h-[520px] overflow-hidden md:grid-cols-[320px_1fr]">
        {{-- Conversation list --}}
        <aside class="hidden flex-col border-e border-sand-200 md:flex">
            <div class="border-b border-sand-200 p-4"><h1 class="text-lg font-bold">{{ __('Messages') }}</h1></div>
            <ul class="flex-1 overflow-y-auto">
                @forelse ($conversations as $conversation)
                    @php($unread = $conversation->id === $active?->id ? 0 : $conversation->unreadCountFor($user))
                    <li>
                        <button wire:click="select({{ $conversation->id }})" @class(['flex w-full items-start gap-3 px-4 py-3 text-start hover:bg-sand-50', 'bg-brand-50' => $conversation->id === $active?->id])>
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $conversation->type === 'direct' ? 'bg-brand-700' : 'bg-gold-500' }} text-white"><x-lisan-icon :name="$conversation->type === 'direct' ? 'chat' : 'users'" class="h-4 w-4" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="truncate text-sm font-semibold">{{ $conversation->displayTitle($user) }}</span>
                                    @if ($unread)<span class="pill bg-brand-700 text-white">{{ $unread }}</span>@endif
                                </span>
                                <span class="block truncate text-xs text-muted">{{ $conversation->latestMessage?->body ?? __('No messages yet') }}</span>
                            </span>
                        </button>
                    </li>
                @empty
                    <li class="p-6 text-center text-sm text-muted">{{ __('Your cohort chat appears here after you enroll.') }}</li>
                @endforelse
            </ul>
        </aside>

        {{-- Thread --}}
        <section class="flex min-h-0 flex-col" wire:poll.5s>
            @if ($active)
                <header class="flex items-center gap-3 border-b border-sand-200 px-5 py-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full {{ $active->type === 'direct' ? 'bg-brand-700' : 'bg-gold-500' }} text-white"><x-lisan-icon :name="$active->type === 'direct' ? 'chat' : 'users'" class="h-4 w-4" /></span>
                    <div class="min-w-0">
                        <p class="truncate font-bold">{{ $active->displayTitle($user) }}</p>
                        <p class="truncate text-xs text-muted">
                            @if ($active->type === 'cohort')
                                {{ trans_choice(':count member|:count members', $active->participants->count()) }}
                            @else
                                {{ __('Private conversation with your tutor') }}
                            @endif
                        </p>
                    </div>
                    <select class="input ms-auto w-auto py-1.5 md:hidden" onchange="Livewire.find('{{ $this->getId() }}').select(parseInt(this.value))">
                        @foreach ($conversations as $conversation)
                            <option value="{{ $conversation->id }}" @selected($conversation->id === $active->id)>{{ $conversation->displayTitle($user) }}</option>
                        @endforeach
                    </select>
                </header>

                <div x-ref="list" class="flex-1 space-y-3 overflow-y-auto bg-sand-50/60 px-5 py-4">
                    @forelse ($messages as $message)
                        @php($mine = $message->user_id === $user->id)
                        @php($isTutor = $message->user->role === \App\Enums\UserRole::Tutor)
                        <div @class(['flex', 'justify-end' => $mine, 'justify-start' => ! $mine]) wire:key="m-{{ $message->id }}">
                            <div @class(['max-w-[80%] rounded-2xl px-4 py-2.5 shadow-sm', 'bg-brand-700 text-white rounded-ee-md' => $mine, 'bg-white border border-sand-200 rounded-es-md' => ! $mine])>
                                @unless ($mine)
                                    <p class="mb-0.5 flex items-center gap-1.5 text-xs font-semibold {{ $isTutor ? 'text-brand-700' : 'text-muted' }}">
                                        {{ $message->user->name }}
                                        @if ($isTutor)<span class="pill bg-brand-100 px-1.5 py-0 text-[10px] text-brand-700">{{ __('Tutor') }}</span>@endif
                                    </p>
                                @endunless
                                <p class="whitespace-pre-line text-sm" dir="auto">{{ $message->body }}</p>
                                <p @class(['mt-1 text-[10px]', 'text-white/70' => $mine, 'text-muted' => ! $mine])>{{ $message->created_at->timezone($user->timezone)->format('H:i') }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-10 text-center text-sm text-muted">{{ __('Say salam 👋 — start the conversation.') }}</p>
                    @endforelse
                </div>

                <form wire:submit="send" class="flex items-end gap-2 border-t border-sand-200 p-3">
                    <textarea wire:model="body" rows="1" dir="auto" placeholder="{{ __('Write a message…') }}" class="input max-h-32 resize-none" @keydown.enter.prevent="if (!$event.shiftKey) $wire.send()"></textarea>
                    <button class="btn btn-primary h-11 w-11 shrink-0 px-0" aria-label="{{ __('Send') }}"><x-lisan-icon name="send" class="h-4 w-4" /></button>
                </form>
                @error('body')<p class="px-4 pb-2 text-xs text-danger">{{ $message }}</p>@enderror
            @else
                <div class="flex flex-1 flex-col items-center justify-center p-10 text-center">
                    <x-lisan-icon name="chat" class="h-10 w-10 text-muted" />
                    <p class="mt-3 font-semibold">{{ __('No conversations yet') }}</p>
                    <p class="mt-1 text-sm text-muted">{{ __('Enroll in a course to join your cohort chat and message your tutor.') }}</p>
                </div>
            @endif
        </section>
    </div>
</div>
