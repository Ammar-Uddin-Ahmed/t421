@php
    $current = app()->getLocale();
    $link = 'text-decoration: none; padding: .125rem .5rem; border-radius: .375rem;';
    $active = $link.' font-weight: 600; color: var(--primary-700); background: var(--primary-50);';
    $idle = $link.' color: var(--gray-500);';
@endphp
<div style="display: flex; justify-content: center; align-items: center; gap: .5rem; font-size: .875rem; margin-top: .5rem;">
    <a href="{{ \App\Filament\Support\LisanPanel::languageUrl('en') }}" lang="en" style="{{ $current === 'en' ? $active : $idle }}">EN</a>
    <span style="color: var(--gray-300);">|</span>
    <a href="{{ \App\Filament\Support\LisanPanel::languageUrl('ar') }}" lang="ar" style="{{ $current === 'ar' ? $active : $idle }}">عربي</a>
    <span style="color: var(--gray-300);">|</span>
    <a href="{{ \App\Filament\Support\LisanPanel::languageUrl('ur') }}" lang="ur" style="{{ $current === 'ur' ? $active : $idle }}">اردو</a>
</div>
