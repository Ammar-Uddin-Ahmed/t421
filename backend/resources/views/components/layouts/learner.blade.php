@props(['title' => null, 'track' => null])
{{-- Signed-in learner shell: the global header/footer from layouts.app, plus the v2 ink sidebar (inline-start on desktop, stacked above the content on phones).
     Sidebar items only for pages that exist. Props: title. The slot is the page content (give it its own max-width and padding). --}}
@php
    $learnerItems = [
        ['label' => __('My learning'), 'href' => route('dashboard'), 'icon' => 'home', 'active' => request()->routeIs('dashboard', 'learn.*')],
        ['label' => __('Leaderboard'), 'href' => route('leaderboard'), 'icon' => 'trophy', 'active' => request()->routeIs('leaderboard')],
        ['label' => __('Messages'), 'href' => route('chat'), 'icon' => 'chat', 'active' => request()->routeIs('chat')],
        ['label' => __('Account & invoices'), 'href' => route('account'), 'icon' => 'receipt', 'active' => request()->routeIs('account')],
    ];
@endphp
<x-layouts.app :title="$title" :track="$track">
    <div class="flex flex-col lg:flex-row lg:items-stretch">
        <x-ui.sidebar :items="$learnerItems" :label="__('Learner navigation')" class="lg:min-h-[calc(100vh-4rem)]" />
        <div class="min-w-0 flex-1">
            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
