@props(['id'])
{{-- Save toggle for a religious content card. Needs the religiousContent() Alpine scope of content/index (saved items stay on this device). --}}
<button type="button" @click="toggleSaved({{ (int) $id }})" :aria-pressed="isSaved({{ (int) $id }}).toString()"
        :aria-label="isSaved({{ (int) $id }}) ? @js(__('Remove from saved')) : @js(__('Save'))" aria-label="{{ __('Save') }}"
        class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-ink2 hover:bg-sunk hover:text-[var(--accent-ink)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">
    <span x-show="!isSaved({{ (int) $id }})"><x-ui.icon name="bookmark" class="h-[18px] w-[18px]" /></span>
    <span x-show="isSaved({{ (int) $id }})" x-cloak class="text-[var(--accent)]"><x-ui.icon name="bookmark-fill" class="h-[18px] w-[18px]" /></span>
</button>
