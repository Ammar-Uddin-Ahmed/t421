<x-filament-widgets::widget>
    <x-filament::section :heading="__('Waiting for you')">
        @if (($items = $this->getItems()) === [])
            <p class="lisan-empty">{{ __('Nothing is waiting for you') }}</p>
        @else
            <ul class="lisan-todo">
                @foreach ($items as $item)
                    <li>
                        <span class="lisan-todo-icon"><x-filament::icon :icon="$item['icon']" /></span>
                        <span class="lisan-todo-label"><strong>{{ $item['count'] }}</strong> {{ $item['label'] }}</span>
                        <x-filament::button tag="a" color="gray" :href="$item['url']">{{ $item['action'] }}</x-filament::button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
