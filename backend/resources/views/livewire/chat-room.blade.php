<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6"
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
    <div class="grid h-[calc(100vh-9rem)] min-h-[520px] overflow-hidden rounded-3xl border border-line bg-card shadow-[0_6px_22px_rgb(14_94_111/0.09)] md:grid-cols-[330px_1fr]">
        {{-- Conversation list --}}
        <aside class="hidden flex-col border-e border-line md:flex">
            <div class="border-b border-line p-4"><h1 class="text-[20px] font-semibold">{{ __('Messages') }}</h1></div>
            <ul class="flex-1 overflow-y-auto">
                @forelse ($conversations as $conversation)
                    @php($unread = $conversation->id === $active?->id ? 0 : $conversation->unreadCountFor($user))
                    <li>
                        <button wire:click="select({{ $conversation->id }})" @if ($conversation->id === $active?->id) aria-current="true" @endif @class(['flex min-h-[60px] w-full items-start gap-3 px-4 py-3 text-start text-ink hover:bg-sunk focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal', 'bg-teal-t' => $conversation->id === $active?->id])>
                            <x-ui.icon-tile :icon="$conversation->type === 'direct' ? 'chat' : 'group'" :tone="$conversation->type === 'direct' ? 'teal' : 'gold'" />
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="truncate text-[14.5px] font-semibold">{{ $conversation->displayTitle($user) }}</span>
                                    @if ($unread)<x-ui.chip tone="on" class="!min-h-[22px] !px-2 !text-[12px]"><span class="sr-only">{{ __('Unread') }}</span>{{ $unread }}</x-ui.chip>@endif
                                </span>
                                <span class="block truncate text-[13px] text-ink2">{{ $conversation->latestMessage?->body ?? __('No messages yet') }}</span>
                            </span>
                        </button>
                    </li>
                @empty
                    <li class="p-6 text-center text-[14px] text-ink2">{{ __('Your cohort chat appears here after you enroll.') }}</li>
                @endforelse
            </ul>
        </aside>

        {{-- Thread --}}
        <section class="flex min-h-0 flex-col" wire:poll.5s>
            @if ($active)
                <header class="flex items-center gap-3 border-b border-line px-5 py-3">
                    <x-ui.icon-tile :icon="$active->type === 'direct' ? 'chat' : 'group'" :tone="$active->type === 'direct' ? 'teal' : 'gold'" />
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $active->displayTitle($user) }}</p>
                        <p class="truncate text-[13px] text-ink2">
                            @if ($active->type === 'cohort')
                                {{ trans_choice(':count member|:count members', $active->participants->count()) }}
                            @else
                                {{ __('Private conversation with your tutor') }}
                            @endif
                        </p>
                    </div>
                    <label class="ms-auto md:hidden">
                        <span class="sr-only">{{ __('Switch conversation') }}</span>
                        <select class="min-h-[44px] max-w-[160px] rounded-xl border-0 bg-card px-3 text-[14px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal" onchange="Livewire.find('{{ $this->getId() }}').select(parseInt(this.value))">
                            @foreach ($conversations as $conversation)
                                <option value="{{ $conversation->id }}" @selected($conversation->id === $active->id)>{{ $conversation->displayTitle($user) }}</option>
                            @endforeach
                        </select>
                    </label>
                </header>

                <div x-ref="list" class="flex flex-1 flex-col gap-3 overflow-y-auto bg-paper px-5 py-4">
                    @forelse ($messages as $message)
                        @php($mine = $message->user_id === $user->id)
                        @php($isTutor = $message->user->role === \App\Enums\UserRole::Tutor)
                        <div @class(['flex flex-col gap-1', 'items-end' => $mine, 'items-start' => ! $mine]) wire:key="m-{{ $message->id }}">
                            @unless ($mine)
                                <p class="flex items-center gap-1.5 text-[13px] font-semibold {{ $isTutor ? 'text-teal-x' : 'text-ink2' }}">
                                    {{ $message->user->name }}
                                    @if ($isTutor)<x-ui.chip tone="teal" class="!min-h-[20px] !px-2 !text-[11px]">{{ __('Tutor') }}</x-ui.chip>@endif
                                </p>
                            @endunless
                            <x-ui.chat-bubble :from="$mine ? 'out' : 'in'"><span class="whitespace-pre-line" dir="auto">{{ $message->body }}</span></x-ui.chat-bubble>
                            <p class="text-[12px] tabular-nums text-ink2">{{ $message->created_at->timezone($user->timezone)->format('H:i') }}</p>
                        </div>
                    @empty
                        <p class="py-10 text-center text-[14px] text-ink2">{{ __('Say salam 👋 — start the conversation.') }}</p>
                    @endforelse
                </div>

                <form wire:submit="send" class="flex items-end gap-2 border-t border-line p-3">
                    <label class="min-w-0 flex-1">
                        <span class="sr-only">{{ __('Write a message…') }}</span>
                        <textarea wire:model="body" rows="1" dir="auto" placeholder="{{ __('Write a message…') }}" class="block max-h-32 min-h-[48px] w-full resize-none rounded-3xl border-0 bg-card px-4 py-3 text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] placeholder:text-ink2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal" @keydown.enter.prevent="if (!$event.shiftKey) $wire.send()"></textarea>
                    </label>
                    <button type="submit" class="inline-flex h-12 w-12 shrink-0 cursor-pointer items-center justify-center rounded-[14px] bg-gold text-brand-900 shadow-[0_3px_0_var(--gold-d)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper" aria-label="{{ __('Send') }}"><x-ui.icon name="send" class="h-5 w-5 rtl:-scale-x-100" /></button>
                </form>
                @error('body')<p class="flex items-center gap-1.5 px-4 pb-2 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="h-4 w-4" />{{ $message }}</p>@enderror
            @else
                <div class="flex flex-1 flex-col items-center justify-center p-10 text-center">
                    <x-ui.icon name="chat" class="h-10 w-10 text-ink2" />
                    <p class="mt-3 font-semibold">{{ __('No conversations yet') }}</p>
                    <p class="mt-1 text-[14px] text-ink2">{{ __('Enroll in a course to join your cohort chat and message your tutor.') }}</p>
                </div>
            @endif
        </section>
    </div>
</div>
