{{-- App\Livewire\BackgroundWork: nothing to see here, the work is shown in a toast. Polls only while something runs. --}}
<div wire:init="check" data-testid="background-work">
    @if ($tracked !== [])
        <span wire:key="background-work-poll" wire:poll.3s="check" hidden></span>
    @endif
</div>
