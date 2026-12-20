<x-layouts.learner :title="__('Word match')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $checked = $result ? collect($result['results'])->keyBy('id') : null;
    @endphp
    {{-- Word match (F-086): pick the meaning of each reviewed phrase of the lesson. Practice only, no points.
         Plain selects so it works with a keyboard and a screen reader, with or without JavaScript. --}}
    <div class="mx-auto max-w-[820px] px-4 pb-20 pt-8 sm:px-8">
        <a href="{{ route('learn.lesson', [$enrollment, $lesson]) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-medium text-ink2 no-underline hover:text-ink {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ $lesson->tr('title') }}</a>

        <header class="mt-4">
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Practice game') }}</p>
            <h1 class="mt-2 text-[32px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Word match') }}</h1>
            <p class="mt-2 text-[15px] text-ink2">{{ __('Choose the meaning of each phrase. Games are practice: they earn no points.') }}</p>
            @if ($round['best'])<p class="mt-2 text-[14px] text-ink2">{{ __('Your best: :correct of :total', ['correct' => $round['best']['correct'], 'total' => $round['best']['total']]) }}</p>@endif
        </header>

        @if ($result)
            <section class="wash-gold frame-gold mt-6 rounded-[24px] p-6" data-testid="game-result" aria-live="polite">
                <h2 class="text-[17px] font-semibold">{{ __('You matched :correct of :total', ['correct' => $result['correct'], 'total' => $result['total']]) }}</h2>
                <p class="mt-1 text-[14.5px]">{{ $result['correct'] === $result['total'] ? __('All correct. Well done!') : __('Check the answers below and try again.') }}</p>
            </section>
        @endif

        <form method="POST" action="{{ route('learn.game.play', [$enrollment, $lesson]) }}" class="card-lift mt-6 rounded-[24px] p-6">@csrf
            <ol class="flex flex-col gap-5">
                @foreach ($round['phrases'] as $i => $phrase)
                    <li class="flex flex-col gap-2">
                        <label for="answer-{{ $phrase['id'] }}" class="flex flex-col">
                            <span class="font-arabic text-[24px] leading-snug" lang="ar" dir="rtl">{{ $phrase['text_ar'] }}</span>
                            @if ($phrase['transliteration'])<span class="text-[13.5px] text-ink2" dir="ltr">{{ $phrase['transliteration'] }}</span>@endif
                            <span class="sr-only">{{ __('Meaning of phrase :n', ['n' => $i + 1]) }}</span>
                        </label>
                        <select id="answer-{{ $phrase['id'] }}" name="answers[{{ $phrase['id'] }}]" class="min-h-[48px] rounded-2xl border-0 bg-paper px-4 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)] {{ $focus }}">
                            <option value="">{{ __('Choose a meaning') }}</option>
                            @foreach ($round['meanings'] as $meaning)
                                <option value="{{ $meaning }}">{{ $meaning }}</option>
                            @endforeach
                        </select>
                        @if ($checked && isset($checked[$phrase['id']]))
                            @if ($checked[$phrase['id']]['correct'])
                                <p class="text-[13.5px] font-medium text-[var(--accent-ink)]">{{ __('Correct') }}</p>
                            @else
                                <p class="text-[13.5px] text-ink2">{{ __('Answer: :meaning', ['meaning' => $checked[$phrase['id']]['meaning']]) }}</p>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ol>
            <button type="submit" class="btn-gold mt-6 inline-flex min-h-[52px] cursor-pointer items-center rounded-full px-7 text-[15px] font-semibold {{ $focus }}">{{ __('Check my answers') }}</button>
        </form>
    </div>
</x-layouts.learner>
