{{-- Tutor inbox (F-016): the learner's recording, what they were reciting, their note, and the automatic word check
     as a hint. The automatic check is word accuracy only; tajweed is the teacher's score. --}}
<div class="space-y-3">
    @if ($recording)
        <audio controls preload="none" src="{{ $recording->audioUrl() }}" style="width:100%"></audio>
    @else
        <p>{{ __('The audio was deleted (retention period or by the learner). Your feedback is kept.') }}</p>
    @endif
    <p><strong>{{ $submission->reference }}</strong></p>
    @if ($expected)
        <p lang="ar" dir="rtl" style="font-size:1.35rem;line-height:2">{{ $expected }}</p>
    @endif
    @if ($submission->note)
        <p><strong>{{ __('Learner’s note') }}:</strong> <span dir="auto">{{ $submission->note }}</span></p>
    @endif
    @if ($recording?->check_result)
        <p><strong>{{ __('Word accuracy (automatic)') }}:</strong> {{ $recording->check_result['accuracy'] }}% — {{ __('a hint from the transcript, not a tajweed score.') }}</p>
        <p lang="ar" dir="rtl">
            @foreach ($recording->check_result['words'] as $word)
                @if ($word['status'] !== 'correct')
                    <span style="margin-inline-end:.5rem">{{ $word['expected'] ?? $word['heard'] }} ({{ ['close' => __('Nearly right'), 'wrong' => __('Different word'), 'skipped' => __('Skipped'), 'extra' => __('Extra word')][$word['status']] ?? '' }})</span>
                @endif
            @endforeach
        </p>
    @endif
</div>
