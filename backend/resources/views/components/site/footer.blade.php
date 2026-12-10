@php
    $profile = app(\App\Services\AppProfile::class);
    $site = $profile->key();
    $sister = match ($site) { 'pro' => ['label' => __('Lisan Quran'), 'line' => __('Understand the Quran you recite'), 'url' => $profile->urlFor(\App\Models\Track::QURAN)], 'quran' => ['label' => __('Lisan Pro'), 'line' => __('Arabic for the workplace'), 'url' => $profile->urlFor(\App\Models\Track::PRO)], default => null };
@endphp
{{-- Site footer (design v5): deep surface, sister-site card, company details and credits. --}}
<footer class="mt-24 bg-ink-surface text-white">
    <div class="mx-auto max-w-[1240px] px-4 pb-10 pt-16 sm:px-8">
        <div class="grid gap-10 md:grid-cols-12">
            <div class="md:col-span-5">
                <a href="{{ route('home') }}" class="inline-flex min-h-[48px] items-center gap-3 text-white no-underline">
                    <x-logo-star variant="light" class="h-10 w-10" />
                    <span class="text-[20px] font-semibold tracking-[-0.02em]">{{ match ($site) { 'pro' => __('Lisan Pro'), 'quran' => __('Lisan Quran'), default => 'Lisan' } }}</span>
                </a>
                <p class="mt-3 max-w-sm text-[14.5px] leading-relaxed text-white/75">{{ $site === 'quran' ? __('Quranic Arabic for learners of every age, with qualified tutors and a calm, focused experience.') : ($site === 'pro' ? __('Arabic for meetings, clients and daily office life, taught by tutors who work in the region.') : __('Arabic for professionals and for understanding the Quran — weekly live classes with your own tutor.')) }}</p>
                <ul class="mt-5 flex flex-wrap gap-2" aria-label="{{ __('Payment methods') }}">
                    @foreach (['mada', 'VISA', 'Mastercard', 'Apple Pay'] as $method)
                        <li class="rounded-full border border-white/20 px-3 py-1 text-[12.5px] font-medium text-white/85" dir="ltr">{{ $method }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="md:col-span-3">
                <p class="text-[13px] font-semibold uppercase tracking-[0.08em] text-gold-l">{{ __('Explore') }}</p>
                <ul class="mt-3 text-[14.5px]">
                    @if ($site !== 'quran')<li><a href="{{ route('tracks.show', 'professionals') }}" class="inline-flex min-h-[44px] items-center text-white/80 no-underline hover:text-white">{{ $site === 'pro' ? __('Courses') : __('Lisan Pro') }}</a></li>@endif
                    @if ($site !== 'pro')<li><a href="{{ route('tracks.show', 'quran') }}" class="inline-flex min-h-[44px] items-center text-white/80 no-underline hover:text-white">{{ $site === 'quran' ? __('Courses') : __('Lisan Quran') }}</a></li>@endif
                    @feature('parent_registration')<li><a href="{{ route('register.parent') }}" class="inline-flex min-h-[44px] items-center text-white/80 no-underline hover:text-white">{{ __('Parent sign-up') }}</a></li>@endfeature
                    <li><a href="{{ route('credits') }}" class="inline-flex min-h-[44px] items-center text-white/80 no-underline hover:text-white">{{ __('About and credits') }}</a></li>
                    <li><a href="{{ route('third-parties') }}" class="inline-flex min-h-[44px] items-center text-white/80 no-underline hover:text-white">{{ __('Third-party services') }}</a></li>
                    <li><a href="{{ route('accessibility') }}" class="inline-flex min-h-[44px] items-center text-white/80 no-underline hover:text-white">{{ __('Accessibility') }}</a></li>
                </ul>
            </div>
            <div class="md:col-span-4">
                @if ($sister)
                    <div class="rounded-[24px] border border-white/15 bg-white/5 p-6">
                        <p class="text-[13px] font-semibold uppercase tracking-[0.08em] text-gold-l">{{ __('Our sister app') }}</p>
                        <p class="mt-2 text-[18px] font-semibold">{{ $sister['label'] }}</p>
                        <p class="mt-1 text-[14px] text-white/75">{{ $sister['line'] }}</p>
                        @if ($sister['url'])<a href="{{ $sister['url'] }}" class="mt-4 inline-flex min-h-[44px] items-center gap-1.5 text-[14.5px] font-semibold text-gold-l no-underline hover:underline">{{ __('Visit :name', ['name' => $sister['label']]) }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></a>@endif
                    </div>
                @endif
            </div>
        </div>
        <div class="mt-12 flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-white/10 pt-6 text-[13px] text-white/65">
            <span>© {{ now()->year }} {{ config('lisan.seller.name') }}</span>
            <span>{{ __('VAT no.') }} <bdi>{{ config('lisan.seller.vat_number') }}</bdi></span>
            <span class="ms-auto"><bdi>{{ config('lisan.brand.support_email') }}</bdi></span>
        </div>
    </div>
</footer>
