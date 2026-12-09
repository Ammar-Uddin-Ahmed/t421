<x-layouts.app :title="__('About and credits')">
    {{-- About and credits (design v5): centred heading, the Quran source card beside a decorative arch. --}}
    <section class="wash-accent">
        <div class="mx-auto max-w-[1240px] px-4 pb-24 pt-14 text-center sm:px-8">
            <x-site.heading center level="h1" :eyebrow="__('Lisan')" :title="__('About and credits')" :lead="__('Where the content on Lisan comes from, and who to thank for it.')" />
        </div>
    </section>

    <div class="relative mx-auto -mt-14 grid max-w-[1040px] items-start gap-8 px-4 sm:px-8 md:grid-cols-12">
        <section class="card-lift rounded-[28px] p-7 sm:p-9 md:col-span-8">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="book" class="h-5 w-5" /></span>
                <h2 class="text-[22px] font-semibold">{{ __('Quran text') }}</h2>
            </div>
            <p class="mt-5 text-[16px]">
                <a href="{{ $sourceUrl }}" rel="noopener" class="font-semibold text-[var(--accent-ink)] underline underline-offset-4">{{ __($creditLine) }}</a>
            </p>
            <p class="mt-3 text-[14.5px] leading-relaxed text-ink2">{{ __('The Quran text is shown exactly as published by the Tanzil Project and is never changed.') }}</p>

            @if ($notice !== null)
                <h3 class="mt-7 text-[14px] font-semibold">{{ __('Copyright notice from the Tanzil data file') }}</h3>
                <blockquote dir="ltr" class="mt-2 whitespace-pre-wrap rounded-2xl border-s-4 border-[var(--gold)] bg-sunk px-5 py-4 text-[13px] leading-relaxed text-ink2" data-quran-notice>{{ $notice }}</blockquote>
            @endif
        </section>
        <div class="hidden md:col-span-4 md:block">
            <x-site.arch-art class="mx-auto aspect-[3/4] w-full max-w-[260px]">
                <div class="flex h-full flex-col items-center justify-center gap-4 p-8 text-center">
                    <x-logo-star variant="light" class="h-14 w-14" />
                    <span class="h-px w-14 bg-gold" aria-hidden="true"></span>
                    <p class="text-[14px] text-white/85"><bdi>{{ config('lisan.seller.name') }}</bdi></p>
                </div>
            </x-site.arch-art>
        </div>
    </div>
</x-layouts.app>
