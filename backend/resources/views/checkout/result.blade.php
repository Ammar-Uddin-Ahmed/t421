<x-layouts.app :title="$status === 'success' ? __('Payment successful') : __('Payment not completed')">
    <div class="mx-auto max-w-xl px-4 py-16 text-center">
        @if ($status === 'success')
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-ok-t text-ok"><x-ui.icon name="check" class="h-8 w-8" /></div>
            <h1 class="mt-5 text-[30px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('You’re enrolled!') }}</h1>
            <p class="mt-2 text-[15px] text-ink2">{{ __('Your payment of :amount was successful. Welcome to :course.', ['amount' => number_format((float) $order->total, 2).' SAR', 'course' => $order->course->tr('title')]) }}</p>
            <x-ui.card class="mt-8 text-start text-[15px]">
                <dl class="space-y-2">
                    <div class="flex justify-between gap-4"><dt class="text-ink2">{{ __('Order') }}</dt><dd class="font-medium"><bdi>{{ $order->number }}</bdi></dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink2">{{ __('Cohort') }}</dt><dd class="font-medium">{{ $order->cohort->name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink2">{{ __('Weekly live class') }}</dt><dd class="font-medium">{{ $order->cohort->scheduleLabel() }}</dd></div>
                    @if ($payment?->card_last4)
                        <div class="flex justify-between gap-4"><dt class="text-ink2">{{ __('Paid with') }}</dt><dd class="font-medium"><bdi>{{ $payment->method?->label() }} •••• {{ $payment->card_last4 }}</bdi></dd></div>
                    @endif
                </dl>
            </x-ui.card>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @if ($order->enrollment)<x-ui.button size="lg" press :href="route('learn.show', $order->enrollment)" icon-end="chevron">{{ __('Start learning') }}</x-ui.button>@endif
                @if ($order->invoice)<x-ui.button size="lg" variant="quiet" :href="route('invoices.download', $order->invoice)" icon="download">{{ __('Download invoice') }}</x-ui.button>@endif
            </div>
        @else
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-bad-t text-bad"><x-ui.icon name="x" class="h-8 w-8" /></div>
            <h1 class="mt-5 text-[30px] font-semibold leading-[1.15] tracking-[-0.02em]">{{ __('Payment not completed') }}</h1>
            <p class="mt-2 text-[15px] text-ink2">{{ $payment?->failure_reason ?? __('The payment was cancelled or declined. No money was taken.') }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <x-ui.button size="lg" press :href="route('checkout.show', $order)">{{ __('Try again') }}</x-ui.button>
                <x-ui.button size="lg" variant="quiet" :href="route('courses.show', $order->course)">{{ __('Back to course') }}</x-ui.button>
            </div>
        @endif
    </div>
</x-layouts.app>
