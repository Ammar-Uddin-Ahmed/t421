<x-layouts.teacher :title="__('Classes')">
    {{-- Tutor classes (design v5): ornament header on a soft accent band, then each cohort as an arch-topped card. --}}
    <section class="wash-accent border-b border-line">
        <div class="mx-auto max-w-[1200px] px-4 py-10 sm:px-8 lg:py-12">
            <x-site.heading level="h1" :eyebrow="__('Teacher view')" :title="__('Classes')" />
        </div>
    </section>

    <div class="mx-auto max-w-[1200px] px-4 pb-16 pt-10 sm:px-8">
        @if ($cohorts->isEmpty())
            <div class="card-lift rounded-[28px] p-10 text-center">
                <span class="arch-sm frame-gold mx-auto grid h-24 w-20 place-items-center bg-gold-t text-gold-x"><x-ui.icon name="group" class="h-8 w-8" /></span>
                <p class="mt-4 text-[15px] text-ink2">{{ __('You have no classes yet.') }}</p>
            </div>
        @else
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cohorts as $cohort)
                    <li>
                        <a href="{{ route('teach.cohort', $cohort) }}" class="card-lift group flex h-full flex-col overflow-hidden rounded-[28px] text-ink no-underline transition motion-safe:hover:-translate-y-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper">
                            <div class="px-4 pt-4">
                                <div class="arch-sm frame-gold relative flex h-32 items-center justify-center overflow-hidden bg-[var(--accent-t)] px-6 text-center">
                                    <x-star-pattern class="opacity-60" />
                                    <span class="relative font-arabic text-[20px] font-bold leading-snug text-[var(--accent-ink)]"><bdi>{{ $cohort->course->title_ar }}</bdi></span>
                                </div>
                            </div>
                            <div class="flex flex-1 flex-col px-6 pb-6 pt-5">
                                <p class="text-[18px] font-semibold leading-[1.3] group-hover:text-[var(--accent-ink)]">{{ app()->getLocale() === 'ar' ? $cohort->course->title_ar : $cohort->course->title_en }}</p>
                                <p class="mt-1 text-[14px] text-ink2">{{ $cohort->name }}</p>
                                <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-5 text-[13.5px]">
                                    <span class="inline-flex items-center gap-1.5 text-ink2"><x-ui.icon name="calendar" class="h-4 w-4" />{{ $cohort->scheduleLabel() }}</span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-t px-3 py-1 font-semibold text-gold-x"><x-ui.icon name="group" class="h-4 w-4" />{{ trans_choice(':count learner|:count learners', $cohort->active_enrollments_count, ['count' => $cohort->active_enrollments_count]) }}</span>
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.teacher>
