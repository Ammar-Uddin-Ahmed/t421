@props(['progress', 'quiet' => false])
{{-- Quiet mode drops the "Start a streak today" nudge (the streak count itself stays). Points, level and streak (v2: level ring + chips). The whole card links to the leaderboard. Per-day streak state does not exist (grace days are G3), so only the count is shown. --}}
<a href="{{ route('leaderboard') }}" {{ $attributes->class(['glass block rounded-[20px] p-5 text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper']) }}>
    {{-- a11y: no aria-label here, so screen readers hear the level, points and streak, then where the link goes. --}}
    <span class="sr-only">{{ __('Leaderboard') }}:</span>
    <div class="flex flex-wrap items-center gap-[18px]">
        <x-ui.ring :value="$progress['level_progress_percent']" :size="84" :stroke="8" tone="gold" :label="__(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1])">
            <span class="text-[20px] font-semibold tabular-nums">{{ $progress['level'] }}</span>
        </x-ui.ring>
        <div class="min-w-0 flex-1">
            <p class="text-[18px] font-semibold leading-snug">{{ __('Level :level', ['level' => $progress['level']]) }}</p>
            <p class="text-[14px] text-ink2 tabular-nums">{{ __(':count points', ['count' => number_format($progress['points'])]) }}</p>
            <div class="mt-2.5 flex flex-wrap gap-1.5">
                <x-ui.chip tone="gold" icon="star">{{ __(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1]) }}</x-ui.chip>
                @if ($progress['current_streak'] > 0 || ! $quiet)
                <x-ui.chip :tone="$progress['current_streak'] > 0 ? 'flame' : 'dim'" icon="flame">{{ $progress['current_streak'] > 0 ? __(':count-day streak', ['count' => $progress['current_streak']]) : __('Start a streak today') }}</x-ui.chip>
                @endif
            </div>
        </div>
    </div>
</a>
