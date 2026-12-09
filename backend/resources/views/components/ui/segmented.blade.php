@props(['items', 'label', 'mode' => 'buttons'])
{{-- Lisan v2 segmented control.
     Props: label (accessible name of the group), mode, items = [['label' => 'Class', 'selected' => true, 'value' => 'class' (optional), 'href' => '/x' (links mode), 'controls' => 'panel-id' (tabs mode)]].
     mode buttons (default) = a group of buttons, one pressed (aria-pressed). Tab moves between the buttons; no arrow keys.
     mode tabs    = ONLY for switching tab panels: role=tablist/tab, aria-selected, roving tabindex, Left/Right/Home/End keys (mirrored in RTL).
     mode links   = a nav of links, the current one has aria-current="page".
     Buttons and tabs keep their own selected state (Alpine) and dispatch a `segment-change` event ({ index, value }) for the page to listen to.
     Styling follows the aria attributes, so the selected look also renders without JavaScript. --}}
@php
    $optionBase = 'inline-flex min-h-[44px] flex-1 basis-0 cursor-pointer items-center justify-center gap-1.5 rounded-[11px] bg-transparent px-3 text-[13.5px] font-medium leading-none text-ink2 no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper aria-pressed:bg-card aria-pressed:font-semibold aria-pressed:text-ink aria-pressed:shadow-[0_1px_2px_rgb(38_70_58/0.14)] aria-selected:bg-card aria-selected:font-semibold aria-selected:text-ink aria-selected:shadow-[0_1px_2px_rgb(38_70_58/0.14)] aria-[current=page]:bg-card aria-[current=page]:font-semibold aria-[current=page]:text-ink aria-[current=page]:shadow-[0_1px_2px_rgb(38_70_58/0.14)]';
    $found = collect($items)->search(fn ($item) => (bool) ($item['selected'] ?? false));
    $selectedIndex = $found === false ? 0 : $found;
@endphp
@if ($mode === 'links')
    <nav {{ $attributes->class('flex gap-1 rounded-[14px] bg-sunk p-1') }} aria-label="{{ $label }}">
        @foreach ($items as $item)
            <a href="{{ $item['href'] ?? '#' }}" @if ($item['selected'] ?? false) aria-current="page" @endif class="{{ $optionBase }}">{{ $item['label'] }}</a>
        @endforeach
    </nav>
@else
    <div {{ $attributes->class('flex gap-1 rounded-[14px] bg-sunk p-1') }}
         role="{{ $mode === 'tabs' ? 'tablist' : 'group' }}" aria-label="{{ $label }}"
         x-data="{
            active: {{ (int) $selectedIndex }},
            select(index, value) { this.active = index; this.$dispatch('segment-change', { index: index, value: value }); },
            onKey(event) {
                @if ($mode === 'tabs')
                const tabs = Array.from(this.$root.querySelectorAll('[role=tab]'));
                let i = tabs.indexOf(document.activeElement);
                if (i < 0 || ! ['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) { return; }
                const rtl = getComputedStyle(this.$root).direction === 'rtl';
                if (event.key === 'Home') { i = 0; }
                else if (event.key === 'End') { i = tabs.length - 1; }
                else { i = (i + ((event.key === 'ArrowRight') !== rtl ? 1 : -1) + tabs.length) % tabs.length; }
                event.preventDefault();
                tabs[i].focus();
                tabs[i].click();
                @endif
            }
         }"
         @if ($mode === 'tabs') @keydown="onKey($event)" @endif>
        @foreach ($items as $i => $item)
            @php $selected = $i === $selectedIndex; @endphp
            <button type="button" class="{{ $optionBase }}"
                    @if ($mode === 'tabs')
                        role="tab" aria-selected="{{ $selected ? 'true' : 'false' }}" x-bind:aria-selected="(active === {{ $i }}).toString()"
                        tabindex="{{ $selected ? '0' : '-1' }}" x-bind:tabindex="active === {{ $i }} ? 0 : -1"
                        @if (isset($item['controls'])) aria-controls="{{ $item['controls'] }}" @endif
                    @else
                        aria-pressed="{{ $selected ? 'true' : 'false' }}" x-bind:aria-pressed="(active === {{ $i }}).toString()"
                    @endif
                    @if (isset($item['value'])) data-value="{{ $item['value'] }}" @endif
                    x-on:click="select({{ $i }}, @js($item['value'] ?? $i))">{{ $item['label'] }}</button>
        @endforeach
    </div>
@endif
