@props(['links', 'label', 'brand' => 'Lisan', 'homeHref' => '/'])
{{-- Lisan v2 top navigation. Props: links = [['label' => 'Home', 'href' => '/x', 'active' => true]], label (nav name), brand (wordmark text), homeHref.
     The slot is the right-hand (inline-end) area: language switch, buttons. Wraps on narrow screens; the active link gets a 2px teal underline. --}}
<header {{ $attributes->class('flex min-h-[76px] flex-wrap items-center gap-x-7 gap-y-2') }}>
    <a href="{{ $homeHref }}" class="inline-flex min-h-[44px] items-center gap-2.5 text-[21px] font-semibold tracking-[-0.02em] text-ink no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
        <x-logo-star class="h-[38px] w-[38px]" />{{ $brand }}
    </a>
    <nav aria-label="{{ $label }}" class="flex flex-wrap gap-x-6">
        @foreach ($links as $link)
            @php $active = (bool) ($link['active'] ?? false); @endphp
            <a href="{{ $link['href'] ?? '#' }}" @if ($active) aria-current="page" @endif
               class="relative inline-flex min-h-[44px] items-center text-[15px] no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper {{ $active ? 'font-semibold text-teal-x' : 'font-medium text-ink' }}">{{ $link['label'] }}@if ($active)<span aria-hidden="true" class="absolute inset-x-0 bottom-1.5 h-0.5 rounded-sm bg-teal"></span>@endif</a>
        @endforeach
    </nav>
    @if (trim((string) $slot) !== '')<div class="ms-auto flex flex-wrap items-center gap-2">{{ $slot }}</div>@endif
</header>
