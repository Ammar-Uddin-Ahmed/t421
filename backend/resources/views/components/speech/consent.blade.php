@props(['status'])
{{-- F-091 opt-in to the speech service (adults). Children are never asked: a parent's consent would be needed. --}}
@php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
@if ($status['is_minor'])
    <p class="rounded-2xl bg-gold-t px-4 py-3 text-[14.5px]" role="status" data-testid="voice-child-notice">{{ $status['notice'] ?? __('Recordings from a child account are never sent to the speech service.') }}</p>
@elseif (! $status['opted_in'])
    <form method="POST" action="{{ route('voice.consent') }}" class="rounded-2xl border border-line bg-card p-4" data-testid="voice-consent">
        @csrf
        <input type="hidden" name="opt_in" value="1">
        <h2 class="text-[16px] font-semibold">{{ __('Check my words automatically') }}</h2>
        <p class="mt-1 text-[14px] text-ink2">{{ __('To check your words, your recording is sent to :service, a speech-to-text service, over a secure connection. Lisan keeps your recordings for :days days, encrypted, then deletes them. You can delete any recording sooner. Without this, you can still record and send recordings to your teacher.', ['service' => $status['service'], 'days' => $status['retention_days']]) }}</p>
        <button type="submit" class="btn-gold mt-3 inline-flex min-h-[44px] items-center rounded-full px-5 text-[14px] font-semibold {{ $focus }}">{{ __('Turn on speech checking') }}</button>
    </form>
@else
    <form method="POST" action="{{ route('voice.consent') }}" class="flex flex-wrap items-center gap-3 text-[13.5px] text-ink2">
        @csrf
        <input type="hidden" name="opt_in" value="0">
        <span>{{ __('Speech checking is on: recordings are sent to :service to be checked.', ['service' => $status['service']]) }}</span>
        <button type="submit" class="inline-flex min-h-[44px] items-center rounded-full px-3 font-semibold underline {{ $focus }}">{{ __('Turn off') }}</button>
    </form>
@endif
