<x-filament-widgets::widget>
    <div class="lisan-app-cards">
        @foreach ($this->getApps() as $app)
            <a href="{{ $app['url'] }}" class="lisan-app-card lisan-app-card--{{ $app['code'] }}">
                <span class="lisan-app-card-cover" aria-hidden="true">
                    <x-logo-star class="lisan-app-card-mark" />
                </span>
                <span class="lisan-app-card-body">
                    <span class="lisan-app-card-name">
                        {{ $app['name'] }}
                        @if ($app['name'] !== $app['arabic'])
                            <span class="lisan-app-card-ar" lang="ar" dir="rtl">{{ $app['arabic'] }}</span>
                        @endif
                    </span>
                    <span class="lisan-app-card-tagline">{{ $app['tagline'] }}</span>
                    <span class="lisan-app-card-figures">
                        @foreach ($app['figures'] as $label => $value)
                            <span><strong>{{ number_format($value) }}</strong> {{ $label }}</span>
                        @endforeach
                    </span>
                </span>
            </a>
        @endforeach
    </div>
</x-filament-widgets::widget>
