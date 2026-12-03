<x-layouts.learner :title="__('Leaderboard')">
    @php
        $initialsOf = fn (string $name): string => mb_strtoupper(mb_substr($name, 0, 1).mb_substr(trim(rtrim($name, '.')), -1));
        $entries = collect($entries)->values()->all();
        $hasPodium = count($entries) >= 3;
        $podiumEntries = $hasPodium ? array_map(fn ($entry) => ['name' => $entry['name'], 'initials' => $initialsOf($entry['name']), 'points' => number_format($entry['points']), 'me' => $entry['is_me']], array_slice($entries, 0, 3)) : [];
        $listEntries = $hasPodium ? array_slice($entries, 3) : $entries;
    @endphp
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:py-10">
        <h1 class="text-[28px] font-semibold leading-tight">{{ __('Leaderboard') }}</h1>

        <x-progress-card :progress="$progress" class="mt-6" />

        <x-ui.segmented mode="links" class="mt-6" :label="__('Leaderboard')" :items="[
            ['label' => __('All time'), 'href' => route('leaderboard', ['period' => 'all']), 'selected' => $period === 'all'],
            ['label' => __('This week'), 'href' => route('leaderboard', ['period' => 'week']), 'selected' => $period === 'week'],
        ]" />

        @if ($hasPodium)
            <x-ui.podium class="mt-8" :entries="$podiumEntries" :top-label="__('Top')" :you-label="__('You')" :label="__('Leaderboard')" />
        @endif

        @if ($listEntries || ! $hasPodium)
        <x-ui.card class="mt-6 !p-3">
            <ol class="flex flex-col gap-1">
                @forelse ($listEntries as $entry)
                    <li @class(['flex min-h-[52px] items-center gap-3 rounded-xl px-3', 'bg-gold-t' => $entry['is_me']])>
                        <b @class(['w-7 text-center font-semibold tabular-nums', 'text-gold-x' => $entry['rank'] <= 3, 'text-ink2' => $entry['rank'] > 3])>{{ $entry['rank'] }}</b>
                        <x-ui.avatar :initials="$initialsOf($entry['name'])" size="s" :me="$entry['is_me']" />
                        <div class="min-w-0 flex-1">
                            <p dir="auto" class="truncate font-semibold">{{ $entry['name'] }}@if ($entry['is_me']) · {{ __('You') }}@endif</p>
                            <p class="text-[13px] text-ink2">{{ __('Level :level', ['level' => $entry['level']]) }}</p>
                        </div>
                        <p class="font-semibold tabular-nums">{{ __(':count points', ['count' => number_format($entry['points'])]) }}</p>
                    </li>
                @empty
                    @unless ($hasPodium)
                        <li class="p-8 text-center text-[14px] text-ink2">
                            <x-ui.icon name="trophy" class="mx-auto h-8 w-8" />
                            <p class="mt-3">{{ __('No one is on the board yet. Complete a lesson to get on it!') }}</p>
                        </li>
                    @endunless
                @endforelse
            </ol>
        </x-ui.card>
        @endif

        <p class="mt-4 text-[13.5px] text-ink2">{{ __('Others only see your first name and last initial.') }}
            <a href="{{ route('account') }}" class="font-medium text-teal-x">{{ __('Show me on the leaderboard') }}</a></p>
    </div>
</x-layouts.learner>
