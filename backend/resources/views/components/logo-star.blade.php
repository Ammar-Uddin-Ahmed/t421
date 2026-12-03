@props(['variant' => 'teal'])
{{-- Lisan logo mark (design v2): a filled eight-point star with a white ل. Size it with width/height classes, e.g. class="h-9 w-9".
     Variants: teal (Arabic app), em (Quran track), gold (rewards), light (on dark or teal panels). --}}
<span {{ $attributes->class(['logo-star', 'logo-star--'.$variant => $variant !== 'teal']) }} role="img" aria-label="Lisan">
    <svg viewBox="0 0 40 40" aria-hidden="true"><path d="M8 8h24v24H8z"/><path d="M20 3l17 17-17 17L3 20z"/></svg>
    <b aria-hidden="true">ل</b>
</span>
