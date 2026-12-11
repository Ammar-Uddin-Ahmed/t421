<x-layouts.app>
    @php($profile = app(\App\Services\AppProfile::class))
    @php($pro = $tracks['pro'] ?? null)
    @php($quran = $tracks['quran'] ?? null)
    {{-- Combined site (design v5): a chooser between the two apps. Each door goes to its own website when configured
         (LISAN_PRO_URL, LISAN_QURAN_URL), otherwise to the track page on this site. --}}
    <section class="mx-auto max-w-[1240px] px-4 pt-16 text-center sm:px-8 lg:pt-24">
        <p class="ornament mx-auto text-[13px] font-semibold uppercase tracking-[0.14em]">Lisan · لسان</p>
        <h1 class="mx-auto mt-5 max-w-[860px] text-[42px] font-semibold leading-[1.08] tracking-[-0.03em] sm:text-[58px]">{{ __('Two apps.') }} <span class="riwaq-hl">{{ __('One family.') }}</span></h1>
        <p class="mx-auto mt-5 max-w-[620px] text-[18px] leading-[1.7] text-ink2">{{ __('Choose the Arabic you need: for your work, or for understanding the Quran.') }}</p>
    </section>

    <section class="mx-auto mt-14 grid max-w-[1100px] gap-8 px-4 sm:px-8 md:grid-cols-2">
        @foreach ([[$pro, 'pro', 'teal', 'briefcase', 'لسان المهني'], [$quran, 'quran', 'em', 'book', 'لسان القرآن']] as [$track, $key, $tone, $icon, $arabic])
            @continue(! $track)
            @php($url = $profile->urlFor($track->code) ?? route('tracks.show', $track))
            <a href="{{ $url }}" data-app="{{ $key }}" class="group flex flex-col no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-4 focus-visible:ring-offset-paper rounded-[32px]">
                <x-site.arch-art class="mx-auto w-full max-w-[360px]">
                    <x-ui.icon :name="$icon" class="seal-icon" />
                    <p lang="ar" class="seal-title font-arabic">{{ $arabic }}</p>
                    <span class="seal-rule" aria-hidden="true"></span>
                    <p class="seal-text font-semibold">{{ $track->tr('name') }}</p>
                </x-site.arch-art>
                <div class="mt-6 px-2 text-start">
                    <p class="text-[18px] font-semibold text-ink">{{ $track->tr('tagline') }}</p>
                    <p class="mt-2 text-[15px] leading-relaxed text-ink2">{{ $track->tr('description') }}</p>
                    <p class="mt-4 inline-flex min-h-[44px] items-center gap-2 text-[15px] font-semibold text-[var(--accent-ink)]">{{ __('Visit :name', ['name' => $track->tr('name')]) }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></p>
                </div>
            </a>
        @endforeach
    </section>
</x-layouts.app>
