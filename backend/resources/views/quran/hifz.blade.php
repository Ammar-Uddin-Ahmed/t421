<x-layouts.learner :title="$child ? __('quran_study.child_hifz', ['name' => $child->nickname]) : __('quran_study.hifz')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    @php($canWrite = $child === null || ($hasConsent ?? false))
    @php($saveRoute = $child ? route('parent.children.hifz.save', $child) : route('quran.hifz.save'))
    @php($recordRoute = $child ? route('parent.children.hifz.record', $child) : route('quran.hifz.record'))
    {{-- Memorisation tracker (F-021) with per-surah strength and revision, and the test modes (F-019). A parent sees and
         runs a child profile's tracker here too. Self-graded: recitation checking by voice is a separate feature. --}}
    <div class="mx-auto max-w-[900px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => $child ? __('quran_study.child_hifz', ['name' => $child->nickname]) : __('quran_study.hifz'), 'back' => $child ? null : route('quran.index')])
        <p class="-mt-4 mb-4 text-[15px] text-ink2">{{ __('quran_study.hifz_intro') }}</p>
        @if ($child && ! $canWrite)
            <p class="mb-4 rounded-2xl bg-card p-3 text-[14px] text-ink2" role="note"><a href="{{ route('parent.children.show', $child) }}" class="font-semibold text-[var(--accent-ink)]">{{ __('quran_study.consent_needed') }}</a></p>
        @endif

        <dl class="mb-6 grid grid-cols-3 gap-3 text-center" data-testid="hifz-totals">
            <div class="rounded-[20px] bg-card p-4"><dt class="text-[13px] text-ink2">{{ __('quran_study.hifz') }}</dt><dd class="text-[22px] font-semibold">{{ $summary['totals']['surahs'] }}</dd></div>
            <div class="rounded-[20px] bg-card p-4"><dt class="text-[13px] text-ink2">{{ __('quran_study.ayat_total', ['n' => '']) }}</dt><dd class="text-[22px] font-semibold">{{ $summary['totals']['ayat'] }}</dd></div>
            <div class="rounded-[20px] bg-card p-4"><dt class="text-[13px] text-ink2">{{ __('quran_study.due') }}</dt><dd class="text-[22px] font-semibold">{{ $summary['totals']['due'] }}</dd></div>
        </dl>

        @if (! $child && $summary['surahs'])
            <div class="mb-6 flex flex-wrap gap-2">
                <a href="{{ route('quran.hifz.test', ['mode' => 'hidden']) }}" class="btn-gold inline-flex min-h-[48px] items-center rounded-full px-6 font-semibold no-underline {{ $focus }}">{{ __('quran_study.test_hidden') }}</a>
                <a href="{{ route('quran.hifz.test', ['mode' => 'random_start']) }}" class="btn-outline inline-flex min-h-[48px] items-center rounded-full bg-card px-6 font-semibold no-underline {{ $focus }}">{{ __('quran_study.test_random') }}</a>
            </div>
        @endif

        <ul class="space-y-3" data-testid="hifz-surahs">
            @forelse ($summary['surahs'] as $s)
                <li class="rounded-[20px] bg-card p-4" data-testid="hifz-surah-{{ $s['surah'] }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="font-semibold">{{ $s['surah'] }}. {{ $s['name'] }} <span lang="ar" class="quran-text">{{ $s['name_ar'] }}</span></p>
                        <p class="text-[14px]">{{ $s['memorised_to'] }} / {{ $s['ayah_count'] }}</p>
                    </div>
                    <div class="mt-2 h-2 rounded-full bg-line" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $s['strength'] }}" aria-label="{{ __('quran_study.strength') }}"><div class="h-2 rounded-full {{ $s['strength'] < config('quran_study.hifz.weak_below') ? 'bg-bad' : 'bg-ok' }}" style="width: {{ $s['strength'] }}%"></div></div>
                    <p class="mt-1 text-[13.5px] text-ink2">{{ __('quran_study.strength_value', ['n' => $s['strength']]) }} · @if ($s['is_due'])<strong class="text-bad">{{ __('quran_study.due') }}</strong>@else{{ __('quran_study.due_on', ['date' => $s['due_on']]) }}@endif</p>
                    @if ($s['weak_ayat'])<p class="text-[13.5px] text-ink2">{{ __('quran_study.weak_ayat', ['list' => implode(', ', $s['weak_ayat'])]) }}</p>@endif
                    @if ($canWrite)
                        <form method="POST" action="{{ $recordRoute }}" class="mt-2 flex flex-wrap items-center gap-2">@csrf
                            <input type="hidden" name="mode" value="review"><input type="hidden" name="surah" value="{{ $s['surah'] }}">
                            <span class="text-[13px] font-semibold">{{ __('quran_study.revise') }}:</span>
                            @foreach (['again', 'hard', 'good', 'easy'] as $g)<button type="submit" name="grade" value="{{ $g }}" class="btn-outline min-h-[44px] rounded-full bg-card px-4 text-[13px] font-semibold {{ $focus }}">{{ __('quran_study.grade_'.$g) }}<span class="sr-only"> · {{ __('quran_study.surah_n', ['n' => $s['surah']]) }}</span></button>@endforeach
                        </form>
                    @endif
                </li>
            @empty
                <li class="rounded-[20px] bg-card p-5 text-ink2">{{ __('quran_study.hifz_empty') }}</li>
            @endforelse
        </ul>

        @if ($canWrite)
            <form method="POST" action="{{ $saveRoute }}" class="mt-6 flex flex-wrap items-end gap-3 rounded-[20px] bg-card p-4" aria-label="{{ __('quran_study.add_surah') }}">@csrf
                <h2 class="w-full text-[16px] font-semibold">{{ __('quran_study.add_surah') }}</h2>
                <label class="text-[13.5px] font-semibold">{{ __('quran_study.choose_surah') }}
                    <select name="surah" class="mt-1 block min-h-[44px] rounded-xl border border-line bg-paper px-3">@foreach ($surahs as $s)<option value="{{ $s->surah }}">{{ $s->surah }}. {{ $s->name_transliteration }} ({{ $s->ayah_count }})</option>@endforeach</select>
                </label>
                <label class="text-[13.5px] font-semibold">{{ __('quran_study.memorised_to') }}
                    <input type="number" name="memorised_to" min="0" required class="mt-1 block min-h-[44px] w-28 rounded-xl border border-line bg-paper px-3">
                </label>
                <button type="submit" class="btn-gold min-h-[44px] rounded-full px-6 font-semibold {{ $focus }}">{{ __('quran_study.save') }}</button>
            </form>
        @endif
    </div>
</x-layouts.learner>
