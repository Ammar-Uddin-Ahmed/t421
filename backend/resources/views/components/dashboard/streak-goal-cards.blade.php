@props(['streakCard', 'dailyGoal', 'streak' => 0, 'quiet' => false, 'startHref' => null])
{{-- Web-2 "Streak" card and the "Daily goal" card. Quiet mode hides the Streak card (a streak is a reminder); the Daily goal ring stays
     because it is plain progress, with no praise or reminder text. Data comes from GamificationService::weekCard() and dailyGoal(). --}}
@unless ($quiet)
    <x-ui.card>
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-[17px] font-semibold">{{ __('Streak') }}</h2>
            <x-ui.chip :tone="$streak > 0 ? 'flame' : 'dim'" icon="flame">{{ __(':count-day streak', ['count' => $streak]) }}</x-ui.chip>
        </div>
        <x-ui.streak-week class="mt-4" :days="$streakCard['days']" :label="__('Streak')" />
        @if ($streakCard['graceSentence'])
            <p class="mt-3.5 text-[13.5px] leading-snug text-ink2">{{ $streakCard['graceSentence'] }}</p>
        @endif
    </x-ui.card>
@endunless

<x-ui.card>
    <div class="flex items-center gap-[18px]">
        <x-ui.ring :value="min($dailyGoal['done'], $dailyGoal['target'])" :max="max(1, $dailyGoal['target'])" :size="84" :stroke="8" tone="teal" :label="__('Daily goal')">
            <span class="text-[17px] font-semibold tabular-nums"><bdi>{{ $dailyGoal['done'] }}/{{ $dailyGoal['target'] }}</bdi></span>
        </x-ui.ring>
        <div class="min-w-0 flex-1">
            <h2 class="text-[17px] font-semibold">{{ __('Daily goal') }}</h2>
            <p class="text-[14px] text-ink2">{{ $dailyGoal['remaining'] > 0 ? trans_choice(':count phrase left|:count phrases left', $dailyGoal['remaining'], ['count' => $dailyGoal['remaining']]) : __('Daily goal reached') }}</p>
        </div>
    </div>
    @if ($startHref && $dailyGoal['remaining'] > 0)
        <x-ui.button variant="gold" press full class="mt-5" :href="$startHref">{{ __("Start today's phrases") }}</x-ui.button>
    @endif
</x-ui.card>
