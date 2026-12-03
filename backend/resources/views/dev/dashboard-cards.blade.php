<x-layouts.app title="Dashboard cards (dev)">
    <div class="mx-auto max-w-sm px-4 py-8 sm:px-6">
        <p class="mb-4 text-[14px] text-ink2">Dev preview with fixture data. Nothing here is real.</p>
        <div class="space-y-6">
            <x-dashboard.streak-goal-cards :streak-card="$streakCard" :daily-goal="$dailyGoal" :streak="$streak" :quiet="$quiet" />
        </div>
    </div>
</x-layouts.app>
