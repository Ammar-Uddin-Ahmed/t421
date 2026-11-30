@props(['course'])
@php
    $isQuran = $course->track->code === \App\Models\Track::QURAN;
    $cohort = $course->openCohorts->first();
@endphp
<a href="{{ route('courses.show', $course) }}" class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-md">
    <div @class(['relative h-36 overflow-hidden', 'bg-gradient-to-br from-quran-600 to-quran-700' => $isQuran, 'bg-gradient-to-br from-pro-600 to-brand-900' => ! $isQuran])>
        <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px;"></div>
        <div class="absolute bottom-3 start-4 end-4 flex items-end justify-between">
            <span class="font-arabic text-2xl font-bold text-white/95 {{ $isQuran ? 'quran-text' : '' }}"><bdi>{{ $course->title_ar }}</bdi></span>
            @if ($isQuran)<span class="h-2.5 w-2.5 rounded-full bg-gold-500"></span>@endif
        </div>
    </div>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center gap-2">
            <x-track-badge :track="$course->track" />
            <span class="pill bg-sand-100 text-muted">{{ $course->level->label() }}</span>
            @if ($course->audience === 'kids')<span class="pill bg-gold-100 text-gold-500">{{ __('Kids') }}</span>@endif
        </div>
        <h3 class="mt-3 text-lg font-bold leading-snug text-ink group-hover:text-brand-700">{{ $course->tr('title') }}</h3>
        <p class="mt-1.5 line-clamp-2 text-sm text-muted">{{ $course->tr('summary') }}</p>
        <div class="mt-4 flex items-center gap-4 text-xs text-muted">
            <span class="flex items-center gap-1"><x-lisan-icon name="calendar" class="h-4 w-4" />{{ trans_choice(':count week|:count weeks', $course->duration_weeks) }}</span>
            <span class="flex items-center gap-1"><x-lisan-icon name="video" class="h-4 w-4" />{{ __('Weekly live class') }}</span>
        </div>
        <div class="mt-auto flex items-end justify-between border-t border-sand-200 pt-4 mt-5">
            <div>
                <p class="text-xs text-muted">{{ $cohort ? __('Next cohort: :date', ['date' => $cohort->starts_on->translatedFormat('j M')]) : __('New cohorts soon') }}</p>
                <p class="text-lg font-extrabold text-ink"><x-money :amount="$course->price" /></p>
            </div>
            <span @class(['flex h-9 w-9 items-center justify-center rounded-full text-white', 'bg-quran-600' => $isQuran, 'bg-pro-600' => ! $isQuran])><x-lisan-icon name="arrow" class="h-4 w-4" /></span>
        </div>
    </div>
</a>
