<x-layouts.app :title="__('Certificate :number', ['number' => $certificate->number])">
    @php
        $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper';
        $course = $certificate->enrollment->course;
    @endphp
    {{-- Certificate (F-074). Anyone with the number can check it; only the owner sees their full name. It confirms
         completion of a course on Lisan and is not an accreditation. --}}
    <div class="mx-auto max-w-[860px] px-4 py-12 sm:px-8">
        <article class="frame-gold wash-gold relative overflow-hidden rounded-[32px] p-10 text-center" data-testid="certificate">
            <x-star-pattern light />
            <div class="relative">
                <p class="ornament mx-auto text-[12.5px] font-semibold uppercase tracking-[0.14em]">{{ __('Certificate of completion') }}</p>
                <p class="mt-8 text-[15px] text-ink2">{{ __('This confirms that') }}</p>
                <p class="mt-2 text-[34px] font-semibold" data-testid="certificate-name">{{ $displayName }}</p>
                <p class="mt-4 text-[15px] text-ink2">{{ __('completed the course') }}</p>
                <p class="mt-2 text-[24px] font-semibold">{{ $course->tr('title') }}</p>
                <p class="mt-1 text-[15px] text-ink2">{{ $course->track->tr('name') }}</p>
                <p class="mt-8 text-[14px] text-ink2">{{ __('Issued :date', ['date' => $certificate->issued_at->translatedFormat('j F Y')]) }} · <bdi>{{ $certificate->number }}</bdi></p>
                <p class="mt-6 text-[12.5px] text-ink2">{{ __('This certificate confirms completion of a course on Lisan. It is not an academic accreditation.') }}</p>
            </div>
        </article>
        @if ($isOwner)
            <div class="mt-6 flex justify-center print:hidden">
                <button type="button" onclick="window.print()" class="btn-gold inline-flex min-h-[48px] cursor-pointer items-center rounded-full px-6 text-[15px] font-semibold {{ $focus }}">{{ __('Print or save as PDF') }}</button>
            </div>
        @endif
    </div>
</x-layouts.app>
