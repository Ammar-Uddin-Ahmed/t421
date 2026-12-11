<x-layouts.learner :title="__('quran_study.makharij')">
    {{-- Makharij (F-015): own diagram and labels. Audio and video only from an approved source, so none here. --}}
    <div class="mx-auto max-w-[1000px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.makharij'), 'back' => route('quran.index')])
        <p class="-mt-4 mb-6 text-[15px] text-ink2">{{ __('quran_study.makharij_intro') }}</p>
        <div class="grid gap-6 md:grid-cols-2">
            <div class="rounded-[24px] bg-card p-4" data-testid="makharij-diagram">@include('quran.partials.makharij-svg', ['diagram' => $diagram])</div>
            <ol class="space-y-2">
                @foreach ($diagram['points'] as $n => $p)
                    <li class="flex items-start gap-3 rounded-[16px] bg-card p-3">
                        <span class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--accent)] text-[13px] font-semibold text-white" aria-hidden="true">{{ $n + 1 }}</span>
                        <span><span class="block font-semibold">{{ $p['name'] }}</span><span class="block text-[13px] text-ink2">{{ $p['area_name'] }}</span><span class="block text-[22px]" lang="ar" dir="rtl">{{ $p['letters'] }}</span></span>
                    </li>
                @endforeach
            </ol>
        </div>
        <p class="mt-6 rounded-2xl bg-card p-3 text-[14px] text-ink2" role="note">{{ __('quran_study.media_pending') }}</p>
    </div>
</x-layouts.learner>
