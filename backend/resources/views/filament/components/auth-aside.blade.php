{{-- Decorative brand panel beside the sign-in card, one picture per panel: admin shows both apps as two arches, the tutor portal
     the gold medallion with an office phrase, the scholar portal the brand seal. Interface text only, never Quran text. --}}
@php
    $panel = filament()->getId();
    $isArabic = app()->getLocale() === 'ar';
    $apps = [
        ['pro', __('Lisan Pro'), 'لسان المهني', __('Arabic for the workplace')],
        ['quran', __('Lisan Quran'), 'لسان القرآن', __('Understand the Quran you recite')],
    ];
@endphp
<aside class="lisan-auth-aside lisan-auth-aside--{{ $panel }}" aria-hidden="true">
    <div class="lisan-auth-brand">
        <x-logo-star variant="light" class="lisan-auth-mark" />
        <span>{{ __('Lisan') }}</span>
    </div>

    <div class="lisan-auth-body">
        @if ($panel === 'tutor')
            <p class="lisan-auth-title">{{ __('Your learners are ready.') }} <span class="lisan-hl">{{ __('Teach them live.') }}</span></p>
            <p class="lisan-auth-text">{{ __('Your classes, cohorts and learner messages in one place.') }}</p>
            <div class="lisan-auth-phrase">
                <span class="lisan-auth-phrase-label">{{ __('Workplace phrase') }}</span>
                <span class="lisan-auth-phrase-ar" lang="ar" dir="rtl">هل يمكننا تحديد موعد؟</span>
                @unless ($isArabic)
                    <span class="lisan-auth-phrase-text">{{ __('Can we set an appointment?') }}</span>
                @endunless
            </div>
        @elseif ($panel === 'scholar')
            <div class="lisan-seal lisan-seal--dark">
                <div class="lisan-seal-disc">
                    <x-logo-star variant="light" class="lisan-seal-mark" />
                    <span class="lisan-seal-name" lang="ar" dir="rtl">لسان القرآن</span>
                    <span>{{ __('Scholar portal') }}</span>
                </div>
            </div>
            <p class="lisan-auth-title">{{ __('Read it with care.') }} <span class="lisan-hl">{{ __('Then decide.') }}</span></p>
            <p class="lisan-auth-text">{{ __('Content reviews, error reports and learner questions in one place.') }}</p>
        @else
            <p class="lisan-auth-title">{{ __('Two apps.') }} <span class="lisan-hl">{{ __('One academy to run.') }}</span></p>
            <p class="lisan-auth-text">{{ __('Courses, cohorts, payments and learners in one place.') }}</p>
            <div class="lisan-arches">
                @foreach ($apps as [$code, $name, $arabic, $tagline])
                    <div class="lisan-arch lisan-arch--{{ $code }}">
                        <x-logo-star variant="light" class="lisan-arch-mark" />
                        <span class="lisan-arch-ar" lang="ar" dir="rtl">{{ $arabic }}</span>
                        @unless ($isArabic)
                            <span class="lisan-arch-name">{{ $name }}</span>
                        @endunless
                        <span class="lisan-arch-text">{{ $tagline }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</aside>
