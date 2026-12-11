<x-layouts.learner :title="__('Placement test')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    {{-- Placement test (F-034): questions per CEFR level; the result suggests courses at that level (F-035). --}}
    <div class="mx-auto max-w-[820px] px-4 pb-20 pt-8 sm:px-8">
        <header>
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Lisan Pro') }}</p>
            <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('Placement test') }}</h1>
            <p class="mt-2 text-[15px] text-ink2">{{ __('Answer what you can and skip the rest. We suggest a level on the CEFR scale and courses that start there.') }}</p>
        </header>

        @if ($latest)
            <section class="wash-gold frame-gold mt-6 rounded-[24px] p-6" data-testid="placement-result" @if ($justTaken) role="status" @endif>
                <h2 class="text-[19px] font-semibold">{{ __('Your level: :level', ['level' => $latest->recommended_level->label()]) }}</h2>
                <p class="mt-1 text-[14.5px] text-ink2">{{ __(':correct of :total right, :date', ['correct' => $latest->correct, 'total' => $latest->total, 'date' => $latest->taken_at->translatedFormat('j M Y')]) }}</p>
                @if ($courses->isNotEmpty())
                    <h3 class="mt-4 text-[14px] font-semibold">{{ __('Courses at this level') }}</h3>
                    <ul class="mt-2 flex flex-col gap-2">
                        @foreach ($courses as $course)
                            <li><a href="{{ route('courses.show', $course) }}" class="inline-flex min-h-[44px] items-center gap-2 font-semibold text-[var(--accent-ink)] {{ $focus }}">{{ $course->tr('title') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a></li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 text-[14.5px]">{{ __('No course is mapped to this level yet.') }}</p>
                @endif
            </section>
        @endif

        @if (! $available)
            <p class="card-lift mt-6 rounded-[24px] p-6 text-[15px] text-ink2" role="status" data-testid="placement-unavailable">{{ __('The placement test is not available yet.') }}</p>
        @else
            <form method="POST" action="{{ route('placement.submit') }}" class="mt-6 flex flex-col gap-4">@csrf
                <h2 class="text-[19px] font-semibold">{{ $latest ? __('Take it again') : __('Questions') }}</h2>
                @foreach ($paper as $i => $q)
                    <fieldset class="card-lift rounded-[24px] p-5">
                        <legend class="sr-only">{{ __('Question :n', ['n' => $i + 1]) }}</legend>
                        <p class="text-[16px] font-semibold" dir="auto"><span class="text-ink2">{{ $i + 1 }}.</span> {{ $q['prompt'] }}</p>
                        <div class="mt-3 flex flex-col gap-2">
                            @foreach ($q['options'] as $j => $option)
                                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-2xl px-3 shadow-[inset_0_0_0_1.5px_var(--line2)] has-[:checked]:shadow-[inset_0_0_0_2px_var(--accent)]">
                                    <input type="radio" name="answers[{{ $q['id'] }}]" value="{{ $j }}" class="h-5 w-5 accent-[var(--accent)]">
                                    <span dir="auto">{{ $option }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <button type="submit" class="btn-gold inline-flex min-h-[52px] cursor-pointer items-center self-start rounded-full px-7 text-[15px] font-semibold {{ $focus }}">{{ __('See my level') }}</button>
            </form>
        @endif
    </div>
</x-layouts.learner>
