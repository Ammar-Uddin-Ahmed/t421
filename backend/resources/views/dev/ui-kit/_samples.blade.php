{{-- UI-kit samples, rendered four times (light/dark x en/ar). Variable: $ar (bool). Fixtures only; no Quran text. --}}
@php
    $t = $ar ? [
        'continue' => 'تابع', 'home' => 'الرئيسية', 'live' => 'مباشر', 'level' => 'المستوى', 'ranks' => 'الترتيب', 'me' => 'أنا',
        'name' => 'الاسم', 'email' => 'البريد الإلكتروني', 'helper' => 'نستخدمه لتسجيل الدخول فقط', 'error' => 'أدخل بريداً إلكترونياً صحيحاً',
        'notifications' => 'التنبيهات', 'reminders' => 'تذكير يومي', 'correct' => 'صحيح', 'wrong' => 'غير صحيح',
        'complete' => 'مكتمل', 'now' => 'الآن', 'locked' => 'مقفل', 'step' => 'الخطوة 3 من 5', 'top' => 'الأول', 'you' => 'أنت',
        'students' => 'الطلاب', 'avg' => 'المتوسط', 'week' => 'هذا الأسبوع', 'class' => 'الصف', 'friends' => 'الأصدقاء', 'school' => 'المدرسة',
        'unit' => 'الوحدة 2', 'price' => 'بكم هذا؟', 'done' => 'تم', 'grace' => 'يوم سماح', 'today' => 'اليوم', 'next' => 'قادم',
        'days' => ['ن', 'ث', 'ر', 'خ', 'ج', 'س', 'ح'], 'streak' => ['الإثنين', 'الثلاثاء', 'الأربعاء', 'يوم سماح', 'الجمعة', 'اليوم', 'الأحد'], 'reply' => 'أهلاً! وش تبي تشرب؟', 'mine' => 'أبي قهوة لو سمحت',
        'reply_en' => 'Welcome! What would you like to drink?', 'mine_en' => 'I want a coffee please', 'level_n' => 'المستوى 4',
    ] : [
        'continue' => 'Continue', 'home' => 'Home', 'live' => 'Live', 'level' => 'Level', 'ranks' => 'Ranks', 'me' => 'Me',
        'name' => 'Name', 'email' => 'Email', 'helper' => 'Used for signing in only', 'error' => 'Enter a valid email address',
        'notifications' => 'Notifications', 'reminders' => 'Daily reminder', 'correct' => 'Correct', 'wrong' => 'Incorrect',
        'complete' => 'Complete', 'now' => 'Now', 'locked' => 'Locked', 'step' => 'Step 3 of 5', 'top' => 'Top', 'you' => 'You',
        'students' => 'Students', 'avg' => 'Average', 'week' => 'This week', 'class' => 'Class', 'friends' => 'Friends', 'school' => 'School',
        'unit' => 'Unit 2', 'price' => 'Ask for the price', 'done' => 'Done', 'grace' => 'Grace day', 'today' => 'Today', 'next' => 'Upcoming',
        'days' => ['M', 'T', 'W', 'T', 'F', 'S', 'S'], 'streak' => ['Mon', 'Tue', 'Wed', 'Grace', 'Fri', 'Today', 'Sun'], 'reply' => 'Welcome! What would you like to drink?', 'mine' => 'I want a coffee please',
        'reply_en' => null, 'mine_en' => null, 'level_n' => 'Level 4',
    ];
    $id = 'k'.($ar ? 'ar' : 'en').'-'.substr(md5((string) microtime(true).random_int(0, 99999)), 0, 6);
    $weekStates = ['done', 'done', 'done', 'grace', 'done', 'today', 'upcoming'];
    $weekTexts = ['done' => $t['done'], 'grace' => $t['grace'], 'today' => $t['today'], 'upcoming' => $t['next']];
@endphp
<div class="flex min-w-0 flex-col gap-8">
    @php $h = 'mb-3 text-[12px] font-semibold uppercase tracking-[0.06em] text-ink2'; @endphp

    <section>
        <h3 class="{{ $h }}">Button</h3>
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.button press>{{ $t['continue'] }}</x-ui.button>
            <x-ui.button variant="gold" press>{{ $t['continue'] }}</x-ui.button>
            <x-ui.button variant="em" press>{{ $t['continue'] }}</x-ui.button>
            <x-ui.button variant="ind" press>{{ $t['continue'] }}</x-ui.button>
            <x-ui.button variant="ink">{{ $t['continue'] }}</x-ui.button>
            <x-ui.button variant="quiet" press>{{ $t['continue'] }}</x-ui.button>
            <x-ui.button variant="link">{{ $t['continue'] }}</x-ui.button>
            <x-ui.button size="sm" href="#">{{ $t['home'] }} (a)</x-ui.button>
            <x-ui.button size="lg" icon="mic" press>{{ $t['live'] }}</x-ui.button>
            <x-ui.button iconEnd="chevron" variant="quiet">{{ $t['continue'] }}</x-ui.button>
            <x-ui.button disabled>{{ $t['continue'] }}</x-ui.button>
        </div>
        <x-ui.button variant="gold" press full class="mt-3">{{ $t['continue'] }} (full)</x-ui.button>
        <x-ui.hero-panel class="mt-3 p-4"><x-ui.button variant="clear">{{ $t['continue'] }} (clear)</x-ui.button></x-ui.hero-panel>
    </section>

    <section>
        <h3 class="{{ $h }}">Icon button</h3>
        <div class="flex flex-wrap gap-3">
            <x-ui.icon-button :label="$t['home']" icon="home" />
            <x-ui.icon-button :label="$t['continue']" icon="back" round />
            <x-ui.icon-button :label="$t['live']" icon="chevron" href="#" />
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">Chip</h3>
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['neutral', 'teal', 'gold', 'flame', 'em', 'ind', 'ok', 'bad', 'dim', 'on'] as $tone)
                <x-ui.chip :tone="$tone">{{ $tone }}</x-ui.chip>
            @endforeach
            <x-ui.chip tone="flame" icon="flame">12</x-ui.chip>
            <x-ui.chip tone="gold" icon="star">1,240</x-ui.chip>
            <x-ui.chip button icon="chevron-down">{{ $t['week'] }}</x-ui.chip>
            <x-ui.chip href="#" tone="teal">{{ $t['live'] }}</x-ui.chip>
        </div>
        <x-ui.hero-panel class="mt-3 p-4"><x-ui.chip tone="dark">{{ $t['unit'] }}</x-ui.chip></x-ui.hero-panel>
    </section>

    <section>
        <h3 class="{{ $h }}">Meter and ring</h3>
        <div class="flex flex-col gap-3">
            @foreach (['teal' => 40, 'gold' => 66, 'em' => 80, 'flame' => 30, 'ind' => 55] as $tone => $v)
                <x-ui.meter :tone="$tone" :value="$v" :label="$tone" />
            @endforeach
            <x-ui.hero-panel class="p-4"><x-ui.meter tone="dark" :value="40" label="dark" /></x-ui.hero-panel>
            <div class="flex items-center gap-4">
                <x-ui.ring :value="2" :max="3" :label="$t['level']">2/3</x-ui.ring>
                <x-ui.ring :value="70" :size="72" :stroke="8" tone="gold" :label="$t['level']">70%</x-ui.ring>
            </div>
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">Avatar, icon tile</h3>
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.avatar initials="SA" size="s" /><x-ui.avatar initials="SA" /><x-ui.avatar initials="SA" size="l" /><x-ui.avatar initials="AK" me /><x-ui.avatar initials="AI" tone="ind" size="s" />
            @foreach (['teal' => 'mic', 'gold' => 'trophy', 'flame' => 'flame', 'em' => 'book', 'ind' => 'bulb', 'dim' => 'lock'] as $tone => $icon)
                <x-ui.icon-tile :icon="$icon" :tone="$tone" />
            @endforeach
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">Card, soft card, hero panel</h3>
        <div class="flex flex-col gap-3">
            <x-ui.card>Card</x-ui.card>
            <x-ui.soft-card>Soft card</x-ui.soft-card>
            @foreach (['teal', 'em', 'ink'] as $tone)
                <x-ui.hero-panel :tone="$tone" class="flex flex-col gap-2.5 p-[18px]">
                    <x-ui.chip tone="dark" class="self-start">{{ $t['unit'] }}</x-ui.chip>
                    <div class="text-[22px] leading-tight font-semibold">{{ $t['price'] }}</div>
                    <x-ui.button variant="gold" press full>{{ $t['continue'] }}</x-ui.button>
                </x-ui.hero-panel>
            @endforeach
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">Segmented (tabs, radio, links)</h3>
        <div class="flex flex-col gap-3">
            <x-ui.segmented :label="$t['ranks']" :items="[['label' => $t['friends']], ['label' => $t['class'], 'selected' => true], ['label' => $t['school']]]" />
            <div x-data="{ tab: 0 }" x-on:segment-change="tab = $event.detail.index" class="flex flex-col gap-2">
                <x-ui.segmented :label="$t['ranks']" mode="tabs" :items="[['label' => $t['friends'], 'selected' => true, 'controls' => $id.'-p0'], ['label' => $t['school'], 'controls' => $id.'-p1']]" />
                <div role="tabpanel" id="{{ $id }}-p0" x-show="tab === 0" class="text-sm text-ink2">{{ $t['friends'] }}</div>
                <div role="tabpanel" id="{{ $id }}-p1" x-show="tab === 1" x-cloak class="text-sm text-ink2">{{ $t['school'] }}</div>
            </div>
            <x-ui.segmented :label="$t['home']" mode="links" :items="[['label' => $t['home'], 'href' => '#', 'selected' => true], ['label' => $t['live'], 'href' => '#']]" />
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">Switch, settings row</h3>
        <x-ui.card class="!py-2">
            <x-ui.settings-row :label="$t['reminders']" :sublabel="$t['notifications']" icon="bell" tone="gold">
                <x-slot:trailing><x-ui.switch :label="$t['reminders']" name="{{ $id }}-a" checked /></x-slot:trailing>
            </x-ui.settings-row>
            <x-ui.settings-row :label="$t['notifications']" icon="bell" class="border-t border-line">
                <x-slot:trailing><x-ui.switch :label="$t['notifications']" name="{{ $id }}-b" /></x-slot:trailing>
            </x-ui.settings-row>
            <x-ui.settings-row :label="$t['me']" :sublabel="$t['home']" icon="user" tone="ind" href="#" class="border-t border-line" />
        </x-ui.card>
    </section>

    <section>
        <h3 class="{{ $h }}">Radio option</h3>
        <fieldset class="flex flex-col gap-2.5">
            <legend class="sr-only">{{ $t['level'] }}</legend>
            <x-ui.radio-option :name="$id.'-q'" value="a" :label="$t['home']" />
            <x-ui.radio-option :name="$id.'-q'" value="b" :label="$t['live']" checked />
            <x-ui.radio-option :name="$id.'-r'" value="c" :label="$t['level']" state="good" :stateLabel="$t['correct']" checked />
            <x-ui.radio-option :name="$id.'-r'" value="d" :label="$t['me']" state="bad" :stateLabel="$t['wrong']" />
        </fieldset>
    </section>

    <section>
        <h3 class="{{ $h }}">Text field</h3>
        <div class="flex flex-col gap-3">
            <x-ui.text-field :id="$id.'-name'" name="name" :label="$t['name']" />
            <x-ui.text-field :id="$id.'-mail'" name="email" type="email" :label="$t['email']" :helper="$t['helper']" value="amina@example.com" />
            <x-ui.text-field :id="$id.'-bad'" name="email2" type="email" :label="$t['email']" :error="$t['error']" value="amina@" />
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">KPI card</h3>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <x-ui.kpi-card :label="$t['students']" value="1,284" :note="$t['week']" delta="+12%" deltaTone="ok" />
            <x-ui.kpi-card :label="$t['avg']" value="78%" delta="-3%" deltaTone="bad" />
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">Streak week</h3>
        <x-ui.card class="!p-4">
            <x-ui.streak-week :label="$t['week']" :days="collect($t['streak'])->map(fn ($d, $i) => ['label' => $d, 'initial' => $t['days'][$i], 'state' => $weekStates[$i], 'text' => $weekTexts[$weekStates[$i]]])->all()" />
        </x-ui.card>
    </section>

    <section>
        <h3 class="{{ $h }}">Path timeline</h3>
        <x-ui.path-timeline :label="$t['unit']" :nowLabel="$t['now']" :nodes="[
            ['title' => $t['home'], 'meta' => $t['complete'], 'state' => 'complete', 'href' => '#'],
            ['title' => $t['live'], 'meta' => $t['step'], 'state' => 'now', 'href' => '#'],
            ['title' => $t['level'], 'meta' => $t['locked'], 'state' => 'locked'],
        ]" />
    </section>

    <section>
        <h3 class="{{ $h }}">Chat bubble</h3>
        <div class="flex flex-col gap-3">
            <x-ui.chat-bubble ai lang="ar" :translation="$t['reply_en']">{{ $ar ? $t['reply'] : 'أهلاً! وش تبي تشرب؟' }}</x-ui.chat-bubble>
            <x-ui.chat-bubble from="out" lang="ar" :translation="$t['mine_en']">أبي قهوة لو سمحت</x-ui.chat-bubble>
            <x-ui.chat-bubble>{{ $t['home'] }}</x-ui.chat-bubble>
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">Podium</h3>
        <x-ui.podium :label="$t['ranks']" :topLabel="$t['top']" :youLabel="$t['you']" :entries="[
            ['name' => 'Bilal H.', 'initials' => 'BH', 'points' => '1,420'],
            ['name' => 'Sara A.', 'initials' => 'SA', 'points' => '1,310'],
            ['name' => 'Amina K.', 'initials' => 'AK', 'points' => '1,240', 'me' => true],
        ]" />
    </section>

    <section>
        <h3 class="{{ $h }}">Top nav</h3>
        <x-ui.card class="!px-4 !py-0">
            <x-ui.top-nav :label="$t['home']" :brand="$ar ? 'لسان' : 'Lisan'" :links="[['label' => $t['home'], 'href' => '#', 'active' => true], ['label' => $t['live'], 'href' => '#'], ['label' => $t['ranks'], 'href' => '#']]">
                <x-ui.button size="sm" href="#">{{ $t['continue'] }}</x-ui.button>
            </x-ui.top-nav>
        </x-ui.card>
    </section>

    <section>
        <h3 class="{{ $h }}">Sidebar</h3>
        <div class="flex flex-col overflow-hidden rounded-[20px] lg:flex-row">
            <x-ui.sidebar :label="$t['home']" :items="[
                ['label' => $t['home'], 'href' => '#', 'icon' => 'grid', 'active' => true],
                ['label' => $t['students'], 'href' => '#', 'icon' => 'group'],
                ['label' => $t['live'], 'href' => '#', 'icon' => 'calendar'],
            ]"><x-logo-star variant="light" class="h-8 w-8" /></x-ui.sidebar>
            <div class="flex-1 bg-sunk p-4 text-[14px] text-ink2">{{ $t['home'] }}</div>
        </div>
    </section>

    <section>
        <h3 class="{{ $h }}">Data table</h3>
        <x-ui.data-table :caption="$t['students']" :columns="[$t['name'], $t['level'], $t['avg'], $t['email']]" :rows="[
            [$ar ? 'أمينة ك.' : 'Amina K.', '4', '78%', 'amina@example.com'],
            ['Bilal H.', '5', '91%', 'bilal@example.com'],
            ['Sara A.', '3', '64%', 'sara@example.com'],
        ]" />
    </section>

    <section>
        <h3 class="{{ $h }}">Bar chart</h3>
        <x-ui.card>
            <x-ui.bar-chart :label="$t['week']" unit="%" :items="collect($t['days'])->map(fn ($d, $i) => ['label' => $d, 'value' => [40, 65, 30, 80, 55, 72, 20][$i]])->all()" />
        </x-ui.card>
    </section>
</div>
