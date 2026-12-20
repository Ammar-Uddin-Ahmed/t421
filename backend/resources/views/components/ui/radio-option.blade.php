@props(['name', 'value', 'label', 'sublabel' => null, 'checked' => false, 'disabled' => false, 'required' => false, 'state' => null, 'stateLabel' => null])
{{-- Lisan v2 radio option: a <label> (min 60px, radius 16) wrapping a real radio input. Props: name, value, label, sublabel, checked, disabled, required (passed to the input so the browser enforces it),
     state null|good|bad (result after answering; also shows an icon and stateLabel text, e.g. "Correct" / "Incorrect", never colour alone).
     Put options of one question inside a <fieldset><legend> or role=radiogroup. --}}
@php
    $surface = match ($state) {
        'good' => 'bg-ok-t shadow-[inset_0_0_0_1.5px_var(--ok-line)]',
        'bad' => 'bg-bad-t shadow-[inset_0_0_0_1.5px_var(--bad-line)]',
        default => 'bg-card shadow-[inset_0_0_0_1.5px_var(--line)] has-[:checked]:bg-teal-t has-[:checked]:shadow-[inset_0_0_0_2px_var(--teal)]',
    };
@endphp
<label {{ $attributes->class(['relative flex min-h-[60px] cursor-pointer items-center gap-3 rounded-2xl px-3.5 py-2.5 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal has-[:focus-visible]:ring-offset-2 has-[:focus-visible]:ring-offset-paper', $surface, 'cursor-not-allowed opacity-60' => $disabled]) }}>
    <input type="radio" class="peer sr-only" name="{{ $name }}" value="{{ $value }}" @checked($checked) @disabled($disabled) @required($required)>
    <span aria-hidden="true" class="h-[22px] w-[22px] flex-none rounded-full bg-card shadow-[inset_0_0_0_2px_var(--line2)] peer-checked:shadow-[inset_0_0_0_7px_var(--teal)]"></span>
    @isset($mark){{ $mark }}@endisset
    <span class="min-w-0 flex-1">
        <span class="block text-[15px] font-medium">{{ $label }}</span>
        @if ($sublabel)<span class="block text-[13.5px] leading-snug text-ink2">{{ $sublabel }}</span>@endif
    </span>
    @if ($state)
        <span class="inline-flex flex-none items-center gap-1 text-[13px] font-semibold {{ $state === 'good' ? 'text-ok' : 'text-bad' }}">
            <x-ui.icon :name="$state === 'good' ? 'check' : 'x'" class="h-4 w-4" />{{ $stateLabel }}
        </span>
    @endif
</label>
