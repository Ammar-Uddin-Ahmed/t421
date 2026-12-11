<x-layouts.learner :title="__('Rate your teachers')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    @php($subjects = ['live_session' => __('Live class'), 'assignment' => __('Assignment'), 'expert_booking' => __('Expert session')])
    {{-- F-111: rate a class, a graded assignment or an expert session you took part in. Stars count at once; a comment is
         shown to the teacher only after a moderator approves it, and never with your name. Child accounts give stars only. --}}
    <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
        <h1 class="text-[34px] font-semibold tracking-[-0.025em]">{{ __('Rate your teachers') }}</h1>
        @if ($errors->any())<p class="mt-4 rounded-2xl bg-bad-t p-3 text-[14px] text-bad" role="alert">{{ $errors->first() }}</p>@endif

        @if ($summary)
            <section class="card-lift mt-6 rounded-[20px] p-5" aria-labelledby="my-ratings-title" data-testid="teacher-summary">
                <h2 id="my-ratings-title" class="text-[19px] font-semibold">{{ __('How learners rate you') }}</h2>
                <p class="mt-2 text-[15px]">{{ $summary['average'] === null ? __('No ratings yet.') : __(':avg of 5 from :count ratings', ['avg' => $summary['average'], 'count' => $summary['count']]) }}</p>
                @foreach ($summary['comments'] as $c)
                    <blockquote class="mt-3 border-s-4 border-gold ps-3 text-[14.5px]"><span class="sr-only">{{ __(':n of 5 stars', ['n' => $c['stars']]) }}</span><span aria-hidden="true">{{ str_repeat('★', $c['stars']) }}</span> {{ $c['comment'] }}</blockquote>
                @endforeach
            </section>
        @endif

        <section class="mt-6" aria-labelledby="to-rate-title">
            <h2 id="to-rate-title" class="text-[19px] font-semibold">{{ __('Waiting for your rating') }}</h2>
            @forelse ($pending as $item)
                <form method="POST" action="{{ route('ratings.store') }}" class="card-lift mt-3 grid gap-3 rounded-[20px] p-5" data-testid="rate-{{ $item['subject_type'] }}-{{ $item['subject_id'] }}">
                    @csrf
                    <input type="hidden" name="subject_type" value="{{ $item['subject_type'] }}">
                    <input type="hidden" name="subject_id" value="{{ $item['subject_id'] }}">
                    <p class="text-[15px]"><span class="font-semibold">{{ $item['title'] }}</span> · {{ $subjects[$item['subject_type']] }} · {{ $item['teacher'] }}</p>
                    <fieldset>
                        <legend class="text-[14px] text-ink2">{{ __('Stars') }}</legend>
                        <div class="mt-1 flex gap-2">
                            @for ($s = 1; $s <= 5; $s++)
                                <label class="inline-flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center gap-1 rounded-full border border-line px-3 has-[:checked]:bg-gold-t {{ $focus }}">
                                    <input type="radio" name="stars" value="{{ $s }}" required aria-label="{{ __(':n of 5 stars', ['n' => $s]) }}" class="accent-[var(--accent)]"><span aria-hidden="true">{{ $s }}</span>
                                </label>
                            @endfor
                        </div>
                    </fieldset>
                    @if ($commentsAllowed)
                        <label class="grid gap-1 text-[14px]">{{ __('Comment (optional, checked by a moderator)') }}
                            <textarea name="comment" rows="2" maxlength="600" class="rounded-2xl border border-line bg-paper p-3 text-[15px] {{ $focus }}"></textarea>
                        </label>
                    @endif
                    <button type="submit" class="btn-gold inline-flex min-h-[48px] w-fit cursor-pointer items-center rounded-full px-6 text-[15px] font-semibold {{ $focus }}">{{ __('Send rating') }}</button>
                </form>
            @empty
                <p class="mt-3 text-[14.5px] text-ink2" data-testid="nothing-to-rate">{{ __('Nothing to rate right now.') }}</p>
            @endforelse
        </section>
    </div>
</x-layouts.learner>
