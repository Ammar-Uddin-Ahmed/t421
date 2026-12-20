<header class="fi-header lisan-band--centred">
    <p class="lisan-eyebrow lisan-eyebrow--both">{{ __('Scholarly review') }}</p>
    <h1 class="fi-header-heading">{{ $heading }}</h1>
    <p class="fi-header-subheading">{{ $subheading }}</p>
    @livewire(\App\Filament\Scholar\Widgets\ScholarStatsOverview::class)
</header>
