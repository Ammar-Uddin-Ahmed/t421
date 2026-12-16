<header class="fi-header lisan-band--split">
    <div>
        <p class="lisan-eyebrow">{{ __('Your teaching day') }}</p>
        <h1 class="fi-header-heading">{{ $heading }}</h1>
        <p class="fi-header-subheading">{{ $subheading }}</p>
    </div>
    @livewire(\App\Filament\Tutor\Widgets\NextClass::class)
</header>
