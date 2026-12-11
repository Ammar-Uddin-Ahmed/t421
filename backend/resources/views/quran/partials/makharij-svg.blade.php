{{-- Lisan's own simplified side view of the head (F-015). Points are numbered; the list beside it names each one. --}}
<svg viewBox="0 0 200 200" class="h-auto w-full max-w-[420px]" role="img" aria-labelledby="makharij-title">
    <title id="makharij-title">{{ __('quran_study.makharij_intro') }}</title>
    <path d="{{ $diagram['outline']['head'] }}" fill="#F6EFE2" stroke="#5E5E5E" stroke-width="1.5" />
    @foreach (['nose', 'tongue', 'throat'] as $part)
        <path d="{{ $diagram['outline'][$part] }}" fill="none" stroke="#8A6A2B" stroke-width="2" stroke-linecap="round" />
    @endforeach
    @foreach ($diagram['points'] as $n => $p)
        <g>
            <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4.5" fill="#187A56" />
            <text x="{{ $p['x'] }}" y="{{ $p['y'] + 2 }}" font-size="5.5" text-anchor="middle" fill="#fff" aria-hidden="true">{{ $n + 1 }}</text>
        </g>
    @endforeach
</svg>
