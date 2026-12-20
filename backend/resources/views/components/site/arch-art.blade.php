@props(['tone' => 'accent', 'dark' => false])
{{-- v5 brand seal ("A · Seal", replaces the dome arch): the gold medallion with a clean disc in its centre, framed by a double gold
     ring with a soft glow. The content goes in the disc, so no ornament line ever crosses it.
     tone: the disc colour, accent (site accent) or ink (deep surface). dark: the seal sits on a dark band, so the medallion glows;
     otherwise it gets its own deep green disc, for ivory and tinted grounds. The seal is square and sizes its content to its own width:
     use .seal-logo, .seal-icon, .seal-title, .seal-code, .seal-text and .seal-rule in the slot. Decorative frame; the slot is read. --}}
<div {{ $attributes->class(['seal', 'seal--ink' => $tone === 'ink', 'seal--dark' => $dark]) }}>
    <span class="seal-art" aria-hidden="true"></span>
    <div class="seal-disc">{{ $slot }}</div>
</div>
