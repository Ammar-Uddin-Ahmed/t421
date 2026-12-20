<x-layouts.app :title="__('Add a course for :name', ['name' => $child->nickname])">
    @php($focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-paper')
    {{-- A parent adds a course for their child: this site's courses with the groups the child can join. "Choose and pay"
         opens the usual checkout; the order and invoice are the parent's, the seat is the child's. --}}
    <div class="mx-auto max-w-[900px] px-4 pb-20 pt-8 sm:px-8">
        <a href="{{ route('parent.children.show', $child) }}" class="inline-flex min-h-[44px] items-center gap-1.5 text-[14px] font-semibold text-ink2 no-underline hover:text-ink {{ $focus }}"><x-ui.icon name="chevron" class="h-4 w-4 rotate-180 rtl:rotate-0" />{{ __('Back') }}</a>
        <h1 class="mt-3 text-[32px] font-semibold leading-tight tracking-[-0.02em]">{{ __('Add a course for :name', ['name' => $child->nickname]) }}</h1>
        <p class="mt-2 max-w-[640px] text-[15.5px] leading-relaxed text-ink2">{{ __('Pick a course and a group. You pay at checkout; the course then opens in :name\'s kids mode as today\'s adventure.', ['name' => $child->nickname]) }}</p>

        @error('cohort_id')<p class="mt-5 rounded-2xl bg-bad-t p-3 text-[14px] font-medium text-bad" role="alert">{{ $message }}</p>@enderror

        <div class="mt-8 space-y-5">
            @forelse ($courses as $course)
                <section class="card-lift rounded-[28px] p-6 sm:p-7" data-testid="child-course-option" aria-labelledby="course-{{ $course['id'] }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 id="course-{{ $course['id'] }}" class="text-[20px] font-semibold leading-snug">{{ $course['title'] }}</h2>
                            @if ($course['level'])<p class="mt-0.5 text-[14px] text-ink2">{{ $course['level'] }}</p>@endif
                        </div>
                        <p class="text-[17px] font-semibold"><bdi>{{ number_format((float) $course['price_with_vat'], 2) }} {{ $course['currency'] }}</bdi> <span class="text-[13px] font-normal text-ink2">{{ __('incl. VAT') }}</span></p>
                    </div>
                    @if ($course['groups'] === [])
                        <p class="mt-4 text-[14.5px] text-ink2">{{ __('No group your child can join is open right now.') }}</p>
                    @else
                        <ul class="mt-4 space-y-3">
                            @foreach ($course['groups'] as $group)
                                <li class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-paper p-4">
                                    <span>
                                        <span class="block text-[15px] font-semibold">{{ $group['name'] }}</span>
                                        <span class="block text-[13.5px] text-ink2">{{ __('Starts :date', ['date' => \Illuminate\Support\Carbon::parse($group['starts_on'])->translatedFormat('j M Y')]) }} · {{ $group['schedule'] }} · {{ trans_choice(':count seat left|:count seats left', $group['seats_left']) }}</span>
                                    </span>
                                    <form method="POST" action="{{ route('parent.children.courses.store', $child) }}">
                                        @csrf
                                        <input type="hidden" name="cohort_id" value="{{ $group['id'] }}">
                                        <button type="submit" data-testid="choose-group-{{ $group['id'] }}" class="btn-gold inline-flex min-h-[48px] cursor-pointer items-center gap-2 rounded-full px-6 text-[14.5px] font-semibold {{ $focus }}">{{ __('Choose and pay') }}<x-ui.icon name="chevron" class="h-4 w-4 rtl:rotate-180" /></button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @empty
                <p class="card-lift rounded-[28px] p-6 text-[15px] text-ink2">{{ __('No courses are open on this site yet.') }}</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
