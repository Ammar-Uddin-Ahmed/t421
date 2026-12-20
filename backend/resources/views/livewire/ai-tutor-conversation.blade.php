{{-- The messages and reply box of one AI conversation (App\Livewire\AiTutorConversation). Every AI turn carries the AI
     label; answers show their numbered sources; refusals are fixed texts; "report this answer" goes to Admin > Safety.
     While a reply is being written the component polls every 2 seconds; nothing reloads the page. --}}
<div @if ($conversation['waiting']) wire:poll.2s @endif
    x-data
    x-on:ai-tutor-updated.window="$nextTick(() => document.getElementById('latest')?.scrollIntoView({ block: 'end', behavior: 'smooth' }))">
        <ol class="mt-6 space-y-4" aria-live="polite">
            @forelse ($conversation['messages'] as $message)
                <li @if ($loop->last) id="latest" @endif class="{{ $message['is_ai'] ? 'me-8' : 'ms-8' }}" data-testid="{{ $message['is_ai'] ? 'ai-reply' : 'ai-mine' }}" data-status="{{ $message['status'] }}">
                    <div class="rounded-2xl p-4 {{ $message['is_ai'] ? 'border border-line bg-card' : 'bg-sunk' }}">
                        <p class="mb-1 text-[12.5px] font-semibold uppercase tracking-[0.08em] text-ink2">
                            @if ($message['is_ai'])<span class="rounded-full bg-gold-t px-2 py-0.5 text-gold-x" data-testid="ai-label">{{ __('ai.label') }}</span>@else{{ __('ai.you') }}@endif
                        </p>
                        @if ($message['pending'])
                            <p class="text-[15px] italic text-ink2" role="status" data-testid="ai-thinking">{{ __('ai.thinking') }}</p>
                        @elseif ($message['text'] !== null)
                            <p class="whitespace-pre-line text-[15.5px] leading-[1.7]" dir="auto" @if ($message['is_ai'] && $conversation['mode'] === 'arabic') lang="ar" @endif>{{ $message['text'] }}</p>
                        @else
                            <p class="text-[14.5px] italic text-ink2">{{ __('ai.message_blocked') }}</p>
                        @endif
                        @if ($message['translation'])
                            <p class="mt-2 text-[14.5px] text-ink2"><span class="font-semibold">{{ __('ai.translation') }}:</span> {{ $message['translation'] }}</p>
                        @endif
                        @if ($message['hint'])
                            <p class="mt-1 text-[14.5px] text-ink2" dir="auto"><span class="font-semibold">{{ __('ai.hint') }}:</span> {{ $message['hint'] }}</p>
                        @endif
                        @if ($message['notice'])
                            <p class="mt-3 rounded-xl bg-gold-t px-3 py-2 text-[14px]" data-testid="ai-notice">{{ $message['notice'] }}</p>
                        @endif
                        @if ($message['citations'])
                            <div class="mt-3 border-t border-line pt-3" data-testid="ai-citations">
                                <p class="text-[13.5px] font-semibold">{{ __('ai.sources') }}</p>
                                <ol class="mt-1 space-y-1 text-[14px]">
                                    @foreach ($message['citations'] as $citation)
                                        <li data-testid="ai-citation">
                                            [{{ $citation['n'] }}]
                                            @feature('religious_content')
                                                <a href="{{ route('content.show', $citation['content_item_id']) }}" dir="auto">{{ $citation['title'] }}</a>
                                            @else
                                                <span dir="auto">{{ $citation['title'] }}</span>
                                            @endfeature
                                            @if ($citation['source']) · {{ $citation['source'] }}@endif @if ($citation['reference']) {{ $citation['reference'] }}@endif
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                        @if ($message['reason'] && in_array($message['reason'], ['personal_ruling', 'no_sources'], true))
                            <p class="mt-3" data-testid="ai-ask-scholar">
                                @if ($message['ask_scholar'])
                                    <a href="{{ route('scholar-questions.index') }}" class="btn-outline inline-flex min-h-[44px] items-center rounded-full bg-card px-4 text-[14px] font-semibold no-underline">{{ __('ai.ask_scholar') }}</a>
                                @else
                                    <span class="text-[14px] text-ink2">{{ __('ai.ask_scholar_offline') }}</span>
                                @endif
                            </p>
                        @endif
                        {{-- What the tutor can explain (approved titles). On the latest reply only, each one asks about it. --}}
                        @if ($message['status'] === 'info' && $message['topics'] === [])
                            <p class="mt-3 text-[14.5px] text-ink2">{{ __('ai.no_topics') }}</p>
                        @elseif ($message['topics'] !== [] && $loop->last && ! $conversation['waiting'])
                            <div class="mt-3 border-t border-line pt-3" data-testid="ai-topics">
                                <p class="text-[13.5px] font-semibold">{{ __('ai.topics_intro') }}</p>
                                <ul class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($message['topics'] as $topic)
                                        <li><button type="button" wire:click="askAbout(@js($topic['title']))" wire:loading.attr="disabled" class="btn-outline inline-flex min-h-[40px] items-center rounded-full bg-card px-4 text-start text-[14px] font-semibold disabled:opacity-60" dir="auto" data-testid="ai-topic">{{ $topic['title'] }}</button></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if (! $message['is_ai'] && $message['personal_data_removed'])
                            <p class="mt-2 text-[13px] text-ink2">{{ __('ai.personal_data_removed') }}</p>
                        @endif
                    </div>
                    @if ($message['can_report'])
                        <details class="mt-1 text-[13.5px]">
                            <summary class="cursor-pointer text-ink2">{{ __('ai.report') }}</summary>
                            <form method="POST" action="{{ route('ai-tutor.report', $message['id']) }}" class="mt-2 space-y-2">
                                @csrf
                                <label for="note-{{ $message['id'] }}" class="block font-semibold">{{ __('ai.report_note') }}</label>
                                <textarea id="note-{{ $message['id'] }}" name="note" maxlength="1000" rows="2" class="w-full rounded-2xl border-0 bg-card px-4 py-2 text-[14.5px] shadow-[inset_0_0_0_1.5px_var(--line2)]"></textarea>
                                <button type="submit" class="btn-outline inline-flex min-h-[40px] items-center rounded-full bg-card px-4 font-semibold">{{ __('ai.report') }}</button>
                            </form>
                        </details>
                    @endif
                </li>
            @empty
                <li class="text-[14.5px] text-ink2">{{ __('ai.empty_conversation') }}</li>
            @endforelse
        </ol>

        @if ($conversation['waiting'])
            <p class="mt-6 text-[14.5px] text-ink2" role="status" data-testid="ai-waiting">{{ __('ai.thinking') }}</p>
        @else
            {{-- Enter sends, Shift+Enter adds a line. Without JavaScript the form posts to ai-tutor.send. --}}
            <form method="POST" action="{{ route('ai-tutor.send', $conversation['id']) }}" wire:submit="send" class="mt-6 space-y-3">
                @csrf
                <label for="text" class="block text-[14px] font-semibold">{{ __('ai.your_message') }}</label>
                <textarea id="text" name="text" wire:model="text" required minlength="2" maxlength="2000" rows="3" dir="auto" placeholder="{{ __('ai.placeholder_'.$conversation['mode']) }}"
                    x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); $wire.send(); }"
                    class="w-full rounded-2xl border-0 bg-card px-4 py-3 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)]">{{ old('text') }}</textarea>
                @error('text')<p class="text-[13.5px] text-bad" role="alert">{{ $message }}</p>@enderror
                <button type="submit" wire:loading.attr="disabled" wire:target="send" class="btn-gold inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold disabled:opacity-60">{{ __('ai.send') }}</button>
            </form>
        @endif
</div>
