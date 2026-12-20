<x-layouts.learner :title="__('quran_study.bookmarks')">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
    {{-- Bookmarks and notes (F-012). Notes are kept for adults and teens only. --}}
    <div class="mx-auto max-w-[860px] px-4 pb-20 pt-8 sm:px-8">
        @include('quran.partials.header', ['title' => __('quran_study.bookmarks'), 'back' => route('quran.index')])
        <ul class="space-y-3" data-testid="bookmarks">
            @forelse ($bookmarks as $b)
                <li class="rounded-[20px] bg-card p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('quran.read', ['surah' => $b->surah, 'from' => $b->ayah - (($b->ayah - 1) % 20)]) }}#ayah-{{ $b->ayah }}" class="min-h-[44px] content-center font-semibold text-[var(--accent-ink)] {{ $focus }}">{{ $b->surah }}:{{ $b->ayah }} <span lang="ar" class="quran-text">{{ $names[$b->surah] ?? '' }}</span></a>
                        <form method="POST" action="{{ route('quran.bookmarks.delete', [$b->surah, $b->ayah]) }}">@csrf @method('DELETE')<button type="submit" class="min-h-[44px] rounded-full px-3 text-[13px] font-semibold text-bad {{ $focus }}">{{ __('quran_study.remove_bookmark') }}</button></form>
                    </div>
                    @unless ($isMinor)
                        <form method="POST" action="{{ route('quran.bookmarks.save') }}" class="mt-2 flex flex-wrap items-end gap-2">@csrf
                            <input type="hidden" name="surah" value="{{ $b->surah }}"><input type="hidden" name="ayah" value="{{ $b->ayah }}"><input type="hidden" name="back" value="bookmarks">
                            <label class="flex-1 text-[13px] font-semibold">{{ __('quran_study.note') }}<textarea name="note" rows="2" maxlength="1000" class="mt-1 block w-full rounded-xl border border-line bg-paper p-2 text-[14px]">{{ $b->note }}</textarea></label>
                            <button type="submit" class="btn-outline min-h-[44px] rounded-full bg-card px-4 text-[13px] font-semibold {{ $focus }}">{{ __('quran_study.save') }}</button>
                        </form>
                    @endunless
                </li>
            @empty
                <li class="rounded-[20px] bg-card p-5 text-ink2">{{ __('quran_study.no_bookmarks') }}</li>
            @endforelse
        </ul>
    </div>
</x-layouts.learner>
