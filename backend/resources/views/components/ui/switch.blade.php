@props(['label', 'name' => null, 'checked' => false, 'disabled' => false])
{{-- Lisan v2 switch: a real <input type="checkbox" role="switch"> with a 48x28 track. Props: label (accessible name, visually hidden; pair it with visible text
     such as x-ui.settings-row), name, checked, disabled. The thumb uses inset-inline-start so it mirrors in RTL. Extra attributes (wire:model, x-model) go on the input. --}}
<label class="inline-flex min-h-[44px] flex-none cursor-pointer items-center">
    <input type="checkbox" role="switch" class="peer sr-only" @if ($name) name="{{ $name }}" @endif @checked($checked) @disabled($disabled) {{ $attributes }}>
    <span class="sr-only">{{ $label }}</span>
    <span aria-hidden="true" class="relative block h-7 w-12 rounded-full bg-line2 motion-safe:transition-colors peer-checked:bg-teal peer-disabled:opacity-50 peer-focus-visible:ring-2 peer-focus-visible:ring-teal peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-paper peer-checked:[&>span]:start-[23px]">
        <span class="absolute start-[3px] top-[3px] h-[22px] w-[22px] rounded-full bg-white shadow-[0_1px_2px_rgb(0_0_0/0.2)] motion-safe:transition-[inset-inline-start]"></span>
    </span>
</label>
