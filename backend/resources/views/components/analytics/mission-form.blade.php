@props(['action', 'title', 'learners' => null])
@php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
@php($field = 'min-h-[44px] rounded-2xl border border-line bg-paper px-3 text-[15px] '.$focus)
{{-- F-114 form to set a mission. With learners given (a teacher's class), up to four teams can be made; each learner is put
     in at most one team. Without, the mission is cooperative (one shared goal). --}}
<form method="POST" action="{{ $action }}" {{ $attributes->merge(['class' => 'card-lift grid gap-3 rounded-[20px] p-5']) }} data-testid="mission-form">
    @csrf
    <h2 class="text-[19px] font-semibold">{{ $title }}</h2>
    <label class="grid gap-1 text-[14px]">{{ __('Title') }}<input name="title" required maxlength="120" class="{{ $field }}"></label>
    <div class="grid gap-3 sm:grid-cols-2">
        <label class="grid gap-1 text-[14px]">{{ __('Count') }}
            <select name="metric" class="{{ $field }}"><option value="lessons">{{ __('Lessons completed') }}</option><option value="active_days">{{ __('Learning days') }}</option></select>
        </label>
        <label class="grid gap-1 text-[14px]">{{ __('Goal') }}<input type="number" name="goal" min="1" max="1000" value="10" required class="{{ $field }}"></label>
        <label class="grid gap-1 text-[14px]">{{ __('Starts') }}<input type="date" name="starts_on" value="{{ now()->toDateString() }}" required class="{{ $field }}"></label>
        <label class="grid gap-1 text-[14px]">{{ __('Ends') }}<input type="date" name="ends_on" value="{{ now()->addDays(7)->toDateString() }}" required class="{{ $field }}"></label>
        <label class="grid gap-1 text-[14px]">{{ __('Season (optional)') }}
            <select name="season" class="{{ $field }}"><option value="">{{ __('None') }}</option>@foreach (\App\Models\Mission::SEASONS as $season)<option value="{{ $season }}">{{ __('lms.season.'.$season) }}</option>@endforeach</select>
        </label>
    </div>
    @if ($learners !== null && count($learners) > 1)
        <fieldset class="grid gap-2">
            <legend class="text-[14px] font-semibold">{{ __('Teams (optional; leave the names empty for one shared goal)') }}</legend>
            <div class="grid gap-2 sm:grid-cols-4">
                @for ($t = 0; $t < 4; $t++)
                    <label class="grid gap-1 text-[13px]">{{ __('Team :n name', ['n' => $t + 1]) }}<input name="team_names[]" maxlength="40" class="{{ $field }}"></label>
                @endfor
            </div>
            @foreach ($learners as $learner)
                <label class="flex items-center justify-between gap-3 text-[14px]">{{ $learner['name'] }}
                    <select name="team_of[{{ $learner['user_id'] }}]" class="{{ $field }}"><option value="">{{ __('No team') }}</option>@for ($t = 0; $t < 4; $t++)<option value="{{ $t }}">{{ __('Team :n', ['n' => $t + 1]) }}</option>@endfor</select>
                </label>
            @endforeach
        </fieldset>
    @endif
    <button type="submit" class="btn-gold inline-flex min-h-[48px] w-fit cursor-pointer items-center rounded-full px-6 text-[15px] font-semibold {{ $focus }}">{{ __('Set mission') }}</button>
</form>
