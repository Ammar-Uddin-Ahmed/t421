{{-- Brand panel beside the log-in form. Hidden on small screens. --}}
<x-ui.hero-panel class="hidden rounded-[32px] p-12 lg:flex lg:min-h-[640px] lg:flex-col lg:justify-end">
    <div>
        <x-logo-star variant="light" class="h-14 w-14" />
        <h2 class="mt-6 text-[44px] font-semibold leading-[1.05] tracking-[-0.03em]">{{ __('Speak it.') }}<br>{{ __('Understand it.') }}</h2>
        @if (app()->getLocale() === 'ar')<p class="mt-3 text-xl font-semibold text-white/90" dir="ltr">Speak it. Understand it.</p>@else<p class="mt-3 font-arabic text-xl font-semibold text-white/90" dir="rtl">تكلّمها… وافهمها</p>@endif
        <p class="mt-6 max-w-xs text-sm text-white/85">{{ __('Weekly live classes · Your own tutor') }}</p>
    </div>
</x-ui.hero-panel>
