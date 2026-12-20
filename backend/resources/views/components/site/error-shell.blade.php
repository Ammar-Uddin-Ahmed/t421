@props(['code', 'eyebrow' => null])
{{-- v5 error page body: an arch with the status code beside the message. Slot: heading, text and actions. --}}
<div class="mx-auto grid max-w-[1040px] items-center gap-12 px-4 py-14 sm:px-8 md:grid-cols-12 md:py-20">
    <div class="md:order-2 md:col-span-5">
        <x-site.arch-art class="mx-auto w-full max-w-[280px] md:max-w-[340px]">
            <x-logo-star variant="light" class="seal-logo" />
            <p class="seal-code" dir="ltr">{{ $code }}</p>
            <span class="seal-rule" aria-hidden="true"></span>
        </x-site.arch-art>
    </div>
    <div {{ $attributes->class('flex flex-col items-center gap-4 text-center md:order-1 md:col-span-7 md:items-start md:text-start') }}>
        @if ($eyebrow)<p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em]">{{ $eyebrow }}</p>@endif
        {{ $slot }}
    </div>
</div>
