<x-layouts.learner :title="$expert->name">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $tz = auth()->user()->timezone;
        $profile = $expert->tutorProfile;
        $arabic = app()->getLocale() === 'ar';
        $headline = $profile ? (($arabic ? $profile->headline_ar : null) ?: $profile->headline_en) : null;
        $bio = $profile ? (($arabic ? $profile->bio_ar : null) ?: $profile->bio_en) : null;
    @endphp
    {{-- F-110: an expert's free times. Choosing one and writing a topic sends a request the expert confirms or declines. --}}
    <div class="mx-auto max-w-[760px] px-4 pb-20 pt-8 sm:px-8">
        <a href="{{ route('experts.index') }}" class="inline-flex min-h-[44px] items-center text-[14px] font-semibold text-[var(--accent-ink)] no-underline {{ $focus }}">{{ __('All experts') }}</a>
        <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ $expert->name }}</h1>
        @if ($headline)<p class="mt-1 text-[16px] font-medium text-ink2" dir="auto">{{ $headline }}</p>@endif
        @if ($bio)<p class="mt-3 text-[15px] text-ink2" dir="auto">{{ $bio }}</p>@endif

        @if ($slots === [])
            <p class="mt-8 text-[15px] text-ink2" data-testid="no-slots">{{ __('No free times right now. Please look again later.') }}</p>
        @else
            <form method="POST" action="{{ route('expert-slots.book', $expert) }}" class="mt-8 space-y-6" onsubmit="if (this.dataset.sent) { return false; } this.dataset.sent = '1'; this.querySelector('[type=submit]').disabled = true;">
                @csrf
                <fieldset>
                    <legend class="text-[18px] font-semibold">{{ __('Choose a time') }}</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($slots as $s)
                            @php($start = \Illuminate\Support\Carbon::parse($s['starts_at'])->timezone($tz)->locale(app()->getLocale()))
                            <label class="card-lift flex min-h-[56px] cursor-pointer items-center gap-3 rounded-2xl px-4 py-3 has-[:checked]:shadow-[inset_0_0_0_2px_var(--accent)]">
                                <input type="radio" name="slot_id" value="{{ $s['id'] }}" required @checked((int) old('slot_id') === $s['id']) class="h-5 w-5 accent-[var(--accent)]" data-testid="slot-{{ $s['id'] }}">
                                <span><span class="block text-[15px] font-semibold"><bdi>{{ $start->translatedFormat('l j F · H:i') }}</bdi></span><span class="block text-[13.5px] text-ink2">{{ __(':n minutes', ['n' => $s['duration_minutes']]) }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label for="topic" class="block text-[14px] font-semibold">{{ __('What would you like help with?') }}</label>
                    <textarea id="topic" name="topic" required minlength="5" maxlength="500" rows="3" class="mt-2 w-full rounded-2xl border-0 bg-card px-4 py-3 text-[15px] shadow-[inset_0_0_0_1.5px_var(--line2)]" dir="auto">{{ old('topic') }}</textarea>
                    @error('topic')<p class="mt-1 text-[13.5px] text-bad">{{ $message }}</p>@enderror
                    @error('slot')<p class="mt-1 text-[13.5px] text-bad" role="alert">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-gold inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold {{ $focus }}">{{ __('Send request') }}</button>
            </form>
        @endif
    </div>
</x-layouts.learner>
