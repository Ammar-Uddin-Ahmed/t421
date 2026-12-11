<x-layouts.learner :title="__('Institution portal')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- Institution portal (F-072): an institution's staff see the cohorts we run for them, how far their learners are,
         and the curriculum codes for their board; OneRoster export (F-075) for their SIS or LMS. No learner contact details shown. --}}
    <div class="mx-auto max-w-[1080px] px-4 pb-20 pt-8 sm:px-8">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ __('Institution portal') }}</p>
                <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]" data-testid="institution-name">{{ $institution->tr('name') }}</h1>
                <p class="mt-1 text-[14.5px] text-ink2">{{ $institution->country }}@if ($institution->boardLabel()) · {{ $institution->boardLabel() }}@endif</p>
            </div>
            <a href="{{ route('institution.oneroster', $institution) }}" class="btn-gold inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[15px] font-semibold no-underline {{ $focus }}" data-testid="oneroster-export"><x-ui.icon name="download" class="h-5 w-5" />{{ __('Export OneRoster (CSV)') }}</a>
        </header>

        @if ($others->isNotEmpty())
            <nav class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('Other institutions') }}">
                @foreach ($others as $other)
                    <a href="{{ route('institution', $other) }}" class="btn-outline inline-flex min-h-[44px] items-center rounded-full px-4 text-[14px] font-semibold no-underline {{ $focus }}">{{ $other->tr('name') }}</a>
                @endforeach
            </nav>
        @endif

        <dl class="mt-6 grid grid-cols-3 gap-3" data-testid="institution-totals">
            @foreach (['cohorts' => __('Cohorts'), 'learners' => __('Learners'), 'completed' => __('Completed')] as $key => $label)
                <div class="card-lift rounded-[20px] p-5">
                    <dt class="text-[13px] text-ink2">{{ $label }}</dt>
                    <dd class="mt-1 text-[28px] font-semibold">{{ $report['totals'][$key] }}</dd>
                </div>
            @endforeach
        </dl>

        <section class="mt-8" aria-labelledby="cohorts-title">
            <h2 id="cohorts-title" class="text-[20px] font-semibold">{{ __('Cohorts') }}</h2>
            @if ($report['cohorts'] === [])
                <p class="mt-3 text-[14.5px] text-ink2" data-testid="institution-empty">{{ __('No cohorts are linked to this institution yet.') }}</p>
            @else
                <div class="mt-3 overflow-x-auto rounded-[20px] shadow-[inset_0_0_0_1px_var(--line)]">
                    <table class="w-full min-w-[720px] text-start text-[14.5px]" data-testid="institution-cohorts">
                        <thead class="bg-card text-[13px] text-ink2">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">{{ __('Cohort') }}</th>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">{{ __('Tutor') }}</th>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">{{ __('Starts') }}</th>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">{{ __('Learners') }}</th>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">{{ __('Average progress') }}</th>
                                <th scope="col" class="px-4 py-3 text-start font-semibold">{{ __('Curriculum codes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['cohorts'] as $row)
                                <tr class="border-t border-line">
                                    <th scope="row" class="px-4 py-3 text-start font-semibold">{{ $row['name'] }}<span class="block text-[13px] font-normal text-ink2">{{ $row['course'] }}</span></th>
                                    <td class="px-4 py-3">{{ $row['tutor'] ?? '—' }}</td>
                                    <td class="px-4 py-3">{{ $row['starts_on'] ? \Illuminate\Support\Carbon::parse($row['starts_on'])->locale(app()->getLocale())->translatedFormat('j M Y') : '—' }}</td>
                                    <td class="px-4 py-3">{{ __(':done of :total completed', ['done' => $row['completed'], 'total' => $row['learners']]) }}</td>
                                    <td class="px-4 py-3">
                                        <span class="sr-only">{{ $row['average_progress'] }}%</span>
                                        <span class="flex items-center gap-2" aria-hidden="true"><span class="h-2 w-24 overflow-hidden rounded-full bg-[var(--line)]"><span class="block h-full bg-[var(--accent)]" style="width: {{ $row['average_progress'] }}%"></span></span>{{ $row['average_progress'] }}%</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        @forelse ($row['codes'] as $code)
                                            <span class="me-1 inline-block rounded-full bg-gold-t px-2 py-0.5 text-[12.5px] font-semibold text-gold-x" title="{{ $code['label'] }}">{{ $code['code'] }}</span>
                                        @empty
                                            —
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        {{-- F-115 institution analytics and F-112 academic years, programmes and classrooms. --}}
        <section class="mt-8" aria-labelledby="inst-analytics-title" data-testid="institution-analytics">
            <h2 id="inst-analytics-title" class="text-[20px] font-semibold">{{ __('Analytics (last :days days)', ['days' => \App\Services\LearningAnalytics::DEFAULT_DAYS]) }}</h2>
            <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="card-lift rounded-[20px] p-4"><dt class="text-[13px] text-ink2">{{ __('Active learners') }}</dt><dd class="mt-1 text-[24px] font-semibold">{{ $analytics['totals']['active_learners'] }} / {{ $analytics['totals']['learners'] }}</dd></div>
                <div class="card-lift rounded-[20px] p-4"><dt class="text-[13px] text-ink2">{{ __('Learning time (est.)') }}</dt><dd class="mt-1 text-[24px] font-semibold">{{ __(':n min', ['n' => $analytics['totals']['learning_minutes']]) }}</dd></div>
                <div class="card-lift rounded-[20px] p-4"><dt class="text-[13px] text-ink2">{{ __('Live class attendance') }}</dt><dd class="mt-1 text-[24px] font-semibold">{{ $analytics['totals']['attendance_rate'] === null ? '—' : $analytics['totals']['attendance_rate'].'%' }}</dd></div>
                <div class="card-lift rounded-[20px] p-4"><dt class="text-[13px] text-ink2">{{ __('Classrooms') }}</dt><dd class="mt-1 text-[24px] font-semibold">{{ $analytics['totals']['classrooms'] }}</dd></div>
            </dl>
        </section>

        <section class="mt-8" aria-labelledby="years-title" data-testid="academic-years">
            <h2 id="years-title" class="text-[20px] font-semibold">{{ __('Academic years and classrooms') }}</h2>
            @if ($structure['programmes'] !== [])
                <p class="mt-2 text-[14px] text-ink2">{{ __('Programmes:') }} {{ collect($structure['programmes'])->pluck('name')->implode(' → ') }}</p>
            @endif
            @forelse ($structure['years'] as $year)
                <div class="card-lift mt-3 rounded-[20px] p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-[17px] font-semibold">{{ $year['name'] }}@if ($year['is_current']) <span class="ms-2 rounded-full bg-gold-t px-2 py-0.5 text-[12px] text-gold-x">{{ __('Current') }}</span>@endif</h3>
                        <a href="{{ route('institution.year', [$institution, $year['id']]) }}" class="btn-outline inline-flex min-h-[44px] items-center rounded-full px-4 text-[14px] font-semibold no-underline {{ $focus }}">{{ __('End-of-year decisions') }}</a>
                    </div>
                    <ul class="mt-2 grid gap-1 text-[14.5px]">
                        @forelse ($year['classrooms'] as $room)
                            <li>{{ $room['name'] }} · {{ $room['programme'] ?? '—' }} · {{ $room['course'] }} · {{ trans_choice(':count learner|:count learners', $room['learners']) }} · {{ $room['average_progress'] }}%</li>
                        @empty
                            <li class="text-ink2">{{ __('No classrooms in this year yet.') }}</li>
                        @endforelse
                    </ul>
                </div>
            @empty
                <p class="mt-2 text-[14.5px] text-ink2">{{ __('No academic years yet. Our team sets them up with you.') }}</p>
            @endforelse
        </section>

        <p class="mt-6 text-[13px] text-ink2">{{ __('The OneRoster export lists your cohorts, tutors and learners. Learners under 18 are exported with their first name only and no email.') }}</p>
    </div>
</x-layouts.learner>
