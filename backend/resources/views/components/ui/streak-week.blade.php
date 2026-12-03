@props(['days', 'label' => null])
{{-- Lisan v2 streak week: seven days. Props: days = [['label' => 'M', 'state' => 'done|grace|today|upcoming', 'text' => 'Done' (accessible state words, translate them)]], label (list name).
     done = flame disc with a flame (the flame is reserved for streaks), grace = dashed outline (streak saved by a grace day), today = teal ring, upcoming = quiet disc.
     State is also carried by the icon / outline shape and the screen-reader text, not by colour alone. --}}
<ol {{ $attributes->class('grid grid-cols-7 gap-1') }} @if ($label) aria-label="{{ $label }}" @endif>
    @foreach ($days as $day)
        @php
            $state = $day['state'] ?? 'upcoming';
            $disc = match ($state) {
                'done' => 'bg-flame text-white',
                'grace' => 'bg-flame-t text-flame-x border-2 border-dashed border-flame',
                'today' => 'bg-card text-teal-x ring-2 ring-teal',
                default => 'bg-sunk text-ink2',
            };
        @endphp
        <li class="flex flex-col items-center gap-1.5 text-[12px] font-medium text-ink2">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-full {{ $disc }}">
                @if ($state === 'done')<x-ui.icon name="flame" class="h-5 w-5" />
                @elseif ($state === 'grace')<x-ui.icon name="circle-dashed" class="h-5 w-5" />
                @elseif ($state === 'today')<span class="h-2 w-2 rounded-full bg-teal"></span>
                @else<span class="h-1.5 w-1.5 rounded-full bg-line2"></span>@endif
            </span>
            <span aria-hidden="true">{{ $day['label'] }}</span>
            <span class="sr-only">{{ $day['label'] }}: {{ $day['text'] ?? $state }}</span>
        </li>
    @endforeach
</ol>
