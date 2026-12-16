<div class="lisan-scholar-stats" wire:poll.60s>
    <div class="lisan-scholar-row">
        <a href="{{ $questionsUrl }}" class="lisan-scholar-card">
            <strong>{{ $questions }}</strong>
            <span class="lisan-scholar-label">{{ __('Open questions from learners') }}</span>
            <span>{{ __(':count answered by you', ['count' => $answered]) }}</span>
        </a>
        <div class="lisan-seal">
            <div class="lisan-seal-disc">
                <strong class="lisan-seal-count">{{ $waiting }}</strong>
                <span>{{ __('Waiting for your review') }}</span>
            </div>
        </div>
        <a href="{{ $reportsUrl }}" class="lisan-scholar-card">
            <strong>{{ $reports }}</strong>
            <span class="lisan-scholar-label">{{ __('Open error reports') }}</span>
            <span>{{ __('Reported by learners') }}</span>
        </a>
    </div>
    <x-filament::button tag="a" :href="$queueUrl" icon="heroicon-o-clipboard-document-check">{{ __('Open the review queue') }}</x-filament::button>
    <p class="lisan-scholar-month">{{ __('Your reviews this month') }}: <strong>{{ $month }}</strong> · {{ __(':count in total', ['count' => $total]) }}</p>
</div>
