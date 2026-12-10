<x-layouts.app :title="__('Accessibility')">
    {{-- F-095: the published accessibility statement for both apps. Keep it factual: it says what is tested and what
         is not yet. The wording waits for the owner's approval before launch (plan 20, D-15). --}}
    <section class="wash-accent">
        <div class="mx-auto max-w-[1240px] px-4 pb-24 pt-14 text-center sm:px-8">
            <x-site.heading center level="h1" :eyebrow="__('Accessibility')" :title="__('Accessibility statement')" :lead="__('We want everyone to be able to learn with Lisan, in Arabic and in English, with a keyboard, a screen reader or larger text.')" />
        </div>
    </section>

    <div class="relative mx-auto -mt-14 max-w-[860px] px-4 pb-20 sm:px-8">
        <article class="card-lift space-y-8 rounded-[28px] p-7 text-[16px] leading-relaxed sm:p-9">
            <section aria-labelledby="a11y-target">
                <h2 id="a11y-target" class="text-[20px] font-semibold">{{ __('Our target') }}</h2>
                <p class="mt-2">{{ __('Our websites and apps aim to meet the Web Content Accessibility Guidelines (WCAG) 2.2 at level AA, in both English and Arabic (right to left).') }}</p>
            </section>

            <section aria-labelledby="a11y-tests">
                <h2 id="a11y-tests" class="text-[20px] font-semibold">{{ __('How we check') }}</h2>
                <ul class="mt-2 list-disc space-y-1 ps-6">
                    <li>{{ __('Automated accessibility checks run on every change, on both websites and on both apps, in English and in Arabic.') }}</li>
                    <li>{{ __('Pages are built to be used with a keyboard, and a "Skip to main content" link is the first thing on each page.') }}</li>
                    <li>{{ __('Buttons, links and form fields have names a screen reader can read, in the language of the page.') }}</li>
                    <li>{{ __('Animations are switched off when your device asks for reduced motion.') }}</li>
                </ul>
            </section>

            <section aria-labelledby="a11y-gaps">
                <h2 id="a11y-gaps" class="text-[20px] font-semibold">{{ __('What is not yet fully checked') }}</h2>
                <ul class="mt-2 list-disc space-y-1 ps-6">
                    <li>{{ __('The mobile apps have not yet been tested by people using TalkBack or VoiceOver.') }}</li>
                    <li>{{ __('The iPhone app has not yet been tested.') }}</li>
                    <li>{{ __('In the apps, larger text set on your phone is applied only up to 110% for now.') }}</li>
                    <li>{{ __('Some lesson captions are drafts that a person has not checked yet; they are marked DRAFT.') }}</li>
                </ul>
            </section>

            <section aria-labelledby="a11y-contact">
                <h2 id="a11y-contact" class="text-[20px] font-semibold">{{ __('Tell us about a problem') }}</h2>
                <p class="mt-2">{{ __('If something does not work for you, write to us and say which page or screen it was.') }}</p>
                <p class="mt-2"><a href="mailto:{{ config('lisan.brand.support_email') }}" class="font-semibold text-[var(--accent-ink)] underline underline-offset-2" dir="ltr">{{ config('lisan.brand.support_email') }}</a></p>
            </section>

            <p class="border-t border-line pt-6 text-[14px] text-ink2">{{ __('Last reviewed: :date', ['date' => \Illuminate\Support\Carbon::parse('2026-12-10')->translatedFormat('j F Y')]) }}</p>
        </article>
    </div>
</x-layouts.app>
