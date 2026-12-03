@props(['items', 'label', 'mode' => 'tabs'])
{{-- Lisan v2 segmented control. Props: label (accessible name of the group), mode tabs (role=tablist/tab, aria-selected) | radio (role=radiogroup/radio, aria-checked)
     | links (nav of <a>, aria-current), items = [['label' => 'Class', 'selected' => true, 'href' => '/x' (links mode), 'value' => 'class' (optional, data-value), 'controls' => 'panel-id' (tabs)]].
     Buttons carry type=button; wire behaviour (Alpine/Livewire) with extra attributes on the item via 'attrs'. --}}
@php
    $optionBase = 'inline-flex min-h-[44px] flex-1 basis-0 cursor-pointer items-center justify-center gap-1.5 rounded-[11px] px-3 text-[13.5px] leading-none no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
    $groupRole = ['tabs' => 'tablist', 'radio' => 'radiogroup', 'links' => null][$mode] ?? 'tablist';
@endphp
<div {{ $attributes->class('flex gap-1 rounded-[14px] bg-sunk p-1') }} @if ($groupRole) role="{{ $groupRole }}" @endif aria-label="{{ $label }}">
    @foreach ($items as $item)
        @php
            $selected = (bool) ($item['selected'] ?? false);
            $state = $selected ? 'bg-card font-semibold text-ink shadow-[0_1px_2px_rgb(14_42_51/0.14)]' : 'bg-transparent font-medium text-ink2';
        @endphp
        @if ($mode === 'links')
            <a href="{{ $item['href'] ?? '#' }}" @if ($selected) aria-current="page" @endif class="{{ $optionBase }} {{ $state }}">{{ $item['label'] }}</a>
        @else
            <button type="button" role="{{ $mode === 'radio' ? 'radio' : 'tab' }}"
                    @if ($mode === 'radio') aria-checked="{{ $selected ? 'true' : 'false' }}" @else aria-selected="{{ $selected ? 'true' : 'false' }}" @endif
                    @if (isset($item['controls'])) aria-controls="{{ $item['controls'] }}" @endif
                    @if (isset($item['value'])) data-value="{{ $item['value'] }}" @endif
                    class="{{ $optionBase }} {{ $state }}">{{ $item['label'] }}</button>
        @endif
    @endforeach
</div>
