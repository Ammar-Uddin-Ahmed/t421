@props(['items' => []])
{{-- v5 FAQ: native details/summary accordion (keyboard and screen-reader friendly). $items: list of [question, answer]. --}}
<div {{ $attributes->class('divide-y divide-line rounded-[28px] border border-line bg-card') }}>
    @foreach ($items as [$q, $a])
        <details class="group px-6 py-2 sm:px-8" @if ($loop->first) open @endif>
            <summary class="flex min-h-[64px] cursor-pointer list-none items-center gap-4 text-[17px] font-semibold [&::-webkit-details-marker]:hidden">
                <span class="flex-1">{{ $q }}</span>
                <span class="grid h-9 w-9 flex-none place-items-center rounded-full bg-sunk text-ink2 transition group-open:rotate-45"><x-ui.icon name="plus" class="h-4 w-4" /></span>
            </summary>
            <p class="pb-5 text-[15px] leading-relaxed text-ink2">{{ $a }}</p>
        </details>
    @endforeach
</div>
