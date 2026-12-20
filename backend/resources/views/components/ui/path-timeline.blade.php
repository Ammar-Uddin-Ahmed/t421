@props(['nodes', 'nowLabel' => 'Now', 'label' => null])
{{-- Lisan v2 path timeline: nodes joined by a vertical line. Props: nodes = [['title' => 'Greetings', 'meta' => 'Complete', 'state' => 'complete|now|locked', 'href' => '/x' (optional, not for locked)]],
     nowLabel (chip text on the current node), label (list name). Complete = check, now = mic with a halo plus the chip, locked = lock; the meta line states the status in words. --}}
<ol {{ $attributes->class('flex flex-col') }} @if ($label) aria-label="{{ $label }}" @endif>
    @foreach ($nodes as $node)
        @php
            $state = $node['state'] ?? 'locked';
            $last = $loop->last;
            $href = $state === 'locked' ? null : ($node['href'] ?? null);
            $disc = match ($state) {
                'complete' => 'bg-ok text-white',
                'now' => 'bg-teal text-white shadow-[0_0_0_5px_var(--teal-t)]',
                default => 'bg-sunk text-ink2',
            };
            $line = $state === 'complete' ? 'bg-ok' : 'bg-line2';
            $icon = ['complete' => 'check', 'now' => 'mic'][$state] ?? 'lock';
        @endphp
        <li>
            <{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif class="flex min-h-[60px] items-stretch gap-3.5 text-ink no-underline {{ $href ? 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper rounded-xl' : '' }}">
                <span class="flex w-12 flex-none flex-col items-center {{ $state === 'now' ? 'pt-1' : '' }}">
                    <span class="inline-flex h-12 w-12 flex-none items-center justify-center rounded-full {{ $disc }}"><x-ui.icon :name="$icon" class="h-5 w-5" /></span>
                    @unless ($last)<span class="mt-1 min-h-[10px] w-[3px] flex-1 {{ $line }}"></span>@endunless
                </span>
                <span class="min-w-0 flex-1 {{ $last ? '' : 'pb-3' }} {{ $state === 'locked' ? 'opacity-80' : '' }}">
                    <b class="block font-semibold">{{ $node['title'] }}</b>
                    <span class="block text-[13.5px] leading-snug text-ink2">{{ $node['meta'] ?? '' }}</span>
                </span>
                @if ($state === 'now')<x-ui.chip tone="teal" class="mt-1 self-start">{{ $nowLabel }}</x-ui.chip>@endif
            </{{ $href ? 'a' : 'div' }}>
        </li>
    @endforeach
</ol>
