<x-layouts.learner :title="__('Live classes')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- F-097: the website version of the app's Live tab. Upcoming classes of the learner's cohorts on this site's
         courses (F-104). Behind the live_sessions gate and never for a child account (G-1). --}}
    <div class="mx-auto max-w-[960px] px-4 pb-20 pt-8 sm:px-8">
        <header>
            <h1 class="text-[34px] font-semibold tracking-[-0.025em]">{{ __('Live classes') }}</h1>
        </header>

        @if ($sessions->isEmpty())
            <p class="card-lift mt-6 rounded-[24px] p-6 text-ink2">{{ __('No live classes are scheduled.') }}</p>
        @else
            <ul class="mt-6 space-y-3" data-testid="live-schedule">
                @foreach ($sessions as $session)
                    <li class="card-lift flex flex-wrap items-center justify-between gap-3 rounded-[24px] p-5">
                        <div class="min-w-0">
                            <p class="text-[16px] font-semibold">{{ $session->title }}</p>
                            <p class="text-[14px] text-ink2">{{ $session->cohort->course->tr('title') }} · {{ $session->cohort->name }}</p>
                            <p class="text-[14px] text-ink2"><time datetime="{{ $session->starts_at->toIso8601String() }}">{{ $session->starts_at->timezone($timezone)->locale(app()->getLocale())->translatedFormat('D j M · H:i') }}</time></p>
                        </div>
                        @if ($session->isJoinable())
                            <a href="{{ route('live.join', $session) }}" target="_blank" rel="noopener" class="btn-gold inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Join') }}</a>
                        @else
                            <span class="whitespace-nowrap text-[13.5px] text-ink2">{{ $session->starts_at->diffForHumans() }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.learner>
