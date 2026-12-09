<x-layouts.app :title="__('Third-party services')">
    {{-- F-090: the published list of every outside service the Lisan apps can contact. Source: config/third_parties.php --}}
    <section class="wash-accent">
        <div class="mx-auto max-w-[1240px] px-4 pb-24 pt-14 text-center sm:px-8">
            <x-site.heading center level="h1" :eyebrow="__('Privacy')" :title="__('Third-party services')" :lead="__('Every outside service our websites and apps can contact, and when. There are no advertising, analytics or tracking tools in any Lisan app.')" />
        </div>
    </section>

    <div class="relative mx-auto -mt-14 max-w-[1040px] px-4 pb-20 sm:px-8">
        <section class="card-lift rounded-[28px] p-7 sm:p-9">
            <ul class="divide-y divide-line">
                @foreach ($services as $service)
                    <li class="py-5 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-[18px] font-semibold">{{ $service['name'] }}</h2>
                            @if ($service['child'])
                                <x-ui.chip tone="gold">{{ __('Can appear in learning pages') }}</x-ui.chip>
                            @endif
                        </div>
                        <p class="mt-2 text-[15px]">{{ __($service['purpose']) }}</p>
                        <p class="mt-1 text-[14px] text-ink2">{{ __($service['when']) }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="mt-8 border-t border-line pt-6 text-[14px] text-ink2">{{ __('Fonts are served from our own servers. The mobile apps talk only to our servers, apart from the services above.') }}</p>
        </section>
    </div>
</x-layouts.app>
