<x-filament-widgets::widget class="lisan-cohort-progress">
    <x-filament::section
        :heading="__('Cohort progress')"
        :description="__('Average course progress of each current cohort.')"
        icon="heroicon-o-chart-bar"
    >
        @php($cohorts = $this->getCohorts())

        @if ($cohorts === [])
            <p class="lisan-empty">{{ __('No current cohorts.') }}</p>
        @else
            <ul class="lisan-progress-list">
                @foreach ($cohorts as $cohort)
                    <li>
                        <a href="{{ $cohort['url'] }}" class="lisan-progress-item lisan-progress-item--{{ $cohort['app'] }}">
                            <div class="lisan-progress-head">
                                <span class="lisan-progress-title">{{ $cohort['course'] }}</span>
                                <span class="lisan-progress-value">{{ $cohort['progress'] }}%</span>
                            </div>
                            <div
                                class="lisan-progress-bar"
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $cohort['progress'] }}"
                                aria-label="{{ __('Average progress') }}: {{ $cohort['name'] }}"
                            >
                                <span style="width: {{ max(2, $cohort['progress']) }}%"></span>
                            </div>
                            <div class="lisan-progress-meta">
                                <span>{{ $cohort['name'] }}</span>
                                <span>{{ __(':learners of :capacity seats', ['learners' => $cohort['learners'], 'capacity' => $cohort['capacity']]) }}</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
