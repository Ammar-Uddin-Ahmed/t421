<x-layouts.app :title="$status === 'success' ? __('Payment successful') : __('Payment not completed')">
    <div class="mx-auto max-w-xl px-4 py-16 text-center">
        @if ($status === 'success')
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-success/10 text-success"><x-lisan-icon name="check" class="h-8 w-8" /></div>
            <h1 class="mt-5 text-2xl font-extrabold">{{ __('You’re enrolled!') }}</h1>
            <p class="mt-2 text-muted">{{ __('Your payment of :amount was successful. Welcome to :course.', ['amount' => number_format((float) $order->total, 2).' SAR', 'course' => $order->course->tr('title')]) }}</p>
            <div class="card mt-8 p-5 text-start text-sm">
                <div class="flex justify-between"><span class="text-muted">{{ __('Order') }}</span><span class="font-medium">{{ $order->number }}</span></div>
                <div class="mt-2 flex justify-between"><span class="text-muted">{{ __('Cohort') }}</span><span class="font-medium">{{ $order->cohort->name }}</span></div>
                <div class="mt-2 flex justify-between"><span class="text-muted">{{ __('Weekly live class') }}</span><span class="font-medium">{{ $order->cohort->scheduleLabel() }}</span></div>
                @if ($payment?->card_last4)
                    <div class="mt-2 flex justify-between"><span class="text-muted">{{ __('Paid with') }}</span><span class="font-medium">{{ $payment->method?->label() }} •••• {{ $payment->card_last4 }}</span></div>
                @endif
            </div>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @if ($order->enrollment)<a href="{{ route('learn.show', $order->enrollment) }}" class="btn btn-primary btn-lg">{{ __('Start learning') }} <x-lisan-icon name="arrow" class="h-4 w-4" /></a>@endif
                @if ($order->invoice)<a href="{{ route('invoices.download', $order->invoice) }}" class="btn btn-secondary btn-lg"><x-lisan-icon name="download" class="h-4 w-4" />{{ __('Download invoice') }}</a>@endif
            </div>
        @else
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-danger/10 text-danger"><x-lisan-icon name="x" class="h-8 w-8" /></div>
            <h1 class="mt-5 text-2xl font-extrabold">{{ __('Payment not completed') }}</h1>
            <p class="mt-2 text-muted">{{ $payment?->failure_reason ?? __('The payment was cancelled or declined. No money was taken.') }}</p>
            <div class="mt-8 flex justify-center gap-3">
                <a href="{{ route('checkout.show', $order) }}" class="btn btn-primary btn-lg">{{ __('Try again') }}</a>
                <a href="{{ route('courses.show', $order->course) }}" class="btn btn-secondary btn-lg">{{ __('Back to course') }}</a>
            </div>
        @endif
    </div>
</x-layouts.app>
