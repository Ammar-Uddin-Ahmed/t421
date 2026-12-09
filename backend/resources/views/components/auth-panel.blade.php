@props(['title' => null, 'highlight' => null, 'lead' => null])
@php
    $site = app(\App\Services\AppProfile::class)->key();
    $isQuran = $site === 'quran';
    $arabicName = match ($site) { 'pro' => 'لسان المهني', 'quran' => 'لسان القرآن', default => 'لسان' };
    $points = $isQuran
        ? [['video', __('Weekly live class with your tutor')], ['group', __('Kids and adults')], ['shield-check', __('Children learn under a parent account. Nothing is shared without consent.')]]
        : [['video', __('Weekly live class with your tutor')], ['chat', __('Direct chat with your tutor')], ['receipt', __('VAT invoice issued automatically')]];
@endphp
{{-- Brand panel beside the auth forms (design v5): an arch with the site name, a two-tone line and real features.
     Pro: deep teal surface. Quran: ivory wash with an emerald arch. Hidden on small screens. --}}
<aside {{ $attributes->class(['relative hidden overflow-hidden rounded-[36px] p-10 lg:flex lg:flex-col lg:justify-between xl:p-12', 'bg-ink-surface text-white' => ! $isQuran, 'wash-accent frame-gold text-ink' => $isQuran]) }}>
    @unless ($isQuran)<x-star-pattern class="opacity-40" />@endunless
    <div class="relative flex justify-center">
        <x-site.arch-art :tone="$isQuran ? 'accent' : 'soft'" @class(['aspect-[4/5] w-full max-w-[280px]', '!text-[var(--accent-x)]' => ! $isQuran])>
            <div class="flex h-full flex-col items-center justify-center gap-4 p-8 pt-14 text-center">
                <x-logo-star :variant="$isQuran ? 'light' : 'teal'" class="h-14 w-14" />
                <p lang="ar" class="font-arabic text-[30px] font-semibold">{{ $arabicName }}</p>
                <span class="h-px w-14 bg-gold" aria-hidden="true"></span>
            </div>
        </x-site.arch-art>
    </div>
    <div class="relative mt-10">
        <h2 class="text-[34px] font-semibold leading-[1.1] tracking-[-0.03em] xl:text-[40px]">{{ $title ?? __('Speak it.') }} <span @class(['text-gold' => ! $isQuran, 'riwaq-hl' => $isQuran])>{{ $highlight ?? __('Understand it.') }}</span></h2>
        @if ($lead)<p @class(['mt-3 max-w-sm text-[15px] leading-relaxed', 'text-white/80' => ! $isQuran, 'text-ink2' => $isQuran])>{{ $lead }}</p>@endif
        <ul class="mt-6 flex flex-col gap-3 text-[14.5px]">
            @foreach ($points as [$icon, $text])
                <li class="flex items-center gap-3"><span @class(['grid h-9 w-9 flex-none place-items-center rounded-full', 'bg-white/10 text-gold' => ! $isQuran, 'bg-card text-[var(--accent-ink)] shadow-[inset_0_0_0_1px_var(--line)]' => $isQuran])><x-ui.icon :name="$icon" class="h-4 w-4" /></span><span @class(['text-white/85' => ! $isQuran])>{{ $text }}</span></li>
            @endforeach
        </ul>
    </div>
</aside>
