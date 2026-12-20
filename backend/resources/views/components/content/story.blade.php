@props(['scenes', 'illustrations' => [], 'questions' => []])

{{-- A published story, one scene (paragraph) at a time, with its practice questions after the last scene. The scenes
     together are the text exactly as approved. Without scripts every scene shows, one below the other. --}}
@php $steps = count($scenes) + ($questions ? 1 : 0); @endphp
<section class="space-y-5" aria-label="{{ __('Story') }}" data-testid="content-story"
         x-data="{ step: 0, steps: {{ $steps }}, go(n) { this.step = Math.min(Math.max(n, 0), this.steps - 1); this.$nextTick(() => { const el = this.$refs['step' + this.step]; el.focus({ preventScroll: true }); this.$root.scrollIntoView({ block: 'start' }) }) } }"
         style="scroll-margin-top: 110px">
    @foreach ($scenes as $i => $scene)
        <article x-ref="step{{ $i }}" x-show="step === {{ $i }}" tabindex="-1" class="card-lift overflow-hidden rounded-[24px] focus:outline-none" data-testid="content-story-scene">
            @if ($illustrations[$i] ?? null)
                {{-- The text tells the same thing, so the picture is decorative for screen readers. --}}
                <img src="{{ \App\Support\SafeSvg::dataUri($illustrations[$i]) }}" alt="" width="800" height="450" class="block h-auto w-full" data-testid="content-story-picture">
            @else
                <div class="h-[150px] sm:h-[210px]"><x-content.scene-art :index="$i" /></div>
            @endif
            <div class="px-6 py-7 sm:px-10 sm:py-9">
                <p class="text-[13px] font-semibold text-[var(--accent-ink)]">{{ __('Scene :n of :total', ['n' => $i + 1, 'total' => count($scenes)]) }}</p>
                <p class="mt-3 whitespace-pre-line text-[18px] leading-[1.85] text-ink sm:text-[20px]" dir="auto">{{ $scene }}</p>
            </div>
        </article>
    @endforeach
    @if ($questions)
        <div x-ref="step{{ count($scenes) }}" x-show="step === {{ count($scenes) }}" tabindex="-1" class="focus:outline-none"><x-content.practice-quiz :questions="$questions" /></div>
    @endif

    @if ($steps > 1)
        <nav x-cloak class="flex items-center justify-between gap-3" aria-label="{{ __('Story') }}">
            <button type="button" x-on:click="go(step - 1)" x-bind:disabled="step === 0" class="inline-flex min-h-[48px] items-center rounded-full border border-line bg-card px-5 text-[15px] font-semibold disabled:opacity-40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">{{ __('Back') }}</button>
            <span class="flex flex-wrap justify-center gap-1.5" aria-hidden="true">
                @for ($i = 0; $i < $steps; $i++)<span class="h-2 rounded-full transition-all" x-bind:class="step === {{ $i }} ? 'w-6 bg-[var(--accent)]' : 'w-2 bg-line2'"></span>@endfor
            </span>
            <button type="button" x-show="step < steps - 1" x-on:click="go(step + 1)" class="btn-accent inline-flex min-h-[48px] items-center rounded-full px-6 text-[15px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2"
                    data-testid="content-story-next" x-text="{{ $questions ? 'step === steps - 2' : 'false' }} ? @js(__('Test yourself')) : @js(__('Next'))">{{ __('Next') }}</button>
            <button type="button" x-show="step === steps - 1" x-on:click="go(0)" class="inline-flex min-h-[48px] items-center rounded-full px-5 text-[15px] font-semibold text-[var(--accent-ink)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">{{ __('Read again') }}</button>
        </nav>
    @endif
</section>
