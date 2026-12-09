{{-- Decorative brand panel beside the panel sign-in card: deep teal with a mihrab arch drawn in CSS and SVG. --}}
@php
    $isTutor = filament()->getId() === 'tutor';
@endphp
<aside class="lisan-auth-aside" aria-hidden="true">
    <div class="lisan-auth-aside-brand">
        <x-logo-mark variant="light" class="lisan-auth-aside-mark" />
        <span>Lisan</span>
    </div>

    <div class="lisan-auth-arch">
        <span class="lisan-auth-ornament">{{ $isTutor ? __('Tutor portal') : __('Admin console') }}</span>
        <p class="lisan-auth-arch-title">
            {{ $isTutor ? __('Teach your cohorts live.') : __('Run the academy.') }}
        </p>
        <p class="lisan-auth-arch-text">
            {{ $isTutor
                ? __('Your classes, cohorts and learner messages in one place.')
                : __('Courses, cohorts, payments and learners in one place.') }}
        </p>
    </div>

    <svg class="lisan-auth-arches" viewBox="0 0 400 220" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M40 220V130C40 70 120 30 200 8c80 22 160 62 160 122v90" />
        <path d="M80 220V136c0-46 60-78 120-98 60 20 120 52 120 98v84" />
        <path d="M120 220v-80c0-32 40-56 80-70 40 14 80 38 80 70v80" />
    </svg>
</aside>
