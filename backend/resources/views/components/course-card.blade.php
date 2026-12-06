@props(['course'])
@php
    $isQuran = $course->track->code === \App\Models\Track::QURAN;
    $cohort = $course->openCohorts->first();
@endphp
<a href="{{ route('courses.show', $course) }}" class="group flex flex-col overflow-hidden rounded-[20px] border border-line bg-card no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
    <x-ui.hero-panel :tone="$isQuran ? 'em' : 'teal'" gradient class="h-36 !rounded-none !shadow-none">
        <div class="flex h-full items-end p-4">
            <span class="font-arabic text-2xl font-bold text-white {{ $isQuran ? 'quran-text' : '' }}"><bdi>{{ $course->title_ar }}</bdi></span>@if ($isQuran)<span aria-hidden="true" class="h-2.5 w-2.5 rounded-full bg-gold"></span>@endif
        </div>
    </x-ui.hero-panel>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center gap-2">
            <x-track-badge :track="$course->track" />
            <x-ui.chip tone="dim">{{ $course->level->label() }}</x-ui.chip>
            @if ($course->audience === 'kids')<x-ui.chip tone="gold">{{ __('Kids') }}</x-ui.chip>@endif
        </div>
        <h3 class="mt-3 text-[17px] font-semibold leading-[1.3] text-ink group-hover:text-teal-x">{{ $course->tr('title') }}</h3>
        <p class="mt-1.5 line-clamp-2 text-[13.5px] leading-[1.45] text-ink2">{{ $course->tr('summary') }}</p>
        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px] text-ink2">
            <span class="flex items-center gap-1"><x-ui.icon name="calendar" class="h-4 w-4" />{{ trans_choice(':count week|:count weeks', $course->duration_weeks) }}</span>
            <span class="flex items-center gap-1"><x-ui.icon name="video" class="h-4 w-4" />{{ __('Weekly live class') }}</span>
        </div>
        <div class="mt-5 flex items-end justify-between border-t border-line pt-4">
            <div>
                <p class="text-[13px] text-ink2">{{ $cohort ? __('Next cohort: :date', ['date' => $cohort->starts_on->translatedFormat('j M')]) : __('New cohorts soon') }}</p>
                <p class="text-lg font-semibold text-ink tabular-nums"><x-money :amount="$course->price" /></p>
            </div>
            <span aria-hidden="true" class="flex h-9 w-9 items-center justify-center rounded-full {{ $isQuran ? 'bg-em' : 'bg-teal' }} text-white"><x-ui.icon name="chevron" class="h-4 w-4" /></span>
        </div>
    </div>
</a>
