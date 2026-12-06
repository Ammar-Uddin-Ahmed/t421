@props(['title' => null, 'track' => null])
{{-- Signed-in learner shell (V3): the global header (nav, streak and points chips, avatar menu) from layouts.app, with the page content below it.
     The v2 sidebar is gone: its links are in the header. Props: title. The slot is the page content (give it its own max-width and padding). --}}
<x-layouts.app :title="$title" :track="$track">
    <div class="min-w-0">
        {{ $slot }}
    </div>
</x-layouts.app>
