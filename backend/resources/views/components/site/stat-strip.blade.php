@props(['stats' => []])
{{-- v5 floating stats strip: icon, value and label per item. $stats: list of [icon, value, label]. Only real figures. --}}
<div {{ $attributes->class('card-lift relative z-10 grid gap-y-5 rounded-[28px] px-6 py-6 sm:grid-cols-2 lg:grid-cols-4 lg:px-8') }}>
    @foreach ($stats as [$icon, $value, $label])
        <div @class(['flex items-center gap-4', 'lg:border-s lg:border-line lg:ps-8' => ! $loop->first])>
            <span class="grid h-12 w-12 flex-none place-items-center rounded-2xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon :name="$icon" class="h-6 w-6" /></span>
            <span class="flex flex-col"><span class="text-[20px] font-semibold leading-tight tabular-nums">{{ $value }}</span><span class="text-[13.5px] text-ink2">{{ $label }}</span></span>
        </div>
    @endforeach
</div>
