{{-- Honest empty state for Quran data that has no board-approved, licensed source yet (owner decision 6). --}}
<div class="rounded-[20px] border border-dashed border-line bg-card p-5" role="note" @if ($testid ?? null) data-testid="{{ $testid }}" @endif>
    <p class="flex items-center gap-2 text-[15px] font-semibold text-ink"><x-ui.icon name="info" class="h-4 w-4 flex-none text-gold-x" />{{ __('quran_study.no_source') }}</p>
    <p class="mt-1 text-[14px] text-ink2">{{ __('quran_study.no_source_body', ['what' => $what]) }}</p>
</div>
