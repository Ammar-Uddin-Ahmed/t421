@php
    $days = $this->getDays();
@endphp
<x-filament-widgets::widget>
    <x-filament::section
        :heading="__('This week')"
        :description="$days[0]['date']->translatedFormat('j M').' – '.$days[6]['date']->translatedFormat('j M')"
    >
        <x-slot name="afterHeader">
            <x-panel.app-chip code="pro" />
            <x-panel.app-chip code="quran" />
        </x-slot>

        <ol class="lisan-week">
            @foreach ($days as $day)
                <li @class(['lisan-week-day', 'is-today' => $day['today']]) @if ($day['today']) aria-current="date" @endif>
                    <span class="lisan-week-date">{{ $day['date']->translatedFormat('D j') }}</span>
                    @forelse ($day['classes'] as $class)
                        <a href="{{ $this->sessionsUrl() }}" class="lisan-week-class lisan-week-class--{{ $class['app'] ?? 'pro' }}">
                            <strong>{{ $class['time'] }}</strong>
                            {{ $class['name'] }}
                            <small>{{ $class['cohort'] }}</small>
                        </a>
                    @empty
                        <span class="lisan-week-empty">{{ __('No class') }}</span>
                    @endforelse
                </li>
            @endforeach
        </ol>
    </x-filament::section>
</x-filament-widgets::widget>
