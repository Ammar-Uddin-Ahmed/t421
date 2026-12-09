@php($trackCode = app(\App\Services\AppProfile::class)->trackCode())
<x-layouts.app :title="__('Page not found')">
    <x-site.error-shell code="404" :eyebrow="__('Page not found')">
        <h1 class="text-[34px] font-semibold leading-[1.12] tracking-[-0.025em] sm:text-[40px]">{{ __('We could not find') }} <span class="riwaq-hl">{{ __('that page.') }}</span></h1>
        <p class="max-w-[520px] text-[16px] leading-relaxed text-ink2">{{ __('The link may be old, or the page may have moved. Try the home page or browse the courses.') }}</p>
        <div class="mt-4 flex flex-wrap justify-center gap-3 md:justify-start">
            <a href="{{ route('home') }}" class="btn-gold inline-flex min-h-[56px] items-center gap-2 rounded-full px-8 text-[16px] font-semibold no-underline">{{ __('Back to home') }}<x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></a>
            @if ($trackCode)
                <a href="{{ route('tracks.show', $trackCode === \App\Models\Track::QURAN ? 'quran' : 'professionals') }}" class="btn-outline inline-flex min-h-[56px] items-center rounded-full px-7 text-[16px] font-semibold no-underline">{{ __('All courses') }}</a>
            @endif
        </div>
    </x-site.error-shell>
</x-layouts.app>
