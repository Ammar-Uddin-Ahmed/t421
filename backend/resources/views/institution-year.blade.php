<x-layouts.learner :title="__('Academic year :name', ['name' => $year->name])">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    @php($labels = ['promoted' => __('Promote'), 'retained' => __('Keep in the same programme'), 'graduated' => __('Graduate')])
    {{-- F-112 end-of-year progression: staff record a decision per learner; the suggestion follows average progress. --}}
    <div class="mx-auto max-w-[1000px] px-4 pb-20 pt-8 sm:px-8">
        <a href="{{ route('institution', $institution) }}" class="text-[14px] underline">{{ $institution->tr('name') }}</a>
        <h1 class="mt-2 text-[34px] font-semibold tracking-[-0.025em]">{{ __('Academic year :name', ['name' => $year->name]) }}</h1>
        @if ($errors->any())<p class="mt-4 rounded-2xl bg-bad-t p-3 text-[14px] text-bad" role="alert">{{ $errors->first() }}</p>@endif
        @if ($candidates === [])
            <p class="mt-6 text-[14.5px] text-ink2">{{ __('No learners in this year\'s classrooms.') }}</p>
        @else
            <form method="POST" action="{{ route('institution.year.decide', [$institution, $year]) }}" class="mt-6">
                @csrf
                <div class="overflow-x-auto rounded-[20px] shadow-[inset_0_0_0_1px_var(--line)]">
                    <table class="w-full min-w-[640px] text-start text-[14.5px]" data-testid="progression-table">
                        <thead class="bg-card text-[13px] text-ink2"><tr>
                            <th scope="col" class="px-4 py-3 text-start">{{ __('Learner') }}</th>
                            <th scope="col" class="px-4 py-3 text-start">{{ __('Classroom') }}</th>
                            <th scope="col" class="px-4 py-3 text-start">{{ __('Programme') }}</th>
                            <th scope="col" class="px-4 py-3 text-start">{{ __('Progress') }}</th>
                            <th scope="col" class="px-4 py-3 text-start">{{ __('Decision') }}</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($candidates as $c)
                                <tr class="border-t border-line">
                                    <th scope="row" class="px-4 py-3 text-start font-semibold">{{ $c['name'] }}</th>
                                    <td class="px-4 py-3">{{ $c['cohort'] }}</td>
                                    <td class="px-4 py-3">{{ $c['programme'] ?? '—' }}</td>
                                    <td class="px-4 py-3">{{ $c['progress'] }}%</td>
                                    <td class="px-4 py-3">
                                        <label class="sr-only" for="decision-{{ $c['user_id'] }}">{{ __('Decision for :name', ['name' => $c['name']]) }}</label>
                                        <select id="decision-{{ $c['user_id'] }}" name="decisions[{{ $c['user_id'] }}]" class="min-h-[44px] rounded-xl border border-line bg-paper px-2 {{ $focus }}">
                                            @foreach ($labels as $value => $label)
                                                <option value="{{ $value }}" @selected(($c['decision'] ?? $c['suggested']) === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @if ($c['decision'])<span class="ms-2 text-[12.5px] text-ok">{{ __('Saved') }}</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn-gold mt-4 inline-flex min-h-[48px] cursor-pointer items-center rounded-full px-6 text-[15px] font-semibold {{ $focus }}">{{ __('Save decisions') }}</button>
            </form>
        @endif
    </div>
</x-layouts.learner>
