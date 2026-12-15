<x-layouts.app :title="$child->nickname">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- Child profile (design v5): an accent band with the arch initial and the consent state, then consent and progress as
         two cards side by side, and the delete action set apart at the bottom. --}}
    <section class="relative overflow-hidden bg-[var(--accent)] text-white">
        <x-star-pattern />
        <div class="relative mx-auto flex max-w-[1100px] flex-wrap items-center gap-6 px-4 pb-24 pt-8 sm:px-8">
            <div class="w-full">
                <a href="{{ route('parent.home') }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-semibold text-white/80 no-underline hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('Back') }}</a>
            </div>
            <div class="arch-sm frame-gold relative grid h-32 w-28 flex-none place-items-center overflow-hidden bg-white/10">
                <x-star-pattern />
                <span class="relative text-[40px] font-semibold">{{ mb_strtoupper(mb_substr($child->nickname, 0, 1)) }}</span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="ornament ornament-start text-[13px] font-semibold uppercase tracking-[0.12em] !text-gold">{{ __('Parent portal') }}</p>
                <h1 class="mt-2 text-[38px] font-semibold leading-tight tracking-[-0.025em]">{{ $child->nickname }} <span class="text-[17px] font-normal text-white/75">{{ __('Age') }} <bdi>{{ $child->age_band->value }}</bdi></span></h1>
                <span @class(['mt-3 inline-flex min-h-[30px] items-center gap-1.5 rounded-full px-3 text-[13px] font-semibold', 'bg-white text-ok' => $consent['has_consent'], 'btn-gold' => ! $consent['has_consent']])><x-ui.icon :name="$consent['has_consent'] ? 'shield-check' : 'info'" class="h-4 w-4" />{{ $consent['has_consent'] ? __('Consent given') : __('Consent needed') }}</span>
            </div>
        </div>
    </section>

    <div class="relative mx-auto -mt-14 max-w-[1100px] px-4 pb-20 sm:px-8">
        @if (session('status'))<p class="relative z-10 mb-4 flex items-center gap-2 rounded-2xl bg-card p-3 text-[14px] text-ink2 shadow-lg" role="status"><x-ui.icon name="check" class="h-4 w-4 text-ok" />{{ session('status') }}</p>@endif
        @error('consent')<p class="relative z-10 mb-4 rounded-2xl bg-bad-t p-3 text-[14px] font-medium text-bad" role="alert">{{ $message }}</p>@enderror

        <div class="relative z-10 grid gap-6 lg:grid-cols-2">
            <section class="card-lift space-y-4 rounded-[28px] p-6 sm:p-8">
                <h2 class="flex items-center gap-3 text-[19px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="shield" class="h-5 w-5" /></span>{{ __('Consent') }}</h2>
                @if ($consent['has_consent'])
                    <p class="text-[15px] leading-relaxed">{{ __('Consent given on :date (policy :version).', ['date' => \Illuminate\Support\Carbon::parse($consent['consented_at'])->toFormattedDateString(), 'version' => $consent['current_version']]) }}</p>
                    @if (app(\App\Services\Features::class)->enabled('kids_mode') && app(\App\Services\Features::class)->enabled('kids_handover'))
                        {{-- Kids hand-over: this browser switches to the child; leaving needs your password. --}}
                        <form method="POST" action="{{ route('parent.children.kids', $child) }}" class="rounded-2xl bg-[var(--accent-t)] p-4">
                            @csrf
                            <p class="text-[14.5px] leading-relaxed">{{ __('Hand this device to :name. Kids mode opens for them; you need your password to come back.', ['name' => $child->nickname]) }}</p>
                            <button type="submit" data-testid="open-kids-mode" class="btn-gold mt-3 inline-flex min-h-[48px] cursor-pointer items-center gap-2 rounded-full px-6 text-[14.5px] font-semibold {{ $focus }}"><x-ui.icon name="star-fill" class="h-5 w-5" />{{ __('Open kids mode') }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('parent.children.consent.withdraw', $child) }}">@csrf @method('DELETE')<button type="submit" class="btn-outline inline-flex min-h-[48px] cursor-pointer items-center rounded-full px-6 text-[14.5px] font-semibold {{ $focus }}">{{ __('Withdraw consent') }}</button></form>
                @else
                    <p class="text-[15px] leading-relaxed text-ink2">{{ $consent['withdrawn_at'] ? __('Consent was withdrawn. Your child cannot use the app until you give it again.') : __('Your child cannot use the app until you give consent.') }}</p>
                    <form method="POST" action="{{ route('parent.children.consent.give', $child) }}" class="space-y-3">
                        @csrf
                        <label class="flex min-h-[44px] items-start gap-3 rounded-2xl border border-line bg-paper p-3 text-[15px]"><input type="checkbox" name="guardian_declaration" value="1" class="mt-1 h-5 w-5 flex-none rounded accent-[var(--accent)]" required> {{ __('I am this child\'s parent or legal guardian.') }}</label>
                        <label class="flex min-h-[44px] items-start gap-3 rounded-2xl border border-line bg-paper p-3 text-[15px]"><input type="checkbox" name="special_category_notice" value="1" class="mt-1 h-5 w-5 flex-none rounded accent-[var(--accent)]" required> {{ __('I understand that religious learning activity is sensitive data and agree to its use as described in the privacy notice.') }}</label>
                        <p class="text-[12.5px] text-ink2">{{ __('Consent text version :version (draft pending legal review).', ['version' => $policyVersion]) }}</p>
                        <button type="submit" @disabled(! auth()->user()->hasVerifiedEmail()) class="btn-gold inline-flex min-h-[52px] cursor-pointer items-center gap-2 rounded-full px-7 text-[15px] font-semibold disabled:cursor-not-allowed disabled:opacity-50 {{ $focus }}"><x-ui.icon name="shield-check" class="h-5 w-5" />{{ __('Give consent') }}</button>
                    </form>
                @endif
            </section>

            <section class="card-lift space-y-4 rounded-[28px] p-6 sm:p-8">
                <h2 class="flex items-center gap-3 text-[19px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-gold-t text-gold-x"><x-ui.icon name="chart" class="h-5 w-5" /></span>{{ __('Progress') }}</h2>
                @if ($readerEnabled)
                    <a href="{{ route('parent.children.reader', $child) }}" class="btn-gold inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[14.5px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="book" class="h-5 w-5" />{{ $position ? __('Continue reading') : __('Open the reader') }}</a>
                    @if (app(\App\Services\Features::class)->enabled('hifz_tools'))
                        <a href="{{ route('parent.children.hifz', $child) }}" data-testid="child-hifz-link" class="btn-outline inline-flex min-h-[48px] items-center gap-2 rounded-full bg-card px-6 text-[14.5px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="refresh" class="h-5 w-5" />{{ __('quran_study.hifz') }}</a>
                    @endif
                    <div class="wash-gold frame-gold flex items-center justify-between gap-4 rounded-2xl p-4">
                        <p class="text-[15px] font-semibold">{{ __('Ayat read: :n', ['n' => $ayatRead]) }}</p>
                        @if ($position)<p class="text-[13.5px] text-ink2">{{ __('Last read: surah :s, ayah :a', ['s' => $position->surah, 'a' => $position->ayah]) }}</p>@endif
                    </div>
                    <ol class="relative space-y-3 border-s border-line ps-5 text-[14px] text-ink2">
                        @forelse ($events as $event)
                            <li class="relative"><span class="absolute -start-[25px] top-1.5 h-2.5 w-2.5 rounded-full bg-gold" aria-hidden="true"></span><span class="block text-[12.5px]">{{ $event->occurred_at->toDayDateTimeString() }}</span><span class="text-ink">{{ __('surah :s, ayat :a to :b', ['s' => $event->surah, 'a' => $event->ayah_from, 'b' => $event->ayah_to]) }}</span></li>
                        @empty
                            <li>{{ __('Nothing yet.') }}</li>
                        @endforelse
                    </ol>
                @else
                    <p class="text-[15px] leading-relaxed text-ink2">{{ __('Reading activity will appear here once the reader is available.') }}</p>
                @endif
            </section>
        </div>

        {{-- A parent adds a course for their child and pays at checkout; the child opens it from kids mode. --}}
        @if ($canAddCourse || $childCourses !== [])
            <section class="relative z-10 mt-6 card-lift rounded-[28px] p-6 sm:p-8" aria-labelledby="child-courses-title" data-testid="child-courses">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h2 id="child-courses-title" class="flex items-center gap-3 text-[19px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-[var(--accent-t)] text-[var(--accent-ink)]"><x-ui.icon name="book" class="h-5 w-5" /></span>{{ __('Courses') }}</h2>
                    @if ($canAddCourse)
                        <a href="{{ route('parent.children.courses', $child) }}" data-testid="add-child-course" class="btn-gold inline-flex min-h-[48px] items-center gap-2 rounded-full px-6 text-[14.5px] font-semibold no-underline {{ $focus }}"><x-ui.icon name="plus" class="h-5 w-5" />{{ __('Add a course') }}</a>
                    @endif
                </div>
                @if ($childCourses === [])
                    <p class="mt-3 text-[14.5px] text-ink2">{{ __(':name has no course yet. Add one, and it opens in kids mode as today\'s adventure.', ['name' => $child->nickname]) }}</p>
                @else
                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($childCourses as $course)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3" data-testid="child-course">
                                <span><span class="block text-[15.5px] font-semibold">{{ $course['course'] }}</span><span class="block text-[13.5px] text-ink2">{{ $course['group'] }}</span></span>
                                <span class="text-[14px] font-semibold text-ink2">{{ __(':percent% done', ['percent' => $course['progress']]) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        {{-- F-071 / F-115: the child's learning, from the learner account staff linked to this profile; shown only with consent. --}}
        <section class="relative z-10 mt-6 card-lift rounded-[28px] p-6 sm:p-8" aria-labelledby="child-learning-title" data-testid="child-learning">
            <h2 id="child-learning-title" class="text-[19px] font-semibold">{{ __('Learning in the last :days days', ['days' => \App\Services\LearningAnalytics::DEFAULT_DAYS]) }}</h2>
            <p class="mt-1 text-[14px] text-ink2">{{ trans_choice(':count reading day|:count reading days', $insights['reading_days']) }}</p>
            @if ($insights['learning'])
                <x-analytics.learner :a="$insights['learning']" class="mt-4" />
            @elseif (! $insights['consent'])
                <p class="mt-3 text-[14.5px] text-ink2">{{ __('Learning details appear once consent is given.') }}</p>
            @else
                <p class="mt-3 text-[14.5px] text-ink2" data-testid="child-not-linked">{{ __('Course progress, quiz and exam results appear here once our team has linked your child\'s learner account. Contact support to link it.') }}</p>
            @endif
        </section>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-4 rounded-[24px] border border-dashed border-bad-line p-5">
            <p class="text-[14px] text-ink2">{{ __('Delete this profile and all its progress?') }}</p>
            <form method="POST" action="{{ route('parent.children.destroy', $child) }}" onsubmit="return confirm('{{ __('Delete this profile and all its progress?') }}')">@csrf @method('DELETE')<button type="submit" class="inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-full px-5 text-[14px] font-semibold text-bad shadow-[inset_0_0_0_1.5px_var(--bad-line)] hover:bg-bad-t {{ $focus }}"><x-ui.icon name="x" class="h-4 w-4" />{{ __('Delete profile') }}</button></form>
        </div>
    </div>
</x-layouts.app>
