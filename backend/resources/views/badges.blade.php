<x-layouts.learner :title="__('My badges')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $earnedCount = collect($badges)->where('earned', true)->count();
    @endphp
    {{-- Badges (F-080): milestones for effort. Never taken away; locked badges show what to do next, without pressure. --}}
    <div class="mx-auto max-w-[960px] px-4 pb-20 pt-8 sm:px-8">
        <header>
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __(':earned of :total earned', ['earned' => $earnedCount, 'total' => count($badges)]) }}</p>
            <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('My badges') }}</h1>
        </header>

        <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($badges as $badge)
                <li class="{{ $badge['earned'] ? 'wash-gold frame-gold' : 'card-lift' }} flex items-start gap-4 rounded-[24px] p-5" data-testid="badge-{{ $badge['code'] }}" data-earned="{{ $badge['earned'] ? 'true' : 'false' }}">
                    <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl {{ $badge['earned'] ? 'bg-gold-t text-gold-x' : 'bg-paper text-ink2' }}" aria-hidden="true"><x-ui.icon name="award" class="h-6 w-6" /></span>
                    <span class="min-w-0">
                        <span class="block text-[16px] font-semibold">{{ $badge['title'] }}</span>
                        <span class="block text-[14px] text-ink2">{{ $badge['description'] }}</span>
                        <span class="mt-1 block text-[13px] font-medium {{ $badge['earned'] ? 'text-gold-d' : 'text-ink2' }}">{{ $badge['earned'] ? __('Earned') : __('Not yet') }}</span>
                    </span>
                </li>
            @endforeach
        </ul>

        <a href="{{ route('dashboard') }}" class="btn-outline mt-8 inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Back to my dashboard') }}</a>
    </div>
</x-layouts.learner>
