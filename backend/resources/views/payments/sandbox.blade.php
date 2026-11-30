<x-layouts.app :title="__('Alinma Pay (Sandbox)')" :bare="true">
    {{-- Simulated hosted payment page. In production the customer sees Alinma Pay's own page here. --}}
    <div class="min-h-screen bg-[#f3f4f6] py-10">
        <div class="mx-auto max-w-md px-4">
            <div class="mb-4 rounded-lg bg-amber-100 px-4 py-2 text-center text-xs font-semibold text-amber-800">{{ __('SANDBOX — simulated Alinma Pay checkout. No real money is charged.') }}</div>
            <div class="overflow-hidden rounded-2xl bg-white shadow-xl" x-data="{ method: '{{ $payment->method?->value ?? 'mada' }}' }">
                <div class="flex items-center justify-between bg-[#00263e] px-6 py-4 text-white">
                    <span><span class="block text-base font-bold">{{ __('Sandbox payment gateway') }}</span><span class="block text-[11px] text-white/60">{{ __('Stand-in for Alinma Pay') }}</span></span>
                    <span class="flex items-center gap-1 text-xs text-white/70"><x-lisan-icon name="lock" class="h-3.5 w-3.5" />{{ __('Secure checkout') }}</span>
                </div>
                <div class="border-b px-6 py-4">
                    <p class="text-xs text-gray-500">{{ config('lisan.seller.name') }}</p>
                    <p class="text-sm font-medium">{{ $payment->order->course->tr('title') }}</p>
                    <p class="mt-1 text-2xl font-extrabold"><x-money :amount="$payment->amount" /></p>
                </div>
                <form method="POST" action="{{ $processUrl }}" class="space-y-4 px-6 py-5">
                    @csrf
                    <input type="hidden" name="method" :value="method">
                    <div class="grid grid-cols-4 gap-2">
                        @foreach (['mada' => 'mada', 'visa' => 'VISA', 'mastercard' => 'MC', 'applepay' => 'Apple Pay'] as $value => $mark)
                            <button type="button" @click="method = '{{ $value }}'" class="rounded-lg border py-2 text-xs font-bold" :class="method === '{{ $value }}' ? 'border-[#00263e] bg-[#00263e] text-white' : 'border-gray-300'">{{ $mark }}</button>
                        @endforeach
                    </div>

                    <div x-show="method !== 'applepay'" class="space-y-3">
                        <div><label class="text-xs text-gray-500">{{ __('Card number') }}</label><input class="input font-mono" value="4111 1111 1111 1111" dir="ltr"></div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="text-xs text-gray-500">{{ __('Expiry') }}</label><input class="input font-mono" value="12/29" dir="ltr"></div>
                            <div><label class="text-xs text-gray-500">CVV</label><input class="input font-mono" value="123" dir="ltr"></div>
                        </div>
                    </div>
                    <div x-cloak x-show="method === 'applepay'" class="rounded-lg bg-black py-3 text-center text-sm font-semibold text-white">{{ __('Pay with Apple Pay') }}</div>

                    <button name="outcome" value="approve" class="btn w-full bg-[#00263e] text-white hover:bg-[#003a5e]">{{ __('Pay now') }} · <x-money :amount="$payment->amount" /></button>
                    <button name="outcome" value="decline" class="btn btn-secondary w-full text-danger">{{ __('Simulate declined card') }}</button>
                    @if ($cancelUrl)<a href="{{ $cancelUrl }}" class="block text-center text-xs text-gray-500 underline">{{ __('Cancel and return to merchant') }}</a>@endif
                </form>
            </div>
            <p class="mt-4 text-center text-[11px] text-gray-500">{{ __('Payment reference') }}: {{ $payment->gateway_reference }}</p>
        </div>
    </div>
</x-layouts.app>
