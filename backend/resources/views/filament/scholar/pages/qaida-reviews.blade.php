<x-filament-panels::page>
    @php
        $set = $this->submission;
        $labels = $this->problemLabels();
    @endphp

    <x-filament::section>
        <div class="space-y-2 text-sm">
            <p>{{ __('Play each Qaida item and mark it. Pass: correct, children may copy it. Minor: right letter and vowel, but slightly off. Fail: a wrong letter, vowel or length; children must not learn from it.') }}</p>
            <p>{{ __('For Minor or Fail, tick what you heard and add a short note for the reader. Failed items go back to be recorded again. The set reaches children only when every item is marked and none failed.') }}</p>
        </div>
        @if ($this->submissions->isEmpty())
            <p class="mt-4 text-sm text-gray-500">{{ __('No Qaida recordings are waiting for review.') }}</p>
        @else
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($this->submissions as $s)
                    <x-filament::button size="sm" :color="$set?->id === $s->id ? 'primary' : 'gray'" wire:click="open({{ $s->id }})" data-testid="qaida-set-{{ $s->id }}">
                        {{ __(':name, :date (:count items)', ['name' => $s->tutor?->name ?? '—', 'date' => $s->created_at->toDateString(), 'count' => $s->item_count]) }}
                    </x-filament::button>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    @if ($set)
        @php
            $marks = $this->marks;
            $clips = $this->clips;
        @endphp
        <p class="text-sm font-semibold" data-testid="qaida-marked-count">{{ __(':done of :total marked by you', ['done' => count($marks), 'total' => count($clips)]) }}</p>

        @foreach ($this->steps as $n => $step)
            @php $items = collect($step['items'])->filter(fn ($i) => isset($clips[$i['key']])); @endphp
            @continue($items->isEmpty())
            <x-filament::section :heading="__('Step :n: :title', ['n' => $n + 1, 'title' => $step['title']])" collapsible>
                <div class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($items as $item)
                        @php $mine = $marks[$item['key']] ?? null; @endphp
                        <div wire:key="review-{{ $set->id }}-{{ $item['key'] }}" class="py-3"
                             x-data="{ verdict: @js($mine['verdict'] ?? null), problems: @js($mine['problems'] ?? []), note: @js($mine['note'] ?? ''),
                                       save() { $wire.mark(@js($item['key']), this.verdict, this.problems, this.note) } }">
                            <div class="flex flex-wrap items-center gap-4">
                                <span lang="ar" dir="rtl" class="min-w-32 text-2xl">{{ $item['text'] }}</span>
                                <span class="w-24 text-sm text-gray-500">{{ $item['label'] }}</span>
                                <audio controls preload="none" src="{{ $clips[$item['key']] }}" class="h-9"></audio>
                                <div class="ms-auto flex gap-2">
                                    @foreach (['pass' => [__('Pass'), 'bg-success-600 border-success-600 text-white'], 'minor' => [__('Minor'), 'bg-warning-500 border-warning-500 text-white'], 'fail' => [__('Fail'), 'bg-danger-600 border-danger-600 text-white']] as $v => [$label, $on])
                                        <button type="button" data-testid="mark-{{ $item['key'] }}-{{ $v }}"
                                                x-on:click="verdict = '{{ $v }}'; if (verdict === 'pass') { problems = []; note = '' } save()"
                                                class="rounded-lg border px-3 py-1 text-sm font-semibold"
                                                x-bind:class="verdict === '{{ $v }}' ? '{{ $on }}' : 'border-gray-300 dark:border-white/20'">
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div x-show="verdict && verdict !== 'pass'" x-cloak class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                                @foreach ($labels as $p => $plabel)
                                    <label class="inline-flex items-center gap-1">
                                        <input type="checkbox" value="{{ $p }}" x-model="problems" x-on:change="save()" class="rounded"> {{ $plabel }}
                                    </label>
                                @endforeach
                                <input type="text" x-model="note" x-on:change="save()" maxlength="500" placeholder="{{ __('Note for the reader (optional)') }}"
                                       class="min-w-64 flex-1 rounded-lg border-gray-300 text-sm dark:border-white/20 dark:bg-white/5">
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endforeach
    @endif
</x-filament-panels::page>
