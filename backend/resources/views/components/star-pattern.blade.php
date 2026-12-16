@props(['light' => false])
{{-- Option F ornament (docs/brand/art/make_ornament.py): a faint glowing star-and-cross lattice and a glowing gold medallion, cropped
     at the inline end in wide panels and centred in small boxes. Place it as the first child of a `relative overflow-hidden` panel and
     put the content after it in a `relative` wrapper. `light` (tinted and ivory grounds) keeps only the lattice. Modifiers:
     star-pattern--rise (medallion rising from the bottom edge, for covers), star-pattern--corners (one medallion in each bottom corner,
     no lattice; with `light` it is the other way round). Decorative only, and never holds text. --}}
<div {{ $attributes->class(['star-pattern absolute inset-0', 'star-pattern--light' => $light]) }} aria-hidden="true">
    <span class="art-lattice"></span>
    <span class="art-medallion"></span>
    <span class="art-medallion art-medallion--2"></span>
    <span class="art-dome-line"></span>
</div>
