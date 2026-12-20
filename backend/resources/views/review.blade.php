<x-layouts.learner :title="__('Review')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $card = $session['items'][0] ?? null;
        $grades = ['again' => __('Again'), 'hard' => __('Hard'), 'good' => __('Good'), 'easy' => __('Easy')];
    @endphp
    {{-- Spaced repetition (F-040): phrases come back just before they would be forgotten. One card at a time, no JavaScript needed. --}}
    <div class="mx-auto max-w-[720px] px-4 pb-20 pt-8 sm:px-8">
        <header>
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d" data-testid="review-due">{{ trans_choice(':count phrase to review|:count phrases to review', $session['due_count'], ['count' => $session['due_count']]) }}</p>
            <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('Review') }}</h1>
            <p class="mt-2 text-[15px] text-ink2">{{ __('Say the meaning to yourself, then check it and say how well you knew it.') }}</p>
        </header>

        @if ($card)
            <section class="card-lift mt-6 rounded-[24px] p-6" data-testid="review-card" aria-labelledby="review-phrase">
                <p class="text-[13px] text-ink2">{{ $card['lesson'] }}</p>
                <p id="review-phrase" class="mt-2 text-[30px] leading-snug" lang="ar" dir="rtl">{{ $card['text_ar'] }}</p>
                @if ($card['transliteration'])<p class="text-[14px] text-ink2" dir="ltr">{{ $card['transliteration'] }}</p>@endif
                <details class="mt-5">
                    <summary class="inline-flex min-h-[44px] cursor-pointer items-center rounded-full px-5 text-[15px] font-semibold shadow-[inset_0_0_0_1.5px_var(--line2)] {{ $focus }}">{{ __('Show the meaning') }}</summary>
                    <p class="mt-4 text-[18px] font-medium" data-testid="review-meaning">{{ $card['meaning'] }}</p>
                    <form method="POST" action="{{ route('review.grade', $card['id']) }}" class="mt-5">@csrf
                        <fieldset>
                            <legend class="text-[14px] font-semibold">{{ __('How well did you know it?') }}</legend>
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach ($grades as $value => $label)
                                    <button type="submit" name="grade" value="{{ $value }}" class="{{ $value === 'good' ? 'btn-gold' : 'btn-outline' }} inline-flex min-h-[48px] cursor-pointer items-center justify-center rounded-full px-4 text-[15px] font-semibold {{ $focus }}">{{ $label }}</button>
                                @endforeach
                            </div>
                        </fieldset>
                    </form>
                </details>
            </section>
        @else
            <section class="wash-gold frame-gold mt-6 rounded-[24px] p-6 text-center" data-testid="review-done">
                <h2 class="text-[19px] font-semibold">{{ __('Nothing to review right now') }}</h2>
                <p class="mt-1 text-[14.5px] text-ink2">{{ __('Phrases you finish come back here the next day, then less and less often.') }}</p>
                <a href="{{ route('dashboard') }}" class="btn-outline mt-4 inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Back to my dashboard') }}</a>
            </section>
        @endif
    </div>
</x-layouts.learner>
