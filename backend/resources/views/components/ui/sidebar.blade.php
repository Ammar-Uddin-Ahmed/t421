@props(['items', 'label'])
{{-- Lisan v2 sidebar for the teacher and embassy portals (flat, dark surface). Props: items = [['label' => 'Overview', 'href' => '/x', 'icon' => 'grid', 'active' => true]], label (nav name).
     The slot is an optional header (logo). Stacks above the content on narrow screens; at lg it is a 240px column on the inline-start side (right in RTL). --}}
<nav aria-label="{{ $label }}" {{ $attributes->class('flex w-full flex-col gap-1 bg-ink-surface px-4 py-6 text-white lg:w-60 lg:flex-none') }}>
    @if (trim((string) $slot) !== '')<div class="mb-3 flex min-h-[44px] items-center px-3">{{ $slot }}</div>@endif
    @foreach ($items as $item)
        @php $active = (bool) ($item['active'] ?? false); @endphp
        <a href="{{ $item['href'] ?? '#' }}" @if ($active) aria-current="page" @endif
           class="flex min-h-[44px] items-center gap-3 rounded-xl px-3 text-[14.5px] font-medium no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-ink-surface {{ $active ? 'bg-white/10 text-white' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
            @if (! empty($item['icon']))<x-ui.icon :name="$item['icon']" class="h-5 w-5" />@endif{{ $item['label'] }}
        </a>
    @endforeach
</nav>
