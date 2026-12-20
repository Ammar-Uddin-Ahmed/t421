<div class="lisan-next-class" wire:poll.60s>
    @if ($session = $this->nextSession)
        <div class="lisan-next-class-top">
            <span class="lisan-next-class-when">
                {{ $session->status === \App\Enums\LiveSessionStatus::Live ? __('Live now') : __('Next class') }} · {{ $this->when($session) }}
            </span>
            <x-panel.app-chip :code="$session->cohort?->course?->track?->code" />
        </div>
        <div>
            <p class="lisan-next-class-title">{{ $session->title }}</p>
            <p class="lisan-next-class-meta">{{ $session->cohort?->course?->tr('title') }}</p>
            <p class="lisan-next-class-meta">{{ $session->cohort?->name }} · {{ __(':count minutes', ['count' => $session->duration_minutes]) }}</p>
        </div>
        <div class="lisan-next-class-actions">
            @if ($this->startAction->isVisible())
                {{ $this->startAction }}
            @elseif ($this->joinAction->isVisible())
                {{ $this->joinAction }}
            @endif
        </div>
    @else
        <p class="lisan-next-class-title">{{ __('No class is scheduled') }}</p>
        <p class="lisan-next-class-meta">{{ __('Your next live class will show here.') }}</p>
    @endif

    <x-filament-actions::modals />
</div>
