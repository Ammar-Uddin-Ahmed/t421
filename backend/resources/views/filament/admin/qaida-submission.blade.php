{{-- A tutor's submitted Qaida recordings, in the Qaida's order, for the board to listen to before approving. --}}
<div class="space-y-6">
    <p class="text-sm">{{ __(':count of :total items recorded. Items without a recording stay silent for children.', ['count' => count($clips), 'total' => collect($steps)->sum(fn ($s) => count($s['items']))]) }}</p>
    @foreach ($steps as $n => $step)
        <div>
            <h3 class="text-base font-semibold">{{ __('Step :n: :title', ['n' => $n + 1, 'title' => $step['title']]) }}</h3>
            <div class="mt-2 divide-y divide-gray-100 dark:divide-white/10">
                @foreach ($step['items'] as $item)
                    <div class="flex flex-wrap items-center gap-4 py-2">
                        <span lang="ar" dir="rtl" class="min-w-32 text-2xl">{{ $item['text'] }}</span>
                        <span class="w-24 text-sm text-gray-500">{{ $item['label'] }}</span>
                        @if (isset($clips[$item['key']]))
                            <audio controls preload="none" src="{{ $clips[$item['key']] }}" class="ms-auto h-9"></audio>
                        @else
                            <span class="ms-auto text-sm text-gray-400">{{ __('Not recorded') }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
