<x-layouts.learner :title="__('quran_study.tajweed')">
    {{-- Tajweed (F-004 legend, F-014 course). Lessons open only once their content item is published by the board. --}}
    <div class="mx-auto max-w-[900px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.tajweed'), 'back' => route('quran.index')])
        <section class="mb-8 rounded-[24px] bg-card p-5" aria-labelledby="legend-h">
            <h2 id="legend-h" class="text-[18px] font-semibold">{{ __('quran_study.tajweed_legend') }}</h2>
            @if (! in_array($status['status'], ['approved_source', 'approved_engine'], true))
                <p class="mt-1 text-[14px] text-ink2" data-testid="tajweed-status">{{ __('quran_study.tajweed_pending') }}</p>
            @endif
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                @foreach ($legend as $l)<li class="flex items-center gap-2"><span class="inline-block h-4 w-4 flex-none rounded-full" style="background: {{ $l['colour'] }}" aria-hidden="true"></span><span>{{ $l['name'] }}</span></li>@endforeach
            </ul>
        </section>
        <section aria-labelledby="course-h" data-testid="tajweed-course">
            <h2 id="course-h" class="mb-3 text-[20px] font-semibold">{{ $course['title'] ?? __('quran_study.tajweed_course') }}</h2>
            @if (! $course['available'])
                <p class="rounded-[20px] bg-card p-5 text-ink2">{{ __('quran_study.tajweed_course_missing') }}</p>
            @endif
            @foreach ($course['modules'] as $m)
                <h3 class="mt-5 text-[16px] font-semibold">{{ $m['title'] }}</h3>
                <ul class="mt-2 space-y-2">
                    @foreach ($m['lessons'] as $lesson)
                        <li class="rounded-[18px] bg-card p-4">
                            <p class="font-semibold">{{ $lesson['title'] }}</p>
                            @if ($lesson['status'] === 'published')
                                <p class="mt-2 whitespace-pre-line text-[15px]" dir="auto">{{ $lesson['body'] }}</p>
                                @if ($lesson['reviewers'])<p class="mt-1 text-[13px] text-ink2">{{ __('quran_study.reviewed_by', ['names' => implode(', ', $lesson['reviewers'])]) }}</p>@endif
                            @else
                                <p class="text-[13.5px] text-ink2">{{ __('quran_study.lesson_in_review') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </section>
    </div>
</x-layouts.learner>
