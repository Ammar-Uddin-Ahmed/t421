{{-- Panel brand: the Lisan star mark, the name and which panel this is. The theme restyles it for the sidebar, the drawer and the sign-in card. --}}
<span class="lisan-brand">
    <x-logo-star class="lisan-brand-mark" />
    <span class="lisan-brand-text">
        <span class="lisan-brand-name">{{ __('Lisan') }}</span>
        <span class="lisan-brand-portal">{{ \App\Filament\Support\LisanPanel::portalName() }}</span>
    </span>
</span>
