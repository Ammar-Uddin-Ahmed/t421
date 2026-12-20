<x-layouts.app :title="__('ai.title')">
    {{-- AI tutor (F-060 Islamic teacher on both sites, F-037 Arabic roleplay on Lisan Pro). Adults only: the route
         refuses child accounts. Every answer is labelled AI (docs/research/43 s2). --}}
    <div class="mx-auto max-w-[860px] px-4 py-10 sm:px-8">
        <h1 class="text-[34px] font-semibold leading-[1.12] tracking-[-0.025em]">{{ __('ai.title') }}</h1>
        <p class="mt-2 text-[15.5px] text-ink2">{{ __('ai.intro') }}</p>
        <p class="mt-4 rounded-2xl bg-sunk px-4 py-3 text-[14.5px] font-medium" role="note" data-testid="ai-banner">{{ __('ai.banner') }}</p>

        @if (session('status'))
            <p class="mt-5 rounded-2xl bg-ok-t px-4 py-3 text-[14.5px] font-medium text-ok" role="status">{{ session('status') }}</p>
        @endif

        <section class="mt-6 grid gap-4 sm:grid-cols-2" aria-label="{{ __('ai.start') }}">
            @if (in_array('islamic', $modes, true))
                <form method="POST" action="{{ route('ai-tutor.store') }}" class="card-lift flex flex-col gap-3 rounded-[24px] p-6" data-testid="ai-start-islamic">
                    @csrf
                    <input type="hidden" name="mode" value="islamic">
                    <h2 class="text-[18px] font-semibold">{{ __('ai.modes.islamic') }}</h2>
                    <p class="text-[14.5px] text-ink2">{{ __('ai.modes.islamic_description') }}</p>
                    <button type="submit" class="btn-gold mt-auto inline-flex min-h-[48px] items-center justify-center rounded-full px-6 text-[15px] font-semibold">{{ __('ai.start') }}</button>
                </form>
            @endif
            @if (in_array('arabic', $modes, true))
                <form method="POST" action="{{ route('ai-tutor.store') }}" class="card-lift flex flex-col gap-3 rounded-[24px] p-6" data-testid="ai-start-arabic">
                    @csrf
                    <input type="hidden" name="mode" value="arabic">
                    <h2 class="text-[18px] font-semibold">{{ __('ai.modes.arabic') }}</h2>
                    <p class="text-[14.5px] text-ink2">{{ __('ai.modes.arabic_description') }}</p>
                    <label for="scenario" class="text-[14px] font-semibold">{{ __('ai.scenario') }}</label>
                    <select id="scenario" name="scenario" class="min-h-[44px] w-full rounded-2xl border-0 bg-card px-4 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)]">
                        @foreach ($scenarios as $scenario)
                            <option value="{{ $scenario['key'] }}">{{ $scenario['title'] }} · {{ $scenario['description'] }}</option>
                        @endforeach
                    </select>
                    @error('scenario')<p class="text-[13.5px] text-bad">{{ $message }}</p>@enderror
                    <button type="submit" class="btn-gold mt-auto inline-flex min-h-[48px] items-center justify-center rounded-full px-6 text-[15px] font-semibold">{{ __('ai.start') }}</button>
                </form>
            @endif
        </section>
        @error('mode')<p class="mt-3 text-[13.5px] text-bad">{{ $message }}</p>@enderror

        <h2 class="mt-10 text-[20px] font-semibold">{{ __('ai.your_conversations') }}</h2>
        <ul class="mt-3 space-y-3">
            @forelse ($conversations as $conversation)
                <li class="flex items-center justify-between gap-4 rounded-2xl border border-line p-4" data-testid="ai-conversation">
                    <a href="{{ route('ai-tutor.show', $conversation['id']) }}" class="min-w-0 flex-1 no-underline">
                        <span class="block truncate text-[15px] font-semibold" dir="auto">{{ $conversation['title'] }}</span>
                        <span class="text-[13.5px] text-ink2">{{ __('ai.modes.'.$conversation['mode']) }}</span>
                    </a>
                    <form method="POST" action="{{ route('ai-tutor.destroy', $conversation['id']) }}" onsubmit="return confirm(@js(__('ai.delete_confirm')))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-outline inline-flex min-h-[44px] items-center rounded-full bg-card px-4 text-[14px] font-semibold">{{ __('ai.delete') }}</button>
                    </form>
                </li>
            @empty
                <li class="text-[14.5px] text-ink2">{{ __('ai.none') }}</li>
            @endforelse
        </ul>
    </div>
</x-layouts.app>
