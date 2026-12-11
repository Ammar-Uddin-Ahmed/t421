@props(['course'])
@php
    $isQuran = $course->track->code === \App\Models\Track::QURAN;
    $cohort = $course->openCohorts->first();
@endphp
{{-- Course card (design v5): dark cover with the glowing medallion, a dome outline and the Arabic title, then level chips, summary, meta and price. --}}
<a href="{{ route('courses.show', $course) }}" class="card-lift group flex flex-col overflow-hidden rounded-[28px] no-underline transition motion-safe:hover:-translate-y-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
    <div class="px-4 pt-4">
        <div @class(['frame-gold relative flex h-44 items-end justify-center overflow-hidden rounded-[20px] px-6 pb-7 text-center text-white', 'bg-[var(--quran-accent)]' => $isQuran, 'bg-ink-surface' => ! $isQuran])>
            <x-star-pattern class="star-pattern--rise" />
            <span class="dome-frame absolute bottom-0 left-1/2 aspect-[100/118] h-[94%] -translate-x-1/2" aria-hidden="true"></span>
            <span class="relative max-w-[70%] font-arabic text-[22px] font-bold leading-snug [text-shadow:0_2px_14px_rgb(6_63_51/0.95)]"><bdi>{{ $course->title_ar }}</bdi></span>
        </div>
    </div>
    <div class="flex flex-1 flex-col px-6 pb-6 pt-5">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.chip tone="dim">{{ $course->level->label() }}</x-ui.chip>
            @if ($course->audience === 'kids')<x-ui.chip tone="gold">{{ __('Kids') }}</x-ui.chip>@endif
            @if ($course->relationLoaded('dialect') && $course->dialect)<x-ui.chip tone="dim">{{ $course->dialect->tr('name') }}@if ($course->cefr_level) · {{ $course->cefr_level->value }}@endif</x-ui.chip>@endif
            @if ($course->is_demo)<x-ui.chip tone="gold" data-testid="demo-chip">{{ __('DEMO') }}</x-ui.chip>@endif
        </div>
        <h3 class="mt-3 text-[19px] font-semibold leading-[1.3] text-ink">{{ $course->tr('title') }}</h3>
        <p class="mt-2 line-clamp-2 text-[14px] leading-relaxed text-ink2">{{ $course->tr('summary') }}</p>
        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px] text-ink2">
            <span class="flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-4 w-4" />{{ trans_choice(':count week|:count weeks', $course->duration_weeks) }}</span>
            <span class="flex items-center gap-1.5"><x-ui.icon name="video" class="h-4 w-4" />{{ __('Weekly live class') }}</span>
        </div>
        <div class="mt-auto flex items-end justify-between gap-3 pt-6">
            <div>
                <p class="text-[12.5px] text-ink2">{{ $cohort ? __('Next cohort: :date', ['date' => $cohort->starts_on->translatedFormat('j M')]) : __('New cohorts soon') }}</p>
                <p class="text-[20px] font-semibold text-ink tabular-nums"><x-money :amount="$course->price" /></p>
            </div>
            <span aria-hidden="true" class="btn-gold grid h-12 w-12 place-items-center rounded-full"><x-ui.icon name="chevron" class="h-5 w-5 rtl:rotate-180" /></span>
        </div>
    </div>
</a>
