@props(['childOnly' => false])
@php
    $site = app(\App\Services\AppProfile::class)->key();
    $siteName = match ($site) { 'pro' => __('Lisan Pro'), 'quran' => __('Lisan Quran'), default => 'Lisan' };
    $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
@endphp
{{-- Kids hand-over header: the logo goes to the kids home, the language links stay, and the only way out is the
     parent's password behind "For grown-ups". No site menu, no points, no account menu. --}}
<div class="bg-[var(--accent)] text-white">
    <div class="mx-auto flex min-h-[40px] max-w-[1240px] items-center justify-end gap-1 px-4 text-[13px] sm:px-8">
        @foreach (array_diff(['en', 'ar', 'ur'], [app()->getLocale()]) as $otherLocale)
            <a href="{{ route('locale', $otherLocale) }}" hreflang="{{ $otherLocale }}" class="inline-flex min-h-[40px] items-center gap-1.5 rounded-lg px-2 font-medium text-white no-underline hover:bg-white/10 {{ $focus }}">
                @if ($loop->first)<x-ui.icon name="language" class="h-4 w-4" />@endif<span lang="{{ $otherLocale }}">{{ ['en' => 'English', 'ar' => 'العربية', 'ur' => 'اردو'][$otherLocale] }}</span>
            </a>
        @endforeach
    </div>
</div>
<header class="sticky top-0 z-40 border-b border-line bg-paper/95 text-ink backdrop-blur" data-testid="kids-header">
    <div class="mx-auto flex min-h-[78px] max-w-[1240px] items-center gap-4 px-4 sm:px-8">
        <a href="{{ $childOnly ? route('kids.qaida') : route('kids.home') }}" data-testid="kids-logo" class="inline-flex min-h-[48px] items-center gap-3 rounded-xl text-ink no-underline {{ $focus }}">
            <x-logo-star :variant="$site === 'quran' ? 'em' : 'teal'" class="h-10 w-10" />
            <span class="flex flex-col leading-tight">
                <span class="text-[19px] font-semibold tracking-[-0.02em]">{{ $siteName }}</span>
                <span class="text-[13px] font-medium text-gold-d">{{ __('Kids mode') }}</span>
            </span>
        </a>
        @unless ($childOnly)
        <a href="{{ route('kids.grown-ups') }}" class="ms-auto inline-flex min-h-[48px] items-center gap-2 rounded-full px-4 text-[15px] font-semibold text-ink2 no-underline hover:bg-sunk {{ $focus }}">
            <x-ui.icon name="lock" class="h-4 w-4" />{{ __('For grown-ups') }}
        </a>
        @endunless
    </div>
</header>
