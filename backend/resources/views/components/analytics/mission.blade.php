@props(['m'])
{{-- F-114 one mission: the shared total, team totals by team name, and the viewer's own part. Never member names. --}}
<li class="card-lift rounded-[20px] p-5" data-testid="mission-{{ $m['id'] }}">
    <p class="text-[12.5px] font-semibold uppercase tracking-[0.1em] text-gold-d">
        {{ $m['family'] ? __('Family mission') : ($m['class'] ?? __('Class mission')) }}@if ($m['season']) · {{ __('lms.season.'.$m['season']) }}@endif
        @if ($m['finished']) · {{ __('Finished') }}@endif
    </p>
    <p class="mt-1 text-[17px] font-semibold">{{ $m['title'] }}</p>
    <p class="mt-1 text-[14px] text-ink2">{{ $m['metric'] === 'lessons' ? __(':total of :goal lessons together', ['total' => $m['progress']['total'], 'goal' => $m['goal']]) : __(':total of :goal learning days together', ['total' => $m['progress']['total'], 'goal' => $m['goal']]) }}</p>
    <div class="mt-2 h-2 overflow-hidden rounded-full bg-[var(--line)]" role="progressbar" aria-label="{{ $m['title'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $m['progress']['percent'] }}"><span class="block h-full bg-[var(--accent)]" style="width: {{ $m['progress']['percent'] }}%"></span></div>
    @if ($m['progress']['teams'] !== [])
        <ul class="mt-3 grid gap-1 text-[14px]" aria-label="{{ __('Teams') }}">
            @foreach ($m['progress']['teams'] as $team)
                <li @class(['font-semibold' => ($m['my_team']['id'] ?? null) === $team['id']])>{{ $team['name'] }}: {{ $team['total'] }}@if (($m['my_team']['id'] ?? null) === $team['id']) ({{ __('your team') }})@endif</li>
            @endforeach
        </ul>
    @endif
    @if ($m['my_contribution'] !== null)
        <p class="mt-2 text-[13.5px] text-ink2" data-testid="my-contribution">{{ __('Your part: :n', ['n' => $m['my_contribution']]) }}</p>
    @endif
</li>
