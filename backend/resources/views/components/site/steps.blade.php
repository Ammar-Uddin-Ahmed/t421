@props(['steps' => []])
{{-- v5 learning path: numbered steps joined by a gold line. $steps: list of [icon, title, text]. --}}
@php($cols = [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-4', 5 => 'md:grid-cols-5'][max(1, min(5, count($steps)))])
<ol {{ $attributes->class('relative grid gap-8 '.$cols) }}>
    <span aria-hidden="true" class="absolute inset-x-8 top-8 hidden h-px bg-[color-mix(in_srgb,var(--gold)_60%,transparent)] md:block"></span>
    @foreach ($steps as $i => [$icon, $title, $text])
        <li class="relative flex flex-col gap-3">
            <span class="relative grid h-16 w-16 place-items-center rounded-full border border-line bg-card text-[var(--accent-ink)] shadow-sm"><x-ui.icon :name="$icon" class="h-7 w-7" />
                <span class="btn-gold absolute -end-1 -top-1 grid h-7 w-7 place-items-center rounded-full text-[12px] font-bold tabular-nums">{{ $i + 1 }}</span></span>
            <h3 class="text-[18px] font-semibold leading-snug">{{ $title }}</h3>
            <p class="text-[14.5px] leading-relaxed text-ink2">{{ $text }}</p>
        </li>
    @endforeach
</ol>
