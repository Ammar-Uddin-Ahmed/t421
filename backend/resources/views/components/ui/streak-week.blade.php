@props(['days', 'label' => null])
{{-- Lisan v2 streak week, matching the "Streak" card on web-2-learner-dashboard.html.
     Props: days = [['label' => 'Mon', 'initial' => 'M' (optional, first letter of label by default), 'state' => 'done|grace|today|upcoming',
     'text' => 'Done' (screen-reader words for the state, translate them)]], label (accessible name of the list).
     done     = solid flame disc with a check
     grace    = card disc outlined in flame with a shield; the caller passes label "Grace" and it is shown in flame-x
     today    = flame-t disc with the day letter, ringed (2px card gap, then 2px flame)
     upcoming = sunk disc with the day letter
     Flame is reserved for streaks. State is carried by the icon and the screen-reader text as well as colour. --}}
<ol {{ $attributes->class('grid grid-cols-7 gap-1.5 text-center') }} @if ($label) aria-label="{{ $label }}" @endif>
    @foreach ($days as $day)
        @php
            $state = $day['state'] ?? 'upcoming';
            $initial = $day['initial'] ?? mb_substr($day['label'], 0, 1);
            $disc = match ($state) {
                'done' => 'bg-flame text-white',
                'grace' => 'bg-card text-flame-x shadow-[inset_0_0_0_2px_var(--flame)]',
                'today' => 'bg-flame-t text-flame-x shadow-[0_0_0_2px_var(--card),0_0_0_4px_var(--flame)]',
                default => 'bg-sunk text-ink2',
            };
            $caption = match ($state) {
                'grace' => 'text-flame-x',
                'today' => 'text-ink',
                default => 'text-ink2',
            };
        @endphp
        <li class="flex flex-col items-center gap-1.5">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold leading-none {{ $disc }}">
                @if ($state === 'done')<x-ui.icon name="check" class="h-4 w-4" />
                @elseif ($state === 'grace')<x-ui.icon name="shield" class="h-4 w-4" />
                @else<span aria-hidden="true">{{ $initial }}</span>@endif
            </span>
            <span aria-hidden="true" class="text-[11px] font-semibold uppercase tracking-[.02em] {{ $caption }}">{{ $day['label'] }}</span>
            <span class="sr-only">{{ $day['label'] }}: {{ $day['text'] ?? $state }}</span>
        </li>
    @endforeach
</ol>
