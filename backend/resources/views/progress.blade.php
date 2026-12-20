<x-layouts.learner :title="__('My progress')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- F-115 the learner's own analytics: time, lessons, quizzes, exams, attendance, strengths and next steps. --}}
    <div class="mx-auto max-w-[1000px] px-4 pb-20 pt-8 sm:px-8">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Last :days days', ['days' => $days]) }}</p>
                <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('My progress') }}</h1>
            </div>
            <nav class="flex gap-2" aria-label="{{ __('Period') }}">
                @foreach ([7, 30, 90] as $d)
                    <a href="{{ route('progress', ['days' => $d]) }}" @if ($d === $days) aria-current="page" @endif class="{{ $d === $days ? 'btn-gold' : 'btn-outline' }} inline-flex min-h-[44px] items-center rounded-full px-4 text-[14px] font-semibold no-underline {{ $focus }}">{{ __(':n days', ['n' => $d]) }}</a>
                @endforeach
            </nav>
        </header>
        <x-analytics.learner :a="$a" class="mt-6" />
        <p class="mt-6 flex flex-wrap gap-3 text-[14px]">
            <a href="{{ route('missions') }}" class="underline">{{ __('Missions') }}</a>
            <a href="{{ route('ratings') }}" class="underline">{{ __('Rate your teachers') }}</a>
        </p>
    </div>
</x-layouts.learner>
