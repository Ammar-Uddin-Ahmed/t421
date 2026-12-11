{{-- Page header for the Quran website's study pages. --}}
<header class="mb-6">
    @if ($back ?? null)
        <a href="{{ $back }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-semibold text-[var(--accent-ink)] no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('quran_study.title') }}</a>
    @endif
    @if ($eyebrow ?? null)<p class="mt-2 text-[12.5px] font-semibold uppercase tracking-[0.12em] text-gold-d">{{ $eyebrow }}</p>@endif
    <h1 class="mt-1 text-[32px] font-semibold tracking-[-0.02em]">{{ $title }}</h1>
</header>
@if (session('status'))<p class="mb-4 flex items-center gap-2 rounded-2xl bg-card p-3 text-[14px] text-ink2 shadow" role="status"><x-ui.icon name="check" class="h-4 w-4 text-ok" />{{ session('status') }}</p>@endif
@if ($errors->any())<p class="mb-4 rounded-2xl bg-bad-t p-3 text-[14px] font-medium text-bad" role="alert">{{ $errors->first() }}</p>@endif
