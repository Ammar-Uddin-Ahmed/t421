@props(['a'])
{{-- F-115 one learner's analytics (their own progress page and, for a linked child, the parent portal). Learning time is
     an estimate from the planned length of completed lessons. No tracking SDK is involved (F-090). --}}
@php($maxWeek = max(1, collect($a['weekly_lessons'])->max('lessons')))
<div {{ $attributes->merge(['class' => 'grid gap-5']) }} data-testid="learner-analytics">
    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([
            'learning_minutes' => [__('Learning time (est.)'), __(':n min', ['n' => $a['learning_minutes']])],
            'lessons_completed' => [__('Lessons completed'), $a['lessons_completed']],
            'active_days' => [__('Active days'), $a['active_days']],
            'quiz' => [__('Quiz average'), $a['quiz']['average_percent'] === null ? '—' : $a['quiz']['average_percent'].'%'],
        ] as $key => [$label, $value])
            <div class="card-lift rounded-[20px] p-4" data-testid="stat-{{ $key }}">
                <dt class="text-[13px] text-ink2">{{ $label }}</dt>
                <dd class="mt-1 text-[24px] font-semibold">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="card-lift rounded-[20px] p-5" aria-labelledby="weekly-title">
        <h3 id="weekly-title" class="text-[16px] font-semibold">{{ __('Lessons per week') }}</h3>
        <table class="sr-only">
            <caption>{{ __('Lessons per week') }}</caption>
            <tr><th scope="col">{{ __('Week of') }}</th><th scope="col">{{ __('Lessons') }}</th></tr>
            @foreach ($a['weekly_lessons'] as $w)<tr><td>{{ $w['week_start'] }}</td><td>{{ $w['lessons'] }}</td></tr>@endforeach
        </table>
        <div class="mt-4 flex h-28 items-end gap-2" aria-hidden="true">
            @foreach ($a['weekly_lessons'] as $w)
                <div class="flex flex-1 flex-col items-center gap-1">
                    <span class="text-[11px] text-ink2">{{ $w['lessons'] }}</span>
                    <span class="w-full rounded-t-md bg-[var(--accent)]" style="height: {{ max(2, (int) round($w['lessons'] * 84 / $maxWeek)) }}px"></span>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid gap-5 md:grid-cols-2">
        <section class="card-lift rounded-[20px] p-5" aria-labelledby="exams-title">
            <h3 id="exams-title" class="text-[16px] font-semibold">{{ __('Exam results') }}</h3>
            @forelse ($a['exams'] as $exam)
                <p class="mt-2 flex justify-between gap-3 text-[14.5px]" data-testid="exam-result"><span>{{ $exam['title'] }}</span><span class="font-semibold {{ $exam['passed'] ? 'text-ok' : 'text-ink2' }}">{{ $exam['best_percent'] }}% · {{ $exam['passed'] ? __('Passed') : __('Not passed yet') }}</span></p>
            @empty
                <p class="mt-2 text-[14px] text-ink2">{{ __('No exams taken yet.') }}</p>
            @endforelse
            <h3 class="mt-5 text-[16px] font-semibold">{{ __('Live class attendance') }}</h3>
            <p class="mt-2 text-[14.5px]" data-testid="attendance">{{ $a['attendance']['rate'] === null ? __('No live classes in this period.') : __(':attended of :held classes (:rate%)', ['attended' => $a['attendance']['attended'], 'held' => $a['attendance']['held'], 'rate' => $a['attendance']['rate']]) }}</p>
        </section>
        <section class="card-lift rounded-[20px] p-5" aria-labelledby="strengths-title">
            <h3 id="strengths-title" class="text-[16px] font-semibold">{{ __('Strengths') }}</h3>
            <ul class="mt-2 list-disc ps-5 text-[14.5px]">
                @forelse ($a['strengths'] as $s)<li>{{ $s }}</li>@empty<li class="list-none text-ink2">—</li>@endforelse
            </ul>
            <h3 class="mt-5 text-[16px] font-semibold">{{ __('To practise') }}</h3>
            <ul class="mt-2 list-disc ps-5 text-[14.5px]" data-testid="weaknesses">
                @forelse ($a['weaknesses'] as $w)<li>{{ $w }}</li>@empty<li class="list-none text-ink2">—</li>@endforelse
            </ul>
        </section>
    </div>

    @if ($a['recommendations'] !== [])
        <section class="wash-gold frame-gold rounded-[20px] p-5" aria-labelledby="next-title" data-testid="recommendations">
            <h3 id="next-title" class="text-[16px] font-semibold">{{ __('Suggested next steps') }}</h3>
            <ul class="mt-2 list-disc ps-5 text-[14.5px]">
                @foreach ($a['recommendations'] as $r)<li>{{ $r['label'] }}</li>@endforeach
            </ul>
        </section>
    @endif
</div>
