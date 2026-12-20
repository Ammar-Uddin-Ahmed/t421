<x-layouts.learner :title="__('Kids')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2';
        $tile = 'flex min-h-[132px] flex-col items-start justify-between gap-3 rounded-[28px] bg-card p-5 text-ink no-underline shadow-[0_5px_0_var(--kids-shadow)] '.$focus;
        $off = 'flex min-h-[132px] flex-col items-start justify-between gap-3 rounded-[28px] bg-card/60 p-5 text-ink2 shadow-[0_5px_0_var(--kids-shadow)]';
        $a = $home['adventure'];
    @endphp
    {{-- Kids mode (F-117): a child's own home. Big buttons, stars for effort, no chat, no ranking, no social play. --}}
    <div class="bg-kids-ground">
        <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
            <header class="flex items-center gap-4">
                <span class="grid h-14 w-14 flex-none place-items-center rounded-full bg-[var(--accent)] text-[26px] text-white shadow-[0_4px_0_var(--kids-shadow)]" aria-hidden="true">☺</span>
                <div class="min-w-0 flex-1">
                    <h1 class="text-[30px] font-semibold leading-tight">{{ __('Hi :name!', ['name' => $home['name']]) }}</h1>
                    <p class="text-[17px] text-ink2">{{ __('Let’s learn') }}</p>
                </div>
                <p class="flex min-h-[48px] items-center gap-2 rounded-full bg-card px-5 text-[18px] font-semibold shadow-[0_3px_0_var(--kids-shadow)]" data-testid="kids-stars">
                    <x-ui.icon name="star-fill" class="h-5 w-5 text-gold" /><span>{{ trans_choice(':count star|:count stars', $home['stars'], ['count' => $home['stars']]) }}</span>
                </p>
            </header>

            <section class="mt-6 rounded-[32px] bg-card p-6 shadow-[0_6px_0_var(--kids-shadow)]" aria-labelledby="adventure" data-testid="kids-adventure">
                <p id="adventure" class="text-[14px] font-semibold uppercase tracking-[0.1em] text-gold-d">{{ __('Today’s adventure') }}</p>
                @if ($a)
                    <h2 class="mt-2 text-[26px] font-semibold leading-tight">{{ $a['title'] }}</h2>
                    <p class="text-[16px] text-ink2">{{ $a['course'] }}</p>
                    <p class="mt-3 text-[16px] font-medium">{{ __(':count of :total lessons done', ['count' => $a['stars'], 'total' => $a['total']]) }}</p>
                    <a href="{{ route('learn.lesson', [$a['enrollment_id'], $a['lesson_id']]) }}" class="btn-gold mt-5 inline-flex min-h-[56px] w-full items-center justify-center rounded-full px-6 text-[18px] font-semibold no-underline sm:w-auto {{ $focus }}">{{ __('Let’s go') }}</a>
                @else
                    <h2 class="mt-2 text-[22px] font-semibold">{{ __('No lesson waiting') }}</h2>
                    <p class="text-[16px] text-ink2">{{ __('Ask your grown-up to add a course for you.') }}</p>
                    @if ($home['add_course'])
                        {{-- Kids hand-over: adding a course is for the parent, so it goes through the parent's password. --}}
                        <a href="{{ route('kids.grown-ups', ['then' => 'add-course']) }}" data-testid="kids-add-course" class="btn-gold mt-5 inline-flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full px-6 text-[18px] font-semibold no-underline sm:w-auto {{ $focus }}"><x-ui.icon name="plus" class="h-5 w-5" />{{ __('Add a course') }}</a>
                    @endif
                @endif
            </section>

            <div class="mt-6 grid grid-cols-2 gap-4">
                @if ($a && $a['has_game'])
                    <a href="{{ route('learn.game', [$a['enrollment_id'], $a['lesson_id']]) }}" class="{{ $tile }}"><x-ui.icon name="grid" class="h-8 w-8 text-em" /><span><span class="block text-[19px] font-semibold">{{ __('Match it') }}</span><span class="block text-[14.5px] text-ink2">{{ __('Words and meanings') }}</span></span></a>
                @else
                    <div class="{{ $off }}" aria-disabled="true"><x-ui.icon name="grid" class="h-8 w-8" /><span><span class="block text-[19px] font-semibold">{{ __('Match it') }}</span><span class="block text-[14.5px]">{{ __('Not ready for this lesson') }}</span></span></div>
                @endif
                <a href="{{ route('alphabet') }}" class="{{ $tile }}"><x-ui.icon name="language" class="h-8 w-8 text-ind" /><span><span class="block text-[19px] font-semibold">{{ __('Letters') }}</span><span class="block text-[14.5px] text-ink2">{{ __('Shapes and sounds') }}</span></span></a>
                @if ($home['qaida'])
                    <a href="{{ route('kids.qaida') }}" class="{{ $tile }} col-span-2" data-testid="kids-qaida-tile"><x-ui.icon name="play" class="h-8 w-8 text-gold-d" /><span><span class="block text-[19px] font-semibold">{{ __('Qaida with me') }}</span><span class="block text-[14.5px] text-ink2">{{ __('Letters and sounds, step by step') }}</span></span></a>
                @endif
                @if ($home['reader'])
                    <a href="{{ route('kids.read') }}" class="{{ $tile }} col-span-2" data-testid="kids-reader-tile"><x-ui.icon name="book" class="h-8 w-8 text-[var(--accent)]" /><span><span class="block text-[19px] font-semibold">{{ __('Read with me') }}</span><span class="block text-[14.5px] text-ink2">{{ __('One verse at a time') }}</span></span></a>
                @endif
                <div class="{{ $off }} col-span-2" aria-disabled="true"><x-ui.icon name="lock" class="h-8 w-8" /><span><span class="block text-[19px] font-semibold">{{ __('Team up') }}</span><span class="block text-[14.5px]">{{ __('Needs a grown-up’s okay') }}</span></span></div>
            </div>
            @if ($home['parent_gate'])
                <p class="mt-8 text-center"><a href="{{ route('kids.grown-ups') }}" data-testid="kids-grown-ups" class="inline-flex min-h-[48px] items-center gap-2 rounded-full px-5 text-[15px] font-semibold text-ink2 no-underline hover:bg-card focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"><x-ui.icon name="lock" class="h-4 w-4" />{{ __('For grown-ups') }}</a></p>
            @endif
        </div>
    </div>
</x-layouts.learner>
