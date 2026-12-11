@props(['status'])
{{-- F-065 voice-first navigation (voice_commands): press, say one command, press again. Commands: open lessons, next,
     repeat, home. "next" and "repeat" are passed to the page as a "lisan-voice" window event. Adults who opted in only. --}}
@php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2')
@if (($status['voice_commands'] ?? false) && $status['can_check'])
<div class="flex flex-wrap items-center gap-3" data-testid="voice-command"
    x-data="{ rec: null, busy: false, message: '',
        async toggle() {
            if (this.rec) {
                const r = await this.rec.stop(); this.rec = null; this.busy = true;
                try {
                    const f = new FormData(); f.append('audio', r.blob, 'command.' + window.LisanVoice.extension(r.type)); f.append('language', @js(app()->getLocale()));
                    const { data } = await window.LisanVoice.post(@js(route('web.voice.command')), f);
                    const go = { open_lessons: @js(route('dashboard')), home: @js(route('home')) };
                    if (! data.command) { this.message = @js(__('Not understood. Say: open lessons, next, repeat or home.')); return; }
                    this.message = @js(__('Heard:')) + ' ' + data.transcript;
                    if (go[data.command]) { window.location.href = go[data.command]; } else { window.dispatchEvent(new CustomEvent('lisan-voice', { detail: data.command })); }
                } catch (e) { this.message = e.message; } finally { this.busy = false; }
                return;
            }
            try { this.rec = await window.LisanVoice.start(); this.message = @js(__('Listening… press again when you have finished.')); } catch (e) { this.message = @js(__('The microphone is not available.')); }
        } }">
    <button type="button" class="btn-outline inline-flex min-h-[44px] items-center gap-2 rounded-full px-4 text-[14px] font-semibold {{ $focus }}" x-on:click="toggle()" x-bind:aria-pressed="rec ? 'true' : 'false'" x-bind:disabled="busy">
        <x-ui.icon name="mic" class="h-4 w-4" /><span x-text="rec ? @js(__('Stop listening')) : @js(__('Voice command'))">{{ __('Voice command') }}</span>
    </button>
    <p class="text-[13.5px] text-ink2" role="status" aria-live="polite" x-text="message"></p>
</div>
@endif
