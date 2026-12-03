<x-layouts.app :title="__('Checkout')">
    @php($isQuran = $order->course->track->isQuran())
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-8">
        <a href="{{ route('courses.show', $order->course) }}" class="inline-flex min-h-[44px] items-center gap-1 text-sm text-ink2 no-underline hover:text-ink"><x-ui.icon name="back" class="h-4 w-4" />{{ __('Back to course') }}</a>
        <h1 class="mt-1 text-[30px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Checkout') }}</h1>

        @if ($lastFailed)
            <div role="alert" class="mt-4 flex items-start gap-2 rounded-2xl bg-bad-t px-4 py-3 text-sm font-medium text-bad">
                <x-ui.icon name="info" class="mt-0.5 h-4 w-4" />
                <span>{{ __('Your last payment attempt was not completed') }}@if ($lastFailed->failure_reason): {{ $lastFailed->failure_reason }}@endif. {{ __('Please try again or use another method.') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.pay', $order) }}" class="mt-6 grid gap-8 lg:grid-cols-5">
            @csrf
            <div class="space-y-6 lg:col-span-3">
                <x-ui.card class="p-6">
                    <fieldset>
                        <legend class="text-[17px] font-semibold">{{ __('Payment method') }}</legend>
                        <p class="mt-1 text-[13.5px] text-ink2">{{ $usesAlinmaGateway ? __('You will be redirected to the secure Alinma Pay page to complete your payment.') : __('You will be redirected to our test payment page to complete your payment. No real money is charged.') }}</p>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            {{-- Payment brand marks: third-party brand colours, kept in this one list. --}}
                            @foreach ([
                                'mada' => ['mada', __('mada debit card'), 'bg-[#1d3c6e]'],
                                'visa' => ['VISA', __('Visa credit / debit'), 'bg-[#1a1f71]'],
                                'mastercard' => ['MC', __('Mastercard'), 'bg-[#eb001b]'],
                                'applepay' => ['Apple Pay', __('Apple Pay'), 'bg-black'],
                            ] as $value => [$mark, $label, $brandBackground])
                                <x-ui.radio-option name="method" :value="$value" :label="$label" :checked="old('method', 'mada') === $value">
                                    <x-slot:mark><span aria-hidden="true" dir="ltr" class="flex h-8 min-w-12 flex-none items-center justify-center rounded-md px-1 text-[11px] font-bold text-white {{ $brandBackground }}">{{ $mark }}</span></x-slot:mark>
                                </x-ui.radio-option>
                            @endforeach
                        </div>
                        @error('method')<p class="mt-2 flex items-start gap-1.5 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ $message }}</p>@enderror
                    </fieldset>
                </x-ui.card>

                <x-ui.card class="p-6">
                    <h2 class="text-[17px] font-semibold">{{ __('Billing details') }}</h2>
                    <dl class="mt-3 grid gap-3 text-[15px] sm:grid-cols-2">
                        <div><dt class="text-[13.5px] text-ink2">{{ __('Name') }}</dt><dd class="font-medium">{{ auth()->user()->name }}</dd></div>
                        <div><dt class="text-[13.5px] text-ink2">{{ __('Email') }}</dt><dd class="font-medium"><bdi>{{ auth()->user()->email }}</bdi></dd></div>
                    </dl>
                    <p class="mt-3 text-[13.5px] text-ink2">{{ __('A VAT invoice will be emailed and available in your account after payment. Need a company VAT number on it? Add it in your account settings first.') }}</p>
                </x-ui.card>
            </div>

            <aside class="lg:col-span-2">
                <x-ui.card class="p-6 lg:sticky lg:top-24">
                    <x-track-badge :track="$order->course->track" />
                    <h2 class="mt-3 text-[17px] font-semibold">{{ $order->course->tr('title') }}</h2>
                    <p class="text-[13.5px] text-ink2">{{ $order->cohort->name }} · {{ $order->cohort->scheduleLabel() }}</p>
                    @if ($order->cohort->tutor)<p class="mt-1 text-[13.5px] text-ink2">{{ __('Tutor') }}: {{ $order->cohort->tutor->name }}</p>@endif

                    <dl class="mt-5 space-y-2 border-t border-line pt-4 text-[15px]">
                        <div class="flex justify-between"><dt class="text-ink2">{{ __('Subtotal') }}</dt><dd class="tabular-nums"><x-money :amount="$order->subtotal" /></dd></div>
                        <div class="flex justify-between"><dt class="text-ink2">{{ __('VAT (:rate%)', ['rate' => rtrim(rtrim((string) $order->vat_rate, '0'), '.')]) }}</dt><dd class="tabular-nums"><x-money :amount="$order->vat_amount" /></dd></div>
                        <div class="flex justify-between border-t border-line pt-3 text-lg font-semibold"><dt>{{ __('Total') }}</dt><dd class="tabular-nums"><x-money :amount="$order->total" /></dd></div>
                    </dl>

                    <label class="mt-5 flex min-h-[44px] cursor-pointer items-start gap-2.5 text-[13.5px] text-ink2">
                        <input type="checkbox" name="accept_terms" value="1" class="mt-0.5 h-5 w-5 flex-none rounded accent-[var(--teal)]" @checked(old('accept_terms'))>
                        <span>{{ __('I agree to the terms of service and refund policy.') }}</span>
                    </label>
                    @error('accept_terms')<p class="mt-1 flex items-start gap-1.5 text-[13.5px] font-medium text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ __('Please accept the terms to continue.') }}</p>@enderror

                    <x-ui.button type="submit" size="lg" press full class="mt-4" :variant="$isQuran ? 'em' : 'primary'" icon="lock">{{ __('Pay :amount', ['amount' => number_format((float) $order->total, 2).' SAR']) }}</x-ui.button>
                    <p class="mt-3 flex items-center justify-center gap-1.5 text-[13px] text-ink2"><x-ui.icon name="shield" class="h-4 w-4" />{{ $usesAlinmaGateway ? __('Secured by Alinma Pay') : __('Test payment mode') }}</p>
                    <p class="mt-1 text-center text-[13px] text-ink2">{{ __('Order') }} <bdi>{{ $order->number }}</bdi></p>
                </x-ui.card>
            </aside>
        </form>
    </div>
</x-layouts.app>
