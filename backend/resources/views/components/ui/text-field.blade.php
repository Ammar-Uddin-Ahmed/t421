@props(['label', 'name', 'id' => null, 'type' => 'text', 'value' => null, 'helper' => null, 'error' => null, 'placeholder' => null])
{{-- Lisan v2 text field: visible <label for>, 52px input radius 16, helper text and error (icon + text, aria-invalid + aria-describedby).
     Props: label, name, id (defaults to the name), type, value, helper, error, placeholder. Extra attributes (required, autocomplete, wire:model) go on the input. --}}
@php
    $fieldId = $id ?? $name;
    $describedBy = trim(($helper ? $fieldId.'-helper ' : '').($error ? $fieldId.'-error' : ''));
@endphp
<div class="flex flex-col gap-1.5">
    <label for="{{ $fieldId }}" class="text-[14px] font-semibold text-ink">{{ $label }}</label>
    <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}" @if ($value !== null) value="{{ $value }}" @endif @if ($placeholder) placeholder="{{ $placeholder }}" @endif
           @if (in_array($type, ['email', 'url', 'tel'], true)) dir="ltr" @endif @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
           {{ $attributes->class(['min-h-[52px] w-full rounded-2xl border-0 bg-card px-4 text-[15px] text-ink placeholder:text-ink2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper', $error ? 'shadow-[inset_0_0_0_1.5px_var(--bad)]' : 'shadow-[inset_0_0_0_1.5px_var(--line2)]']) }}>
    @if ($helper)<p id="{{ $fieldId }}-helper" class="text-[13.5px] leading-snug text-ink2">{{ $helper }}</p>@endif
    @if ($error)
        <p id="{{ $fieldId }}-error" class="flex items-start gap-1.5 text-[13.5px] font-medium leading-snug text-bad"><x-ui.icon name="info" class="mt-px h-4 w-4" />{{ $error }}</p>
    @endif
</div>
