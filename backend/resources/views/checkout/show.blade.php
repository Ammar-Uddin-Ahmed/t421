<x-layouts.app :title="__('Checkout')">
    @php($isQuran = $order->course->track->isQuran())
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        <a href="{{ route('courses.show', $order->course) }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-ink"><x-lisan-icon name="chevron" class="h-4 w-4 rotate-180" />{{ __('Back to course') }}</a>
        <h1 class="mt-3 text-2xl font-extrabold">{{ __('Checkout') }}</h1>

        @if ($lastFailed)
            <div class="mt-4 rounded-lg border border-danger/20 bg-danger/10 px-4 py-3 text-sm text-danger">
                {{ __('Your last payment attempt was not completed') }}@if ($lastFailed->failure_reason): {{ $lastFailed->failure_reason }}@endif. {{ __('Please try again or use another method.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.pay', $order) }}" class="mt-6 grid gap-8 lg:grid-cols-5" x-data="{ method: '{{ old('method', 'mada') }}' }">
            @csrf
            <div class="space-y-6 lg:col-span-3">
                <section class="card p-6">
                    <h2 class="font-bold">{{ __('Payment method') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ $usesAlinmaGateway ? __('You will be redirected to the secure Alinma Pay page to complete your payment.') : __('You will be redirected to our test payment page to complete your payment. No real money is charged.') }}</p>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ([
                            'mada' => ['mada', __('mada debit card'), 'bg-[#1d3c6e]'],
                            'visa' => ['VISA', __('Visa credit / debit'), 'bg-[#1a1f71]'],
                            'mastercard' => ['MC', __('Mastercard'), 'bg-[#eb001b]'],
                            'applepay' => ['Apple Pay', __('Apple Pay'), 'bg-black'],
                        ] as $value => [$mark, $label, $bg])
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border p-4 transition" :class="method === '{{ $value }}' ? 'border-brand-700 bg-brand-50 ring-1 ring-brand-700' : 'border-sand-300 hover:bg-sand-50'">
                                <input type="radio" name="method" value="{{ $value }}" x-model="method" class="sr-only">
                                <span class="flex h-8 w-12 items-center justify-center rounded-md text-xs font-bold text-white {{ $bg }}">{{ $mark }}</span>
                                <span class="text-sm font-medium">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('method')<p class="mt-2 text-xs text-danger">{{ $message }}</p>@enderror
                </section>

                <section class="card p-6">
                    <h2 class="font-bold">{{ __('Billing details') }}</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="text-muted">{{ __('Name') }}</dt><dd class="font-medium">{{ auth()->user()->name }}</dd></div>
                        <div><dt class="text-muted">{{ __('Email') }}</dt><dd class="font-medium">{{ auth()->user()->email }}</dd></div>
                    </dl>
                    <p class="mt-3 text-xs text-muted">{{ __('A VAT invoice will be emailed and available in your account after payment. Need a company VAT number on it? Add it in your account settings first.') }}</p>
                </section>
            </div>

            <aside class="lg:col-span-2">
                <div class="card p-6 lg:sticky lg:top-24">
                    <x-track-badge :track="$order->course->track" />
                    <h2 class="mt-3 font-bold">{{ $order->course->tr('title') }}</h2>
                    <p class="text-sm text-muted">{{ $order->cohort->name }} · {{ $order->cohort->scheduleLabel() }}</p>
                    @if ($order->cohort->tutor)<p class="mt-1 text-sm text-muted">{{ __('Tutor') }}: {{ $order->cohort->tutor->name }}</p>@endif

                    <dl class="mt-5 space-y-2 border-t border-sand-200 pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">{{ __('Subtotal') }}</dt><dd><x-money :amount="$order->subtotal" /></dd></div>
                        <div class="flex justify-between"><dt class="text-muted">{{ __('VAT (:rate%)', ['rate' => rtrim(rtrim((string) $order->vat_rate, '0'), '.')]) }}</dt><dd><x-money :amount="$order->vat_amount" /></dd></div>
                        <div class="flex justify-between border-t border-sand-200 pt-3 text-base font-extrabold"><dt>{{ __('Total') }}</dt><dd><x-money :amount="$order->total" /></dd></div>
                    </dl>

                    <label class="mt-5 flex items-start gap-2 text-xs text-muted">
                        <input type="checkbox" name="accept_terms" value="1" class="mt-0.5 rounded border-sand-300" @checked(old('accept_terms'))>
                        <span>{{ __('I agree to the terms of service and refund policy.') }}</span>
                    </label>
                    @error('accept_terms')<p class="mt-1 text-xs text-danger">{{ __('Please accept the terms to continue.') }}</p>@enderror

                    <button class="btn btn-lg mt-4 w-full {{ $isQuran ? 'btn-quran' : 'btn-pro' }}"><x-lisan-icon name="lock" class="h-4 w-4" />{{ __('Pay :amount', ['amount' => number_format((float) $order->total, 2).' SAR']) }}</button>
                    <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-muted"><x-lisan-icon name="shield" class="h-4 w-4" />{{ $usesAlinmaGateway ? __('Secured by Alinma Pay') : __('Test payment mode') }}</p>
                    <p class="mt-1 text-center text-[11px] text-muted">{{ __('Order') }} {{ $order->number }}</p>
                </div>
            </aside>
        </form>
    </div>
</x-layouts.app>
