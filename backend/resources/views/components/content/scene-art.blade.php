@props(['index' => 0])

{{-- Decorative landscape behind a story scene: dunes, night sky, sea or palms. Never people (F-099). Hidden from screen readers. --}}
@php $scene = $index % 4; @endphp
<svg viewBox="0 0 800 240" preserveAspectRatio="xMidYMax slice" aria-hidden="true" {{ $attributes->class('block h-full w-full') }}>
    @switch($scene)
        @case(0)
            <rect width="800" height="240" fill="#f7dfb4" /><circle cx="610" cy="82" r="38" fill="#eda94a" />
            <path d="M0 160q200-70 420 0t380-20v100H0z" fill="#e0b678" /><path d="M0 195q240-60 460 5t340-15v55H0z" fill="#c99654" />
            @break
        @case(1)
            <rect width="800" height="240" fill="#173b4d" /><path d="M620 42a40 40 0 1 0 38 56a32 32 0 1 1-38-56z" fill="#f3d58a" />
            @foreach ([[90, 50], [180, 92], [265, 38], [350, 78], [450, 45], [535, 100], [720, 60]] as [$x, $y])<circle cx="{{ $x }}" cy="{{ $y }}" r="3" fill="#f3d58a" />@endforeach
            <path d="M0 190q180-60 400-5t400-10v65H0z" fill="#0f2a38" />
            @break
        @case(2)
            <rect width="800" height="240" fill="#d7ecef" /><circle cx="190" cy="75" r="32" fill="#f3c873" />
            <path d="M0 140q50-18 100 0t100 0 100 0 100 0 100 0 100 0 100 0 100 0v100H0z" fill="#7fb9c2" /><path d="M0 180q50-18 100 0t100 0 100 0 100 0 100 0 100 0 100 0 100 0v60H0z" fill="#3f8793" />
            @break
        @default
            <rect width="800" height="240" fill="#e3eed9" /><path d="M0 185q220-50 430 0t370-10v65H0z" fill="#8bb27c" />
            @foreach ([[150, 1], [600, 1.15], [680, 0.8]] as [$x, $s])
                <g transform="translate({{ $x }} 200) scale({{ $s }})"><path d="M-5 0q8-50 0-100h9q6 50 3 100z" fill="#8a6239" /><path d="M0-98q-45-28-62 14q30-18 62-14q-20-48 18-52q-10 24-18 52q50-34 66 8q-32-14-66-8" fill="#3d7a4e" /></g>
            @endforeach
            <path d="M0 212q260-30 480 0t320-5v33H0z" fill="#5f9160" />
    @endswitch
</svg>
