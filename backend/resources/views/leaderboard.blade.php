<x-layouts.learner :title="__('Leaderboard')">
    @php
        $initialsOf = fn (string $name): string => mb_strtoupper(mb_substr($name, 0, 1).mb_substr(trim(rtrim($name, '.')), -1));
        $entries = collect($entries)->values()->all();
        $hasPodium = count($entries) >= 3;
        $podiumEntries = $hasPodium ? array_slice($entries, 0, 3) : [];
        $listEntries = $hasPodium ? array_slice($entries, 3) : $entries;
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        // Podium pillars in visual order 2, 1, 3: [rank => [order, pillar height, pillar classes, avatar px]].
        $pillars = [
            1 => ['order-2', 'h-[184px]', 'btn-gold text-ink', 72],
            2 => ['order-1', 'h-[136px]', 'frame-gold bg-white/15 text-white backdrop-blur-sm', 60],
            3 => ['order-3', 'h-[104px]', 'frame-gold bg-white/10 text-white backdrop-blur-sm', 60],
        ];
    @endphp
    {{-- Leaderboard (design v5): a dark band with the period switch and the top three as arch pillars rising from its lower
         edge, then the rest of the board beside your level card. Entries come from LeaderboardController, which already
         leaves out child profiles and anyone who opted out; names are first name and last initial only. --}}
    <section class="relative overflow-hidden bg-ink-surface text-white">
        <x-star-pattern class="opacity-40" />
        <div class="relative mx-auto max-w-[1040px] px-4 pt-12 text-center sm:px-8 lg:pt-16">
            <p class="ornament mx-auto text-[13px] font-semibold uppercase tracking-[0.12em] !text-gold">{{ __('Level :level', ['level' => $progress['level']]) }}</p>
            <h1 class="mt-4 text-[40px] font-semibold leading-[1.08] tracking-[-0.03em] sm:text-[54px]">{{ __('Leaderboard') }}</h1>
            {{-- F-081: listing is opt-in, and child accounts have no leaderboard --}}
            @if (! ($available ?? true))
                <p class="mx-auto mt-4 max-w-[560px] text-[15px] text-white/85" role="status">{{ __('The leaderboard is for adult learners. Keep learning: your points and level still grow.') }}</p>
            @elseif (! ($optedIn ?? false))
                <p class="mx-auto mt-4 max-w-[560px] text-[15px] text-white/85">{{ __('You are not listed. Only learners who choose to appear are shown.') }} <a href="{{ route('account') }}" class="font-semibold text-gold underline-offset-4 hover:underline">{{ __('Change this in your account') }}</a></p>
            @endif

            <nav class="mx-auto mt-6 inline-flex rounded-full bg-white/10 p-1.5 shadow-[inset_0_0_0_1px_rgb(255_255_255/0.15)]" aria-label="{{ __('Leaderboard') }}">
                @foreach ([['all', __('All time')], ['week', __('This week')]] as [$value, $label])
                    <a href="{{ route('leaderboard', ['period' => $value]) }}" @if ($period === $value) aria-current="page" @endif @class(['inline-flex min-h-[44px] items-center rounded-full px-6 text-[14.5px] font-semibold no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold', 'btn-gold' => $period === $value, 'text-white/80 hover:text-white' => $period !== $value])>{{ $label }}</a>
                @endforeach
            </nav>

            @if ($hasPodium)
                <ol class="mx-auto mt-12 grid max-w-[640px] grid-cols-3 items-end gap-3 sm:gap-5" aria-label="{{ __('Leaderboard') }}">
                    @foreach ($podiumEntries as $index => $entry)
                        @php
                            $rank = $index + 1;
                            [$order, $height, $pillar, $px] = $pillars[$rank];
                            $me = (bool) $entry['is_me'];
                        @endphp
                        <li class="flex min-w-0 flex-col items-center gap-2 {{ $order }}">
                            @if ($rank === 1)<x-ui.icon name="trophy" class="h-7 w-7 text-gold" />@endif
                            <x-ui.avatar :initials="$initialsOf($entry['name'])" :size="$px" :me="$me" class="{{ $rank === 1 || $me ? 'shadow-[0_0_0_3px_var(--gold)]' : 'shadow-[0_0_0_2px_rgb(255_255_255/0.4)]' }}" />
                            <span dir="auto" class="max-w-full truncate text-[15px] font-semibold leading-tight {{ $me ? 'text-gold' : '' }}">{{ $me ? __('You') : $entry['name'] }}</span>
                            <span class="text-[13px] leading-none tabular-nums text-white/75">{{ __(':count points', ['count' => number_format($entry['points'])]) }}</span>
                            <div class="mt-2 flex w-full items-start justify-center rounded-t-[48px] pt-6 {{ $height }} {{ $pillar }}">
                                <span class="text-[34px] font-semibold leading-none tabular-nums">{{ $rank }}</span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="h-16"></div>
            @endif
        </div>
    </section>

    <div class="mx-auto grid max-w-[1040px] gap-8 px-4 pb-20 pt-10 sm:px-8 lg:grid-cols-12">
        <div class="min-w-0 lg:col-span-7">
            @if ($listEntries || ! $hasPodium)
                <div class="card-lift rounded-[28px] p-3">
                    <ol class="flex flex-col">
                        @forelse ($listEntries as $entry)
                            <li @class(['flex min-h-[60px] items-center gap-4 rounded-2xl px-4', 'wash-gold frame-gold' => $entry['is_me'], 'border-b border-line last:border-b-0' => ! $entry['is_me']])>
                                <b @class(['w-8 text-center text-[17px] font-semibold tabular-nums', 'text-gold-x' => $entry['rank'] <= 3, 'text-ink2' => $entry['rank'] > 3])>{{ $entry['rank'] }}</b>
                                <x-ui.avatar :initials="$initialsOf($entry['name'])" size="m" :me="$entry['is_me']" />
                                <div class="min-w-0 flex-1">
                                    <p dir="auto" class="truncate font-semibold">{{ $entry['name'] }}@if ($entry['is_me']) · {{ __('You') }}@endif</p>
                                    <p class="text-[13px] text-ink2">{{ __('Level :level', ['level' => $entry['level']]) }}</p>
                                </div>
                                <p class="font-semibold tabular-nums">{{ __(':count points', ['count' => number_format($entry['points'])]) }}</p>
                            </li>
                        @empty
                            @unless ($hasPodium)
                                <li class="p-10 text-center text-[14px] text-ink2">
                                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-gold-t text-gold-x"><x-ui.icon name="trophy" class="h-7 w-7" /></span>
                                    <p class="mt-4 text-[15px]">{{ __('No one is on the board yet. Complete a lesson to get on it!') }}</p>
                                    <a href="{{ route('dashboard') }}" class="btn-gold mt-5 inline-flex min-h-[48px] items-center rounded-full px-7 text-[15px] font-semibold no-underline {{ $focus }}">{{ __('Continue') }}</a>
                                </li>
                            @endunless
                        @endforelse
                    </ol>
                </div>
            @endif
            <p class="mt-4 text-[13.5px] text-ink2">{{ __('Others only see your first name and last initial.') }}
                <a href="{{ route('account') }}" class="font-medium text-[var(--accent-ink)]">{{ __('Show me on the leaderboard') }}</a></p>
        </div>

        {{-- Your level, from GamificationService::summary(). --}}
        <aside class="min-w-0 lg:col-span-5">
            <section class="card-lift rounded-[28px] p-6">
                <div class="flex items-center gap-5">
                    <x-ui.ring :value="$progress['level_progress_percent']" :size="96" :stroke="9" tone="gold" :label="__(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1])">
                        <span class="text-[26px] font-semibold tabular-nums">{{ $progress['level'] }}</span>
                    </x-ui.ring>
                    <div class="min-w-0 flex-1">
                        <p class="text-[22px] font-semibold leading-snug">{{ __('Level :level', ['level' => $progress['level']]) }}</p>
                        <p class="text-[14px] text-ink2 tabular-nums">{{ __(':count points', ['count' => number_format($progress['points'])]) }}</p>
                    </div>
                </div>
                <x-ui.meter class="mt-5" :value="max(2, $progress['level_progress_percent'])" tone="gold" :label="__(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1])" />
                <p class="mt-2 text-[13.5px] text-ink2">{{ __(':count points to level :level', ['count' => $progress['points_to_next_level'], 'level' => $progress['level'] + 1]) }}</p>
                @if ($progress['current_streak'] > 0)
                    <div class="mt-5 flex items-center gap-3 rounded-2xl bg-flame-t px-4 py-3 text-flame-x">
                        <x-ui.icon name="flame" class="h-5 w-5" /><span class="text-[14.5px] font-semibold">{{ __(':count-day streak', ['count' => $progress['current_streak']]) }}</span>
                    </div>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.learner>
