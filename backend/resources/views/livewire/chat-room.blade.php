<div class="mx-auto max-w-[1240px] px-4 pb-10 pt-8 sm:px-8"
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
    {{-- Messages (design v5): ornament title row, then a two-pane card: conversations on the start side, the thread on a
         warm paper ground with a pill composer. Livewire and Echo behaviour unchanged. --}}
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-[32px] font-semibold leading-tight tracking-[-0.025em]">{{ __('Messages') }}</h1>
            <p class="ornament ornament-start mt-2" aria-hidden="true"></p>
        </div>
    </div>

    <div class="card-lift grid h-[calc(100vh-14rem)] min-h-[540px] overflow-hidden rounded-[32px] md:grid-cols-[340px_1fr]">
        {{-- Conversation list --}}
        <aside class="hidden flex-col border-e border-line bg-card md:flex" aria-label="{{ __('Messages') }}">
            <ul class="flex-1 space-y-1 overflow-y-auto p-3">
                @forelse ($conversations as $conversation)
                    @php($isActive = $conversation->id === $active?->id)
                    @php($unread = $isActive ? 0 : $conversation->unreadCountFor($user))
                    <li>
                        <button wire:click="select({{ $conversation->id }})" @if ($isActive) aria-current="true" @endif @class(['relative flex min-h-[64px] w-full items-start gap-3 rounded-2xl px-3 py-3 text-start text-ink hover:bg-sunk focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--accent)]', 'wash-gold frame-gold' => $isActive])>
                            <x-ui.icon-tile :icon="$conversation->type === 'direct' ? 'chat' : 'group'" :tone="$conversation->type === 'direct' ? 'teal' : 'gold'" />
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="truncate text-[14.5px] font-semibold">{{ $conversation->displayTitle($user) }}</span>
                                    @if ($unread)<x-ui.chip tone="on" class="!min-h-[22px] !px-2 !text-[12px]"><span class="sr-only">{{ __('Unread') }}</span>{{ $unread }}</x-ui.chip>@endif
                                </span>
                                <span class="block truncate text-[13px] text-ink2">{{ in_array($conversation->latestMessage?->user_id, $blockedIds, true) ? __('Message hidden') : ($conversation->latestMessage?->body ?? __('No messages yet')) }}</span>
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
                <header class="flex items-center gap-3 border-b border-line bg-card px-5 py-4">
                    <x-ui.icon-tile :icon="$active->type === 'direct' ? 'chat' : 'group'" :tone="$active->type === 'direct' ? 'teal' : 'gold'" />
                    <div class="min-w-0">
                        <p class="truncate text-[16px] font-semibold">{{ $active->displayTitle($user) }}</p>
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
                        <select class="min-h-[44px] max-w-[160px] rounded-full border-0 bg-card px-3 text-[14px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]" onchange="Livewire.find('{{ $this->getId() }}').select(parseInt(this.value))">
                            @foreach ($conversations as $conversation)
                                <option value="{{ $conversation->id }}" @selected($conversation->id === $active->id)>{{ $conversation->displayTitle($user) }}</option>
                            @endforeach
                        </select>
                    </label>
                </header>

                @if (session('chat-status'))
                    <p class="border-b border-line bg-ok-t px-5 py-2.5 text-[14px] font-medium text-ok" role="status">{{ session('chat-status') }}</p>
                @endif
                <div x-ref="list" class="relative flex flex-1 flex-col gap-4 overflow-y-auto bg-paper px-5 py-6 sm:px-8">
                    @forelse ($messages as $message)
                        @php($mine = $message->user_id === $user->id)
                        @php($isTutor = $message->user->role === \App\Enums\UserRole::Tutor)
                        <div @class(['flex max-w-[78%] items-end gap-2.5', 'self-end flex-row-reverse' => $mine, 'self-start' => ! $mine]) wire:key="m-{{ $message->id }}">
                            @unless ($mine)
                                <x-ui.avatar :initials="$message->user->initials()" size="s" class="{{ $isTutor ? 'shadow-[0_0_0_2px_var(--gold)]' : '' }}" />
                            @endunless
                            <div @class(['flex min-w-0 flex-col gap-1', 'items-end' => $mine, 'items-start' => ! $mine])>
                                @unless ($mine)
                                    <p class="flex items-center gap-1.5 text-[13px] font-semibold {{ $isTutor ? 'text-[var(--accent-ink)]' : 'text-ink2' }}">
                                        {{ $message->user->name }}
                                        @if ($isTutor)<x-ui.chip tone="gold" class="!min-h-[20px] !px-2 !text-[11px]">{{ __('Tutor') }}</x-ui.chip>@endif
                                    </p>
                                @endunless
                                <div @class(['px-4 py-3 text-[15px] leading-relaxed', 'rounded-[22px] rounded-ee-[6px] bg-[var(--accent)] text-white' => $mine, 'rounded-[22px] rounded-es-[6px] border border-line bg-card text-ink shadow-[0_8px_20px_-16px_rgb(18_48_42/0.4)]' => ! $mine])><span class="whitespace-pre-line" dir="auto">{{ $message->body }}</span></div>
                                <div class="flex items-center gap-2">
                                    <p class="text-[12px] tabular-nums text-ink2">{{ $message->created_at->timezone($user->timezone)->format('H:i') }}</p>
                                    @unless ($mine)
                                        {{-- F-101: report a message; reviewed by a moderator --}}
                                        <details class="relative text-[12px]">
                                            <summary class="inline-flex min-h-[32px] cursor-pointer list-none items-center rounded-full px-2 font-semibold text-ink2 hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">{{ __('Report') }}</summary>
                                            <div class="absolute start-0 z-10 mt-1 flex w-60 flex-col rounded-2xl border border-line bg-card p-1 shadow-lg" role="menu">
                                                @foreach (\App\Enums\ReportReason::cases() as $reason)
                                                    <button type="button" role="menuitem" wire:click="report({{ $message->id }}, '{{ $reason->value }}')" class="min-h-[40px] rounded-xl px-3 text-start text-[13.5px] hover:bg-sunk">{{ $reason->getLabel() }}</button>
                                                @endforeach
                                                <button type="button" role="menuitem" wire:click="block({{ $message->user_id }})" wire:confirm="{{ __('Block this person? You will not see their messages.') }}" class="min-h-[40px] rounded-xl px-3 text-start text-[13.5px] font-semibold text-bad hover:bg-sunk">{{ __('Block this person') }}</button>
                                            </div>
                                        </details>
                                    @endunless
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="m-auto py-10 text-center text-[14px] text-ink2">{{ __('Say salam 👋 — start the conversation.') }}</p>
                    @endforelse
                </div>

                <form wire:submit="send" class="flex items-end gap-2 border-t border-line bg-card p-3 sm:p-4">
                    <label class="min-w-0 flex-1">
                        <span class="sr-only">{{ __('Write a message…') }}</span>
                        <textarea wire:model="body" rows="1" dir="auto" placeholder="{{ __('Write a message…') }}" class="block max-h-32 min-h-[52px] w-full resize-none rounded-[26px] border-0 bg-paper px-5 py-3.5 text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] placeholder:text-ink2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]" @keydown.enter.prevent="if (!$event.shiftKey) $wire.send()"></textarea>
                    </label>
                    <button type="submit" class="btn-gold inline-flex h-[52px] w-[52px] shrink-0 cursor-pointer items-center justify-center rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper" aria-label="{{ __('Send') }}"><x-ui.icon name="send" class="h-5 w-5 rtl:-scale-x-100" /></button>
                </form>
                @error('body')<p class="flex items-center gap-1.5 bg-card px-4 pb-3 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="h-4 w-4" />{{ $message }}</p>@enderror
            @else
                <div class="flex flex-1 flex-col items-center justify-center bg-paper p-10 text-center">
                    <span class="arch-sm frame-gold grid h-28 w-24 place-items-center bg-gold-t text-gold-x"><x-ui.icon name="chat" class="h-9 w-9" /></span>
                    <p class="mt-5 text-[18px] font-semibold">{{ __('No conversations yet') }}</p>
                    <p class="mt-1 max-w-[360px] text-[14px] text-ink2">{{ __('Enroll in a course to join your cohort chat and message your tutor.') }}</p>
                </div>
            @endif
        </section>
    </div>
</div>
