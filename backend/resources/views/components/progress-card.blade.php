@props(['progress'])
{{-- Points, level and streak. The whole card links to the leaderboard. --}}
<a href="{{ route('leaderboard') }}" {{ $attributes->class(['card block p-5 transition hover:shadow-md']) }} aria-label="{{ __('Leaderboard') }}">
    <div class="flex items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gold-100 text-gold-500"><x-lisan-icon name="star" class="h-6 w-6" /></span>
        <div class="min-w-0 flex-1">
            <p class="font-bold">{{ __('Level :level', ['level' => $progress['level']]) }}</p>
            <p class="text-sm text-muted">{{ __(':count points', ['count' => number_format($progress['points'])]) }}</p>
        </div>
        <span @class(['flex items-center gap-1 text-sm font-semibold', 'text-gold-500' => $progress['current_streak'] > 0, 'text-muted' => $progress['current_streak'] === 0])>
            <x-lisan-icon name="flame" class="h-5 w-5" />
            {{ $progress['current_streak'] > 0 ? __(':count-day streak', ['count' => $progress['current_streak']]) : __('Start a streak today') }}
        </span>
    </div>
    <div class="mt-4 h-2 overflow-hidden rounded-full bg-sand-200">
        <div class="h-full rounded-full bg-gold-500" style="width: {{ max(2, $progress['level_progress_percent']) }}%"></div>
    </div>
    <p class="mt-1.5 text-xs text-muted">{{ __(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1]) }}</p>
</a>
