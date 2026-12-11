<x-layouts.learner :title="__('Experts')">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $tz = auth()->user()->timezone;
        $when = fn (string $iso): string => \Illuminate\Support\Carbon::parse($iso)->timezone($tz)->locale(app()->getLocale())->translatedFormat('D j M · H:i');
        $statusLabel = [
            'requested' => __('Waiting for the expert'),
            'confirmed' => __('Confirmed'),
            'declined' => __('Declined'),
            'cancelled' => __('Cancelled'),
        ];
    @endphp
    {{-- F-110 expert booking: free one-to-one sessions. The learner requests a time, the expert confirms or declines. --}}
    <div class="mx-auto max-w-[960px] px-4 pb-20 pt-8 sm:px-8">
        <header>
            <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('One-to-one sessions') }}</p>
            <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('Book an expert') }}</h1>
            <p class="mt-2 max-w-[640px] text-[15.5px] text-ink2">{{ __('Choose a teacher and a free time, and say what you would like help with. The teacher confirms or declines your request. Sessions are free for now.') }}</p>
        </header>

        <section class="mt-8" aria-labelledby="my-bookings">
            <h2 id="my-bookings" class="text-[20px] font-semibold">{{ __('My bookings') }}</h2>
            <ul class="mt-3 space-y-3" data-testid="my-bookings">
                @forelse ($bookings as $b)
                    <li class="card-lift flex flex-wrap items-center gap-4 rounded-[20px] p-4" data-testid="booking-{{ $b['id'] }}" data-status="{{ $b['status'] }}">
                        <span class="min-w-0 flex-1">
                            <span class="block text-[16px] font-semibold">{{ $b['expert']['name'] }} · <bdi>{{ $when($b['starts_at']) }}</bdi></span>
                            <span class="block text-[14px] text-ink2" dir="auto">{{ $b['topic'] }}</span>
                            <span class="mt-1 block text-[13.5px] font-semibold {{ $b['status'] === 'confirmed' ? 'text-ok' : ($b['status'] === 'requested' ? 'text-gold-d' : 'text-ink2') }}">{{ $statusLabel[$b['status']] ?? $b['status'] }}@if ($b['decline_reason']): <span class="font-normal" dir="auto">{{ $b['decline_reason'] }}</span>@endif</span>
                        </span>
                        @if ($b['is_joinable'])
                            <a href="{{ route('expert-bookings.join', $b['id']) }}" target="_blank" rel="noopener" class="btn-gold inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('Join') }}</a>
                        @endif
                        @if ($b['can_cancel'])
                            <form method="POST" action="{{ route('expert-bookings.cancel', $b['id']) }}" onsubmit="return confirm(@js(__('Cancel this booking?')))">
                                @csrf
                                <button type="submit" class="btn-outline inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold {{ $focus }}">{{ __('Cancel') }}</button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="text-[14.5px] text-ink2">{{ __('No bookings yet.') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="mt-10" aria-labelledby="experts-heading">
            <h2 id="experts-heading" class="text-[20px] font-semibold">{{ __('Experts with free times') }}</h2>
            <ul class="mt-3 grid gap-4 sm:grid-cols-2">
                @forelse ($experts as $e)
                    <li>
                        <a href="{{ route('experts.show', $e['id']) }}" class="card-lift flex h-full items-start gap-4 rounded-[24px] p-5 text-ink no-underline {{ $focus }}" data-testid="expert-{{ $e['id'] }}">
                            <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-[var(--accent-tint)] text-[18px] font-semibold text-[var(--accent-ink)]" aria-hidden="true">{{ mb_substr($e['name'], 0, 1) }}</span>
                            <span class="min-w-0">
                                <span class="block text-[16px] font-semibold">{{ $e['name'] }}</span>
                                @if ($e['headline'])<span class="block text-[14px] text-ink2" dir="auto">{{ $e['headline'] }}</span>@endif
                                <span class="mt-1 block text-[13.5px] font-medium text-[var(--accent-ink)]">{{ trans_choice(':count free time|:count free times', $e['open_slots'], ['count' => $e['open_slots']]) }} · {{ __('Next') }}: <bdi>{{ $when($e['next_slot_at']) }}</bdi></span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="text-[14.5px] text-ink2 sm:col-span-2" data-testid="experts-empty">{{ __('No expert has free times right now. Please look again later.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.learner>
