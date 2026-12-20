@props(['recording', 'status'])
{{-- One of the learner's recordings: their audio, the reciter (only from a licensed import), the word check and the
     teacher's feedback (F-016, F-017, F-036). "Recitation accuracy" counts words heard; it is never a tajweed score. --}}
@php
    $check = $recording->check_result;
    $submission = $recording->submissions->sortByDesc('id')->first();
    $reciter = $recording->isRecitation() ? app(\App\Services\Speech\LicensedRecitation::class)->forAyah((int) $recording->surah, (int) $recording->ayah_from) : null;
    $labels = ['correct' => __('Correct'), 'close' => __('Nearly right'), 'wrong' => __('Different word'), 'skipped' => __('Skipped'), 'extra' => __('Extra word')];
    $styles = [
        'correct' => 'bg-ok-t text-ok',
        'close' => 'bg-gold-t text-gold-x ring-1 ring-gold',
        'wrong' => 'bg-bad-t text-bad ring-1 ring-bad',
        'skipped' => 'bg-sunk text-ink2 line-through ring-1 ring-dashed ring-line2',
        'extra' => 'bg-ind-t text-ind-x underline',
    ];
    $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2';
@endphp
<article id="recording-{{ $recording->id }}" data-testid="voice-recording" class="card-lift rounded-2xl p-5" aria-labelledby="recording-title-{{ $recording->id }}"
    x-data="{ busy: false, error: '', note: '',
        async call(url, body) { this.busy = true; this.error = ''; try { const f = new FormData(); Object.entries(body || {}).forEach(([k, v]) => f.append(k, v)); await window.LisanVoice.post(url, f); window.location.reload(); } catch (e) { this.error = e.message; } finally { this.busy = false; } } }">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h3 id="recording-title-{{ $recording->id }}" class="text-[17px] font-semibold"><bdi>{{ $recording->reference() }}</bdi></h3>
        <p class="text-[13px] text-ink2">{{ $recording->created_at->diffForHumans() }} · {{ __('Deleted automatically :date', ['date' => $recording->expires_at->isoFormat('LL')]) }}</p>
    </div>

    <div class="mt-3 flex flex-wrap items-center gap-4">
        <div>
            <p class="text-[13px] font-semibold text-ink2">{{ __('Your recording') }}</p>
            <audio controls preload="none" src="{{ $recording->audioUrl() }}" class="mt-1 max-w-full"></audio>
        </div>
        @if ($reciter)
            <div data-testid="voice-reciter">
                <p class="text-[13px] font-semibold text-ink2">{{ __('Compare with the reciter') }}: {{ $reciter['reciter'] }}</p>
                <audio controls preload="none" src="{{ $reciter['url'] }}" class="mt-1 max-w-full"></audio>
            </div>
        @endif
    </div>

    @if ($check)
        <div class="mt-4" data-testid="voice-check">
            @if ($check['confidence'] === 'low')
                <p class="rounded-xl bg-gold-t px-3 py-2 text-[14px]" role="status">{{ __('We could not match this recording clearly. Try again closer to the microphone, or send it to your teacher.') }}</p>
            @endif
            <dl class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-[14.5px]">
                <div><dt class="inline font-semibold">{{ $recording->isRecitation() ? __('Recitation accuracy') : __('Word accuracy') }}:</dt> <dd class="inline tabular-nums" data-testid="voice-accuracy">{{ $check['accuracy'] }}%</dd></div>
                @if ($check['fluency'] !== null)
                    <div><dt class="inline font-semibold">{{ __('Pace') }}:</dt> <dd class="inline tabular-nums">{{ $check['fluency'] }} / 100 · {{ trans_choice('{0} no long pauses|{1} one long pause|[2,*] :count long pauses', $check['long_pauses']) }}</dd></div>
                @endif
            </dl>
            <p class="mt-1 text-[13px] text-ink2">{{ __('Counted from the words the speech service heard. This is not a tajweed score: your teacher scores tajweed.') }}</p>
            <ol class="mt-3 flex flex-wrap gap-2" dir="rtl" lang="ar" aria-label="{{ __('Word by word') }}">
                @foreach ($check['words'] as $word)
                    <li data-status="{{ $word['status'] }}" class="rounded-lg px-2.5 py-1 font-arabic text-[20px] {{ $styles[$word['status']] }}">
                        <span>{{ $word['expected'] ?? $word['heard'] }}</span>
                        <span class="sr-only" lang="{{ app()->getLocale() }}">({{ $labels[$word['status']] }}@if ($word['status'] === 'wrong' && $word['heard']): {{ $word['heard'] }}@endif)</span>
                    </li>
                @endforeach
            </ol>
            <ul class="mt-2 flex flex-wrap gap-3 text-[12.5px] text-ink2" aria-label="{{ __('Key') }}">
                @foreach ($labels as $key => $label)
                    <li class="inline-flex items-center gap-1"><span class="inline-block h-3 w-3 rounded {{ $styles[$key] }}" aria-hidden="true"></span>{{ $label }}</li>
                @endforeach
            </ul>
        </div>
    @elseif ($status['can_check'])
        <button type="button" class="btn-outline mt-4 inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold {{ $focus }}" x-bind:disabled="busy" x-on:click="call(@js(route('web.voice.check', $recording)))">{{ __('Check my words') }}</button>
    @else
        <p class="mt-3 text-[13.5px] text-ink2">{{ __('Not checked automatically. Your teacher can listen to it.') }}</p>
    @endif

    <div class="mt-4 border-t border-line pt-3">
        @if ($submission && $submission->isReviewed())
            <div data-testid="voice-feedback" class="rounded-xl bg-sunk p-3">
                <p class="text-[14px] font-semibold">{{ __('Feedback from :name', ['name' => $submission->tutor?->name]) }}</p>
                @if ($submission->teacher_score !== null)
                    <p class="mt-1 text-[14.5px]">{{ $recording->isRecitation() ? __('Tajweed (teacher)') : __('Pronunciation (teacher)') }}: <span class="tabular-nums">{{ $submission->teacher_score }} / 100</span></p>
                @endif
                @if ($submission->feedback)
                    <p class="mt-1 whitespace-pre-line text-[14.5px]" dir="auto">{{ $submission->feedback }}</p>
                @endif
            </div>
        @elseif ($submission)
            <p class="text-[14px] text-ink2" data-testid="voice-sent">{{ __('Sent to :name. Waiting for feedback.', ['name' => $submission->tutor?->name]) }}</p>
        @else
            <label for="note-{{ $recording->id }}" class="block text-[13.5px] font-semibold">{{ __('Note for your teacher (optional)') }}</label>
            <div class="mt-1 flex flex-wrap items-start gap-2">
                <input id="note-{{ $recording->id }}" type="text" maxlength="1000" x-model="note" dir="auto" class="min-h-[44px] flex-1 rounded-xl border-0 bg-card px-3 text-[14.5px] shadow-[inset_0_0_0_1.5px_var(--line2)]">
                <button type="button" class="btn-gold inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold {{ $focus }}" x-bind:disabled="busy" x-on:click="call(@js(route('web.voice.submit', $recording)), { note })">{{ __('Send to my teacher') }}</button>
            </div>
        @endif
        <p class="mt-2 text-[13.5px] text-bad" role="alert" x-show="error" x-text="error"></p>
        <form method="POST" action="{{ route('voice.destroy', $recording) }}" class="mt-2" x-on:submit="if (! confirm(@js(__('Delete this recording? This cannot be undone.')))) $event.preventDefault()">
            @csrf @method('DELETE')
            <button type="submit" class="inline-flex min-h-[44px] items-center rounded-full px-3 text-[13.5px] font-semibold text-bad underline {{ $focus }}">{{ __('Delete recording') }}</button>
        </form>
    </div>
</article>
