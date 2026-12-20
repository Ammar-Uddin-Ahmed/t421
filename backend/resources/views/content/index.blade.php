<x-layouts.learner :title="__('Religious content')">
    {{-- Published religious content for this site (board tooling). Search, category tabs, sort, saved items and "load more"
         run in the browser over the published items; saved items stay on this device. Each card opens the item's page with its
         full text, explanation, source and the scholars who approved it. --}}
    @php
        $tabs = [
            'all' => __('All content'),
            'story' => __('Stories'),
            'hadith' => __('Hadith'),
            'quran' => __('Quranic insights'),
            'dua' => __('Supplications (Dua)'),
            'reminder' => __('Daily reminders'),
        ];
    @endphp
    <div class="mx-auto max-w-[1120px] px-4 pb-20 pt-8 sm:px-8"
         x-data="religiousContent(@js($items->map(fn ($i) => ['id' => $i['id'], 'group' => $i['group'], 'title' => $i['title'], 'text' => $i['text'], 'arabic' => $i['arabic'], 'collection' => $i['collection'], 'area' => $i['area'], 'published' => $i['published'], 'url' => $i['url']])), @js(['copied' => __('Link copied'), 'shareFailed' => __('Could not share this link')]))">
        <header class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <svg class="h-9 w-9 shrink-0 text-[var(--accent)]" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                        <rect x="10" y="10" width="28" height="28" rx="1.5" />
                        <rect x="10" y="10" width="28" height="28" rx="1.5" transform="rotate(45 24 24)" />
                        <circle cx="24" cy="24" r="5" fill="currentColor" fill-opacity="0.18" />
                    </svg>
                    <h1 class="text-[34px] font-semibold leading-[1.1] tracking-[-0.025em]">{{ __('Religious content') }}</h1>
                </div>
                <p class="mt-2 max-w-[640px] text-[15px] text-ink2">{{ __('Every item here was approved by verified scholars before it was published.') }}</p>
            </div>
            <p class="inline-flex shrink-0 items-center gap-2 self-start rounded-full border border-line bg-card px-3.5 py-1.5 text-[13px] font-semibold text-[var(--accent-ink)]">
                <span class="grid h-5 w-5 place-items-center rounded-full bg-[var(--accent)] text-white"><x-ui.icon name="check" class="h-3.5 w-3.5" /></span>
                {{ __('Verified Scholars Approved') }}
            </p>
        </header>

        @if ($items->isEmpty())
            <p class="card-lift mt-8 rounded-[24px] p-6 text-[15px] text-ink2" data-testid="religious-content-empty">{{ __('Nothing has been published yet.') }}</p>
        @else
            {{-- Controls: search and sort on the first row, category tabs below. --}}
            <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                <label class="relative block min-w-0 flex-1 sm:max-w-[420px]">
                    <span class="sr-only">{{ __('Search') }}</span>
                    <x-ui.icon name="search" class="pointer-events-none absolute start-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-ink2" />
                    <input type="search" x-model.debounce.150ms="query" placeholder="{{ __('Search Hadith & content...') }}"
                           class="h-11 w-full rounded-full border border-line bg-card ps-11 pe-4 text-[15px] placeholder:text-ink2 focus:border-[var(--accent)] focus:outline-none focus:ring-2 focus:ring-[var(--accent)]/25"
                           data-testid="religious-content-search">
                </label>
                <label class="relative inline-flex shrink-0 items-center self-start sm:ms-auto sm:self-auto">
                    <span class="sr-only">{{ __('Sort by') }}</span>
                    <x-ui.icon name="sort" class="pointer-events-none absolute start-3.5 h-[18px] w-[18px] text-ink2" />
                    <select x-model="sort"
                            class="h-11 appearance-none rounded-full border border-line bg-card ps-10 pe-9 text-[14px] font-semibold focus:border-[var(--accent)] focus:outline-none focus:ring-2 focus:ring-[var(--accent)]/25">
                        <option value="recent">{{ __('Recent') }}</option>
                        <option value="collection">{{ __('Collection A–Z') }}</option>
                        <option value="category">{{ __('Category') }}</option>
                    </select>
                    <x-ui.icon name="chevron-down" class="pointer-events-none absolute end-3 h-4 w-4 text-ink2" />
                </label>
            </div>
            <div class="mt-3">
                <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('Category') }}">
                    @foreach ($tabs as $key => $label)
                        <button type="button" @click="setTab('{{ $key }}')" :aria-pressed="(tab === '{{ $key }}').toString()"
                                :class="tab === '{{ $key }}' ? 'bg-[var(--accent)] text-white border-[var(--accent)]' : 'bg-card text-ink border-line hover:border-[var(--accent)]'"
                                class="inline-flex min-h-[40px] items-center whitespace-nowrap rounded-full border px-3.5 text-[13.5px] font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2"
                                data-testid="religious-content-tab-{{ $key }}">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            {{-- Cards. --}}
            <ul class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 md:gap-6">
                @foreach ($items as $item)
                    @php $id = $item['id']; @endphp
                    <li class="card-lift flex flex-col rounded-[20px] p-5 sm:p-6" x-show="isShown({{ $id }})" :style="{ order: rank({{ $id }}) }" data-testid="religious-content-item">
                        <div class="flex items-center justify-between gap-3">
                            <span class="flex items-center gap-2">
                                <span class="inline-flex rounded-full bg-gold-t px-3 py-0.5 text-[12.5px] font-semibold text-gold-x">{{ $item['area'] }}</span>
                                @if ($item['is_demo'])<span class="text-[12px] font-semibold text-ink2">{{ __('DEMO') }}</span>@endif
                            </span>
                            <span class="flex min-w-0 items-center gap-1.5">
                                @if ($item['collection'])<span class="truncate text-[13px] font-medium text-ink2" dir="auto">{{ $item['collection'] }}</span>@endif
                                <x-content.save-button :id="$id" />
                            </span>
                        </div>

                        <div class="mt-4 flex-1 border-s-[3px] border-[var(--accent)]/60 ps-4">
                            <h2 class="text-[16.5px] font-semibold leading-snug text-ink" dir="auto">{{ $item['title'] }}</h2>
                            @if ($item['text'])<p class="mt-2 line-clamp-4 text-[15px] leading-[1.7] text-ink" dir="auto">{{ $item['text'] }}</p>@endif
                            @if ($item['arabic'])<p lang="ar" dir="rtl" class="font-arabic mt-3 line-clamp-2 text-end text-[19px] leading-[1.9] text-[var(--accent-ink)]">{{ $item['arabic'] }}</p>@endif
                        </div>

                        <div class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4">
                            <a href="{{ $item['url'] }}" class="py-2 text-[14px] font-semibold leading-snug text-[var(--accent-ink)] underline-offset-4 hover:underline">
                                {{ __('Read full context & commentary') }}<span class="sr-only">: {{ $item['title'] }}</span><x-ui.icon name="chevron" class="ms-0.5 inline-block h-4 w-4 align-[-3px]" />
                            </a>
                            <span class="flex items-center gap-1">
                                <button type="button" @click="share({{ $id }})" aria-label="{{ __('Share') }}"
                                        class="grid h-9 w-9 place-items-center rounded-full text-ink2 hover:bg-sunk hover:text-[var(--accent-ink)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"><x-ui.icon name="share" class="h-[18px] w-[18px]" /></button>
                                <x-content.save-button :id="$id" />
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>

            <p x-show="count === 0" x-cloak class="card-lift mt-6 rounded-[20px] p-6 text-center text-[15px] text-ink2" data-testid="religious-content-no-match">{{ __('No content matches your search.') }}</p>

            <div class="mt-8 text-center" x-show="count > 0">
                <button type="button" x-show="count > shown" @click="shown += pageSize"
                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full px-5 text-[14.5px] font-semibold text-[var(--accent-ink)] hover:bg-sunk focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                        data-testid="religious-content-more">{{ __('Load more content') }}<x-ui.icon name="chevron-down" class="h-4 w-4" /></button>
                <p x-show="count <= shown" class="text-[13.5px] text-ink2">{{ __('All content loaded') }}</p>
            </div>

            <p x-show="toast" x-cloak x-transition.opacity x-text="toast" role="status"
               class="fixed bottom-6 start-1/2 z-50 -translate-x-1/2 rounded-full bg-ink-surface px-4 py-2 text-[14px] font-medium text-white shadow-lg rtl:translate-x-1/2"></p>
        @endif
    </div>

    <script>
        function religiousContent(items, msg) {
            const KEY = 'lisan.content.saved';
            // Search ignores Arabic diacritics and letter forms, so "انما" finds "إِنَّمَا".
            const fold = (s) => (s || '').toLowerCase()
                .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
                .replace(/[إأآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه');
            const indexed = items.map((item) => ({ ...item, haystack: fold([item.title, item.text, item.arabic, item.collection, item.area].join(' ')) }));
            let stored = [];
            try { stored = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) {}

            return {
                query: '', tab: 'all', sort: 'recent', pageSize: 6, shown: 6, saved: stored, toast: '', positions: {}, count: indexed.length,
                init() {
                    this.refresh();
                    this.$watch('query', () => this.refresh(true));
                    this.$watch('sort', () => this.refresh(true));
                },
                /** Filters and sorts once per change; each card then looks up its own position. */
                refresh(reset = false) {
                    const q = fold(this.query.trim());
                    const by = {
                        recent: (a, b) => b.published - a.published,
                        collection: (a, b) => (a.collection || '\uffff').localeCompare(b.collection || '\uffff') || b.published - a.published,
                        category: (a, b) => a.area.localeCompare(b.area) || b.published - a.published,
                    };
                    const list = indexed
                        .filter((item) => (this.tab === 'all' || item.group === this.tab) && (!q || item.haystack.includes(q)))
                        .sort(by[this.sort] || by.recent);
                    this.positions = Object.fromEntries(list.map((item, i) => [item.id, i]));
                    this.count = list.length;
                    if (reset) { this.shown = this.pageSize; }
                },
                rank(id) { return this.positions[id] ?? 9999; },
                isShown(id) { const i = this.positions[id]; return i !== undefined && i < this.shown; },
                setTab(key) { this.tab = key; this.refresh(true); },
                isSaved(id) { return this.saved.includes(id); },
                toggleSaved(id) {
                    this.saved = this.isSaved(id) ? this.saved.filter((x) => x !== id) : [...this.saved, id];
                    try { localStorage.setItem(KEY, JSON.stringify(this.saved)); } catch (e) {}
                },
                async share(id) {
                    const item = indexed.find((x) => x.id === id);
                    if (navigator.share) {
                        try { await navigator.share({ title: item.title, url: item.url }); } catch (e) {}
                        return;
                    }
                    try { await navigator.clipboard.writeText(item.url); this.flash(msg.copied); } catch (e) { this.flash(msg.shareFailed); }
                },
                flash(text) { this.toast = text; clearTimeout(this._t); this._t = setTimeout(() => { this.toast = ''; }, 2200); },
            };
        }
    </script>
</x-layouts.learner>
