@php($method = $payment->method ?? \App\Enums\PaymentMethod::Mada)
<x-layouts.app :title="__('Test payment page')" :bare="true">
    {{-- Simulated hosted payment page. When PAYMENT_GATEWAY=alinma the customer sees Alinma Pay's own page here instead.
         Design v5: a striped TEST MODE ribbon, a neutral gateway card (it stands in for a third-party page, so no site branding). --}}
    <div class="min-h-screen bg-sunk">
        <div role="note" class="bg-[repeating-linear-gradient(135deg,var(--gold-t)_0_14px,color-mix(in_srgb,var(--gold)_30%,var(--gold-t))_14px_28px)] px-4 py-3 text-center text-[13.5px] font-bold uppercase tracking-[0.06em] text-gold-x">
            <span class="inline-flex items-center gap-2 rounded-full bg-card/90 px-4 py-1.5"><x-ui.icon name="info" class="h-4 w-4" />{{ __('TEST MODE — simulated payment page. No real money is charged.') }}</span>
        </div>
        <div class="mx-auto max-w-[480px] px-4 py-10">
            <div class="card-lift overflow-hidden rounded-[28px]">
                <div class="flex items-center justify-between gap-3 bg-ink-surface px-6 py-5 text-white">
                    <span><span class="block text-[16px] font-semibold">{{ __('Sandbox payment gateway') }}</span><span class="block text-[13px] text-white/75">{{ __('Simulates the hosted payment page') }}</span></span>
                    <span class="flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 text-[12.5px] text-white/85"><x-ui.icon name="lock" class="h-4 w-4" />{{ __('Secure checkout') }}</span>
                </div>
                <div class="flex items-end justify-between gap-4 border-b border-dashed border-line2 px-6 py-5">
                    <div class="min-w-0">
                        <p class="text-[13px] text-ink2">{{ config('lisan.seller.name') }}</p>
                        <p class="truncate text-[14.5px] font-medium">{{ $payment->order->course->tr('title') }}</p>
                    </div>
                    <p class="flex-none text-[28px] font-semibold leading-none tabular-nums"><x-money :amount="$payment->amount" /></p>
                </div>
                <form method="POST" action="{{ $processUrl }}" class="space-y-4 px-6 py-6">
                    @csrf
                    <input type="hidden" name="method" value="{{ $method->value }}">
                    <p class="flex items-center gap-2 text-sm text-ink2"><x-ui.icon name="card" class="h-4 w-4" />{{ __('Paying with') }} <span class="font-semibold text-ink">{{ $method->label() }}</span></p>

                    @if ($method === \App\Enums\PaymentMethod::ApplePay)
                        <div class="rounded-xl bg-black py-3 text-center text-sm font-semibold text-white">{{ __('Pay with Apple Pay') }}</div>
                    @else
                        @php($cardInput = 'min-h-[52px] w-full rounded-2xl border-0 bg-card px-4 font-mono text-[15px] text-ink shadow-[inset_0_0_0_1.5px_var(--line2)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
                        <div class="space-y-3 rounded-[20px] bg-sunk p-4">
                            <div class="flex flex-col gap-1.5"><label for="card-number" class="text-[14px] font-semibold">{{ __('Card number') }}</label><input id="card-number" class="{{ $cardInput }}" value="4111 1111 1111 1111" dir="ltr"></div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="flex flex-col gap-1.5"><label for="card-expiry" class="text-[14px] font-semibold">{{ __('Expiry') }}</label><input id="card-expiry" class="{{ $cardInput }}" value="12/29" dir="ltr"></div>
                                <div class="flex flex-col gap-1.5"><label for="card-cvv" class="text-[14px] font-semibold">CVV</label><input id="card-cvv" class="{{ $cardInput }}" value="123" dir="ltr"></div>
                            </div>
                        </div>
                    @endif

                    <x-ui.button type="submit" name="outcome" value="approve" variant="ink" size="lg" full class="!rounded-full">{{ __('Pay now') }} · <x-money :amount="$payment->amount" /></x-ui.button>
                    <x-ui.button type="submit" name="outcome" value="decline" variant="quiet" full class="!rounded-full !text-bad">{{ __('Simulate declined card') }}</x-ui.button>
                    @if ($cancelUrl)<a href="{{ $cancelUrl }}" class="flex min-h-[44px] items-center justify-center text-[13px] text-ink2 underline">{{ __('Cancel and return to merchant') }}</a>@endif
                </form>
            </div>
            <p class="mt-5 text-center text-[13px] text-ink2">{{ __('Payment reference') }}: <bdi>{{ $payment->gateway_reference }}</bdi></p>
        </div>
    </div>
</x-layouts.app>
