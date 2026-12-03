<x-layouts.app :title="__('Leaderboard')">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <h1 class="text-2xl font-extrabold">{{ __('Leaderboard') }}</h1>

        <x-progress-card :progress="$progress" class="mt-6 pointer-events-none" />

        <div class="mt-6 inline-flex rounded-lg bg-sand-100 p-1 text-sm font-semibold">
            @foreach (['all' => __('All time'), 'week' => __('This week')] as $key => $label)
                <a href="{{ route('leaderboard', ['period' => $key]) }}" @class(['rounded-md px-4 py-1.5', 'bg-surface shadow-sm' => $period === $key, 'text-muted' => $period !== $key])>{{ $label }}</a>
            @endforeach
        </div>

        <div class="mt-4 space-y-2">
            @forelse ($entries as $entry)
                <div @class(['card flex items-center gap-3 p-3', 'border-gold-500 bg-gold-100' => $entry['is_me']])>
                    <span @class(['w-7 text-center font-bold', 'text-gold-500' => $entry['rank'] <= 3, 'text-muted' => $entry['rank'] > 3])>{{ $entry['rank'] }}</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-700 text-sm font-semibold text-white">{{ mb_substr($entry['name'], 0, 1) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold">{{ $entry['name'] }}@if ($entry['is_me']) · {{ __('You') }}@endif</p>
                        <p class="text-xs text-muted">{{ __('Level :level', ['level' => $entry['level']]) }}</p>
                    </div>
                    <p class="font-bold">{{ __(':count points', ['count' => number_format($entry['points'])]) }}</p>
                </div>
            @empty
                <div class="card p-8 text-center text-sm text-muted">
                    <x-lisan-icon name="trophy" class="mx-auto h-8 w-8" />
                    <p class="mt-3">{{ __('No one is on the board yet. Complete a lesson to get on it!') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.app>
