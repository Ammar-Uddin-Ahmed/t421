<x-layouts.app :title="$status === 'success' ? __('Payment successful') : __('Payment not completed')">
    {{-- Payment result (design v5): an arch medallion with the outcome, then the order details and next steps. --}}
    <section @class(['relative overflow-hidden', 'wash-accent' => $status === 'success', 'bg-[color-mix(in_srgb,var(--bad-t)_55%,var(--paper))]' => $status !== 'success'])>
        <div class="mx-auto max-w-[720px] px-4 pb-24 pt-14 text-center sm:px-8">
            @if ($status === 'success')
                <span class="arch frame-gold relative mx-auto grid h-32 w-24 place-items-center overflow-hidden bg-[var(--accent)] text-white"><x-star-pattern /><x-ui.icon name="check" class="relative h-10 w-10" /></span>
                <p class="ornament mx-auto mt-6 text-[13px] font-semibold uppercase tracking-[0.12em]">{{ __('Payment successful') }}</p>
                <h1 class="mt-3 text-[38px] font-semibold leading-[1.1] tracking-[-0.025em] sm:text-[46px]">{{ __('You’re enrolled!') }}</h1>
                <p class="mx-auto mt-3 max-w-[560px] text-[16.5px] leading-relaxed text-ink2">{{ __('Your payment of :amount was successful. Welcome to :course.', ['amount' => number_format((float) $order->total, 2).' SAR', 'course' => $order->course->tr('title')]) }}</p>
            @else
                <span class="arch frame-gold mx-auto grid h-32 w-24 place-items-center bg-bad-t text-bad"><x-ui.icon name="x" class="h-10 w-10" /></span>
                <h1 class="mt-6 text-[38px] font-semibold leading-[1.1] tracking-[-0.025em] sm:text-[46px]">{{ __('Payment not completed') }}</h1>
                <p class="mx-auto mt-3 max-w-[560px] text-[16.5px] leading-relaxed text-ink2">{{ $payment?->failure_reason ?? __('The payment was cancelled or declined. No money was taken.') }}</p>
            @endif
        </div>
    </section>

    <div class="relative mx-auto -mt-14 max-w-[640px] px-4 sm:px-8">
        <div class="card-lift rounded-[28px] p-6 sm:p-8">
            @if ($status === 'success')
                <dl class="divide-y divide-line text-[15px]">
                    <div class="flex justify-between gap-4 py-3"><dt class="text-ink2">{{ __('Order') }}</dt><dd class="font-medium"><bdi>{{ $order->number }}</bdi></dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-ink2">{{ __('Cohort') }}</dt><dd class="text-end font-medium">{{ $order->cohort->name }}</dd></div>
                    @if ($order->childProfile)<div class="flex justify-between gap-4 py-3"><dt class="text-ink2">{{ __('Learner') }}</dt><dd class="text-end font-medium">{{ $order->childProfile->nickname }}</dd></div>@endif
                    <div class="flex justify-between gap-4 py-3"><dt class="text-ink2">{{ __('Weekly live class') }}</dt><dd class="text-end font-medium">{{ $order->cohort->scheduleLabel() }}</dd></div>
                    @if ($payment?->card_last4)
                        <div class="flex justify-between gap-4 py-3"><dt class="text-ink2">{{ __('Paid with') }}</dt><dd class="font-medium"><bdi>{{ $payment->method?->label() }} •••• {{ $payment->card_last4 }}</bdi></dd></div>
                    @endif
                </dl>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    @if ($order->childProfile)<a href="{{ route('parent.children.show', $order->childProfile) }}" data-testid="back-to-child" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('Back to :name', ['name' => $order->childProfile->nickname]) }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>@elseif ($order->enrollment)<a href="{{ route('learn.show', $order->enrollment) }}" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('Start learning') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>@endif
                    @if ($order->invoice)<a href="{{ route('invoices.download', $order->invoice) }}" class="btn-outline inline-flex min-h-[56px] items-center gap-2 rounded-full px-7 text-[16px] font-semibold no-underline"><x-ui.icon name="download" class="h-5 w-5" />{{ __('Download invoice') }}</a>@endif
                </div>
            @else
                <dl class="text-[15px]">
                    <div class="flex justify-between gap-4"><dt class="text-ink2">{{ __('Order') }}</dt><dd class="font-medium"><bdi>{{ $order->number }}</bdi></dd></div>
                    <div class="mt-3 flex justify-between gap-4"><dt class="text-ink2">{{ __('Course') }}</dt><dd class="text-end font-medium">{{ $order->course->tr('title') }}</dd></div>
                </dl>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('checkout.show', $order) }}" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline"><x-ui.icon name="refresh" class="h-5 w-5" />{{ __('Try again') }}</a>
                    <a href="{{ route('courses.show', $order->course) }}" class="btn-outline inline-flex min-h-[56px] items-center rounded-full px-7 text-[16px] font-semibold no-underline">{{ __('Back to course') }}</a>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
