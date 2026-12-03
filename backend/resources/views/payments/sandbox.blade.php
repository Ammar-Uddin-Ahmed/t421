@php($method = $payment->method ?? \App\Enums\PaymentMethod::Mada)
<x-layouts.app :title="__('Test payment page')" :bare="true">
    {{-- Simulated hosted payment page. When PAYMENT_GATEWAY=alinma the customer sees Alinma Pay's own page here instead. --}}
    <div class="min-h-screen bg-sunk py-10">
        <div class="mx-auto max-w-md px-4">
            <div role="note" class="mb-4 flex items-center justify-center gap-2 rounded-2xl bg-gold-t px-4 py-2 text-center text-[13px] font-semibold text-gold-x"><x-ui.icon name="info" class="h-4 w-4" />{{ __('TEST MODE — simulated payment page. No real money is charged.') }}</div>
            <div class="overflow-hidden rounded-[24px] border border-line bg-card">
                <div class="flex items-center justify-between gap-3 bg-ink-surface px-6 py-4 text-white">
                    <span><span class="block text-base font-semibold">{{ __('Sandbox payment gateway') }}</span><span class="block text-[13px] text-white/75">{{ __('Simulates the hosted payment page') }}</span></span>
                    <span class="flex items-center gap-1 text-[13px] text-white/80"><x-ui.icon name="lock" class="h-4 w-4" />{{ __('Secure checkout') }}</span>
                </div>
                <div class="border-b border-line px-6 py-4">
                    <p class="text-[13px] text-ink2">{{ config('lisan.seller.name') }}</p>
                    <p class="text-sm font-medium">{{ $payment->order->course->tr('title') }}</p>
                    <p class="mt-1 text-[32px] font-semibold leading-[1.1] tabular-nums"><x-money :amount="$payment->amount" /></p>
                </div>
                <form method="POST" action="{{ $processUrl }}" class="space-y-4 px-6 py-5">
                    @csrf
                    <input type="hidden" name="method" value="{{ $method->value }}">
                    <p class="text-sm text-ink2">{{ __('Paying with') }} <span class="font-semibold text-ink">{{ $method->label() }}</span></p>

                    @if ($method === \App\Enums\PaymentMethod::ApplePay)
                        <div class="rounded-xl bg-black py-3 text-center text-sm font-semibold text-white">{{ __('Pay with Apple Pay') }}</div>
                    @else
                        @php($cardInput = 'min-h-[52px] w-full rounded-2xl border-0 bg-card px-4 font-mono text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
                        <div class="space-y-3">
                            <div class="flex flex-col gap-1.5"><label for="card-number" class="text-[14px] font-semibold">{{ __('Card number') }}</label><input id="card-number" class="{{ $cardInput }}" value="4111 1111 1111 1111" dir="ltr"></div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="flex flex-col gap-1.5"><label for="card-expiry" class="text-[14px] font-semibold">{{ __('Expiry') }}</label><input id="card-expiry" class="{{ $cardInput }}" value="12/29" dir="ltr"></div>
                                <div class="flex flex-col gap-1.5"><label for="card-cvv" class="text-[14px] font-semibold">CVV</label><input id="card-cvv" class="{{ $cardInput }}" value="123" dir="ltr"></div>
                            </div>
                        </div>
                    @endif

                    <x-ui.button type="submit" name="outcome" value="approve" variant="ink" size="lg" full>{{ __('Pay now') }} · <x-money :amount="$payment->amount" /></x-ui.button>
                    <x-ui.button type="submit" name="outcome" value="decline" variant="quiet" full class="!text-bad">{{ __('Simulate declined card') }}</x-ui.button>
                    @if ($cancelUrl)<a href="{{ $cancelUrl }}" class="flex min-h-[44px] items-center justify-center text-[13px] text-ink2 underline">{{ __('Cancel and return to merchant') }}</a>@endif
                </form>
            </div>
            <p class="mt-4 text-center text-[13px] text-ink2">{{ __('Payment reference') }}: <bdi>{{ $payment->gateway_reference }}</bdi></p>
        </div>
    </div>
</x-layouts.app>
