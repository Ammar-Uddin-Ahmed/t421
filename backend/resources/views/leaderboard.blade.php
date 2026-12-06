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

        {{-- Level hero (V3): level, points and progress to the next level, from GamificationService::summary(). --}}
        <x-ui.hero-panel gradient class="mt-6 p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-5">
                <span class="grid h-[84px] w-[84px] flex-none place-items-center rounded-full bg-white/15 text-[32px] font-semibold tabular-nums" aria-hidden="true">{{ $progress['level'] }}</span>
                <div class="min-w-0 flex-1">
                    <p class="text-[22px] font-semibold leading-snug">{{ __('Level :level', ['level' => $progress['level']]) }}</p>
                    <p class="text-[14px] text-white/90 tabular-nums">{{ __(':count points', ['count' => number_format($progress['points'])]) }}</p>
                    <x-ui.meter class="mt-3" :value="max(2, $progress['level_progress_percent'])" tone="dark" :label="__(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1])" />
                    <p class="mt-2 text-[13px] text-white/90">{{ __(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1]) }}</p>
                </div>
                @if ($progress['current_streak'] > 0)
                    <x-ui.stat-chip kind="streak" :value="$progress['current_streak']" :label="__(':count-day streak', ['count' => $progress['current_streak']])" />
                @endif
            </div>
        </x-ui.hero-panel>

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
                            <x-ui.button variant="gold" press class="mt-4" :href="route('dashboard')">{{ __('Continue') }}</x-ui.button>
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
