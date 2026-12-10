<x-layouts.app :title="__('Checkout')">
    @php
        $isQuran = $order->course->track->isQuran();
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    @endphp
    {{-- Checkout (design v5): steps, payment-method chips and billing on one side; the order summary card with the arch
         cover, totals, terms and the pay button on the other. Test mode stays clearly labelled. --}}
    <section class="wash-accent border-b border-line">
        <div class="mx-auto flex max-w-[1240px] flex-col gap-6 px-4 pb-10 pt-6 sm:px-8 md:flex-row md:items-end md:justify-between">
            <div class="flex flex-col items-start">
                <a href="{{ route('courses.show', $order->course) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] text-ink2 no-underline hover:text-ink"><x-ui.icon name="back" class="h-4 w-4 rtl:rotate-180" />{{ __('Back to course') }}</a>
                <p class="ornament ornament-start mt-2 text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('Secure checkout') }}</p>
                <h1 class="mt-2 text-[36px] font-semibold leading-[1.1] tracking-[-0.025em] sm:text-[42px]">{{ __('Checkout') }}</h1>
            </div>
            <ol class="flex items-center gap-2 text-[13.5px] font-medium" aria-label="{{ __('Progress') }}">
                <li class="flex items-center gap-2"><span class="grid h-8 w-8 place-items-center rounded-full bg-ok-t text-ok"><x-ui.icon name="check" class="h-4 w-4" /></span>{{ __('Cohort') }}</li>
                <li aria-hidden="true" class="h-px w-6 bg-[var(--gold)]"></li>
                <li class="flex items-center gap-2" aria-current="step"><span class="btn-gold grid h-8 w-8 place-items-center rounded-full text-[13px] font-bold">2</span>{{ __('Payment') }}</li>
                <li aria-hidden="true" class="h-px w-6 bg-line2"></li>
                <li class="flex items-center gap-2 text-ink2"><span class="grid h-8 w-8 place-items-center rounded-full bg-card text-[13px] font-bold shadow-[inset_0_0_0_1.5px_var(--line2)]">3</span>{{ __('Enrolled') }}</li>
            </ol>
        </div>
    </section>

    <div class="mx-auto max-w-[1240px] px-4 py-10 sm:px-8">
        @if ($lastFailed)
            <div role="alert" class="mb-6 flex items-start gap-2 rounded-2xl bg-bad-t px-4 py-3 text-sm font-medium text-bad">
                <x-ui.icon name="info" class="mt-0.5 h-4 w-4" />
                <span>{{ __('Your last payment attempt was not completed') }}@if ($lastFailed->failure_reason): {{ $lastFailed->failure_reason }}@endif. {{ __('Please try again or use another method.') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.pay', $order) }}" class="grid gap-8 lg:grid-cols-12">
            @csrf
            <div class="flex flex-col gap-6 lg:col-span-7">
                <section class="card-lift rounded-[28px] p-6 sm:p-8">
                    <fieldset>
                        <legend class="flex items-center gap-3 text-[19px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="card" class="h-5 w-5" /></span>{{ __('Payment method') }}</legend>
                        <p class="mt-3 text-[14px] leading-relaxed text-ink2">{{ $usesAlinmaGateway ? __('You will be redirected to the secure Alinma Pay page to complete your payment.') : __('You will be redirected to our test payment page to complete your payment. No real money is charged.') }}</p>
                        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {{-- Payment brand marks: third-party brand colours, kept in this one list. --}}
                            @foreach ([
                                'mada' => ['mada', __('mada debit card'), 'bg-[#1d3c6e]'],
                                'visa' => ['VISA', __('Visa credit / debit'), 'bg-[#1a1f71]'],
                                'mastercard' => ['MC', __('Mastercard'), 'bg-[#eb001b]'],
                                'applepay' => ['Apple Pay', __('Apple Pay'), 'bg-black'],
                            ] as $value => [$mark, $label, $brandBackground])
                                <label class="relative flex min-h-[112px] cursor-pointer flex-col items-start justify-between gap-3 rounded-[20px] bg-card p-4 shadow-[inset_0_0_0_1.5px_var(--line)] transition hover:shadow-[inset_0_0_0_1.5px_var(--gold)] has-[:checked]:bg-[var(--accent-t)] has-[:checked]:shadow-[inset_0_0_0_2px_var(--accent)] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--accent)] has-[:focus-visible]:ring-offset-2">
                                    <input type="radio" name="method" value="{{ $value }}" class="peer sr-only" @checked(old('method', 'mada') === $value)>
                                    <span aria-hidden="true" dir="ltr" class="flex h-8 min-w-12 items-center justify-center rounded-md px-1.5 text-[11px] font-bold text-white {{ $brandBackground }}">{{ $mark }}</span>
                                    <span class="text-[13.5px] font-semibold leading-snug">{{ $label }}</span>
                                    <span aria-hidden="true" class="absolute end-3 top-3 grid h-6 w-6 place-items-center rounded-full bg-card text-transparent shadow-[inset_0_0_0_1.5px_var(--line2)] peer-checked:bg-[var(--accent)] peer-checked:text-white peer-checked:shadow-none"><x-ui.icon name="check" class="h-3.5 w-3.5" /></span>
                                </label>
                            @endforeach
                        </div>
                        @error('method')<p class="mt-3 flex items-start gap-1.5 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ $message }}</p>@enderror
                    </fieldset>
                </section>

                <section class="card-lift rounded-[28px] p-6 sm:p-8">
                    <h2 class="flex items-center gap-3 text-[19px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="receipt" class="h-5 w-5" /></span>{{ __('Billing details') }}</h2>
                    <dl class="mt-5 grid gap-4 text-[15px] sm:grid-cols-2">
                        <div class="rounded-2xl bg-sunk px-4 py-3"><dt class="text-[13px] text-ink2">{{ __('Name') }}</dt><dd class="font-medium">{{ auth()->user()->name }}</dd></div>
                        <div class="rounded-2xl bg-sunk px-4 py-3"><dt class="text-[13px] text-ink2">{{ __('Email') }}</dt><dd class="truncate font-medium"><bdi>{{ auth()->user()->email }}</bdi></dd></div>
                    </dl>
                    <p class="mt-4 text-[13.5px] leading-relaxed text-ink2">{{ __('A VAT invoice will be emailed and available in your account after payment. Need a company VAT number on it? Add it in your account settings first.') }}</p>
                </section>
            </div>

            <aside class="lg:col-span-5">
                <div class="card-lift overflow-hidden rounded-[28px] lg:sticky lg:top-28">
                    <div class="px-4 pt-4">
                        <div @class(['arch-sm frame-gold relative flex h-36 items-center justify-center overflow-hidden px-6 text-center', 'bg-em-t text-em-x' => $isQuran, 'bg-teal-t text-teal-x' => ! $isQuran])>
                            <x-star-pattern class="opacity-60" />
                            <span lang="ar" class="relative pt-6 font-arabic text-[24px] font-bold leading-snug"><bdi>{{ $order->course->title_ar }}</bdi></span>
                        </div>
                    </div>
                    <div class="p-6 sm:p-7">
                        <p class="text-[13px] font-semibold uppercase tracking-[0.08em] text-ink2">{{ __('Order summary') }}</p>
                        <div class="mt-3"><x-track-badge :track="$order->course->track" /></div>
                        <h2 class="mt-3 text-[20px] font-semibold leading-snug">{{ $order->course->tr('title') }}</h2>
                        <p class="mt-1 text-[14px] text-ink2">{{ $order->cohort->name }} · {{ $order->cohort->scheduleLabel() }}</p>
                        @if ($order->cohort->tutor)
                            <p class="mt-3 flex items-center gap-2.5 text-[14px]"><x-ui.avatar :initials="$order->cohort->tutor->initials()" size="s" /><span><span class="text-ink2">{{ __('Tutor') }}:</span> <span class="font-medium">{{ $order->cohort->tutor->name }}</span></span></p>
                        @endif

                        <dl class="mt-6 space-y-2.5 border-t border-dashed border-line2 pt-5 text-[15px]">
                            @if (bccomp((string) $order->discount_amount, '0', 2) > 0)
                                <div class="flex justify-between gap-4"><dt class="text-ink2">{{ __('Course fee') }}</dt><dd class="tabular-nums"><x-money :amount="$order->list_price" /></dd></div>
                                <div class="flex justify-between gap-4" data-scholarship-discount><dt class="text-ok">{{ __('Scholarship (:percent%)', ['percent' => $order->scholarship?->percent]) }}</dt><dd class="tabular-nums text-ok">−<x-money :amount="$order->discount_amount" /></dd></div>
                            @endif
                            <div class="flex justify-between gap-4"><dt class="text-ink2">{{ __('Subtotal') }}</dt><dd class="tabular-nums"><x-money :amount="$order->subtotal" /></dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-ink2">{{ __('VAT (:rate%)', ['rate' => rtrim(rtrim((string) $order->vat_rate, '0'), '.')]) }}</dt><dd class="tabular-nums"><x-money :amount="$order->vat_amount" /></dd></div>
                            <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3"><dt class="text-[16px] font-semibold">{{ __('Total') }}</dt><dd class="text-[26px] font-semibold tabular-nums"><x-money :amount="$order->total" /></dd></div>
                        </dl>

                        <label class="mt-5 flex min-h-[44px] cursor-pointer items-start gap-2.5 text-[13.5px] text-ink2">
                            <input type="checkbox" name="accept_terms" value="1" class="mt-0.5 h-5 w-5 flex-none rounded accent-[var(--accent)]" @checked(old('accept_terms'))>
                            <span>{{ __('I agree to the terms of service and refund policy.') }}</span>
                        </label>
                        @error('accept_terms')<p class="mt-1 flex items-start gap-1.5 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ __('Please accept the terms to continue.') }}</p>@enderror

                        <button type="submit" class="btn-gold mt-4 flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full px-6 text-[16px] font-semibold {{ $focus }}"><x-ui.icon name="lock" class="h-5 w-5" />{{ __('Pay :amount', ['amount' => number_format((float) $order->total, 2).' SAR']) }}</button>
                        <p @class(['mt-4 flex items-center justify-center gap-1.5 rounded-full px-3 py-1.5 text-[13px] font-medium', 'text-ink2' => $usesAlinmaGateway, 'bg-gold-t text-gold-x' => ! $usesAlinmaGateway])><x-ui.icon name="shield" class="h-4 w-4" />{{ $usesAlinmaGateway ? __('Secured by Alinma Pay') : __('Test payment mode') }}</p>
                        <p class="mt-2 text-center text-[13px] text-ink2">{{ __('Order') }} <bdi>{{ $order->number }}</bdi></p>
                    </div>
                </div>
            </aside>
        </form>
    </div>
</x-layouts.app>
