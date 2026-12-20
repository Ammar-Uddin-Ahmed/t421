<x-layouts.learner :title="__('Missions')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- F-114 missions: time-boxed shared goals set by a teacher or a parent. Digital recognition only, no prizes, no chat. --}}
    <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
        <h1 class="text-[34px] font-semibold tracking-[-0.025em]">{{ __('Missions') }}</h1>
        @if ($errors->any())<p class="mt-4 rounded-2xl bg-bad-t p-3 text-[14px] text-bad" role="alert">{{ $errors->first() }}</p>@endif
        <ul class="mt-6 grid gap-4">
            @forelse ($missions as $m)
                <x-analytics.mission :m="$m" />
            @empty
                <li class="text-[14.5px] text-ink2" data-testid="no-missions">{{ __('No missions right now.') }}</li>
            @endforelse
        </ul>

        @if ($canCreateFamily)
            <x-analytics.mission-form :action="route('parent.missions.store')" :title="__('Set a family mission')" class="mt-8" />
        @endif
    </div>
</x-layouts.learner>
