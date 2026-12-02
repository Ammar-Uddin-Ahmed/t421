{{-- Brand panel beside the log-in form. Hidden on small screens. --}}
<aside class="relative hidden overflow-hidden rounded-hero bg-brand-900 p-12 text-white lg:flex lg:min-h-[640px] lg:flex-col lg:justify-end">
    <div class="star-pattern absolute inset-0"></div>
    <div class="absolute -end-20 -top-20 h-72 w-72 rounded-full bg-brand-500/30 blur-3xl"></div>
    <div class="relative">
        <x-logo-mark variant="light" class="h-14 w-14" />
        <h2 class="mt-6 text-4xl font-extrabold leading-tight tracking-tight">{{ __('Speak it.') }}<br>{{ __('Understand it.') }}</h2>
        @if (app()->getLocale() === 'ar')<p class="mt-3 text-xl font-semibold text-mist/90" dir="ltr">Speak it. Understand it.</p>@else<p class="mt-3 font-arabic text-xl font-semibold text-mist/90" dir="rtl">تكلّمها… وافهمها</p>@endif
        <p class="mt-6 max-w-xs text-sm text-white/70">{{ __('Weekly live classes · Your own tutor') }}</p>
    </div>
</aside>
