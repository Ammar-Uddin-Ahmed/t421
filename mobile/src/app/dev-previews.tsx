/**
 * Dev-only previews of the course, checkout, payment, chat and live screens, built from FIXTURE data kept in this file only
 * (sample names and numbers are allowed here). Not linked from anywhere; open /dev-previews in a development build.
 * The language and theme follow the app settings (the screenshot tool sets them); the direction follows the language.
 */
import { Redirect } from 'expo-router';
import { useState } from 'react';
import { ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import type { Cohort, Course, DailyGoal, LiveSession, Order, Payment, Phrase, TeacherPreference, Track, WeekDay } from '@/api/types';
import { MethodList, METHODS, OrderSummary } from '@/components/CheckoutParts';
import { AiBanner, AiMessageList, ReplyChips, ReplyInput, type AiMessage } from '@/components/AiTutorParts';
import { Bubble, type UiMessage } from '@/components/ChatParts';
import { DailyGoalCard, StreakCard } from '@/components/GoalStreak';
import { CourseCard } from '@/components/CourseCard';
import { ExpertCard, ExpertFilters, NO_FILTERS, type ExpertFilterState } from '@/components/ExpertParts';
import { KidsHome } from '@/components/KidsParts';
import { PaymentResultView, type PaymentPhase } from '@/components/PaymentParts';
import { PhraseCard, type AccentOption } from '@/components/PhraseParts';
import { GoalRow, GraceRow, Group, QuietRow, TeacherPrefRow } from '@/components/SettingsRows';
import { SessionCard } from '@/components/SessionCard';
import { DirectionOverrideContext } from '@/i18n';
import { ThemeScope, useTheme } from '@/theme';
import { Button, Text } from '@/ui';

const asTrack = (code: 'pro' | 'quran', name: string) => ({ id: code === 'pro' ? 1 : 2, code, slug: code, name, name_en: name, name_ar: name }) as unknown as Track;

const cohort = (over: Partial<Cohort> = {}): Cohort => ({
  id: 1,
  name: 'Evening cohort',
  starts_on: '2027-01-10',
  ends_on: null,
  weekly_day: 1,
  weekly_day_name: 'Monday',
  weekly_time: '19:00',
  timezone: 'Asia/Riyadh',
  schedule_label: 'Mondays 19:00',
  session_minutes: 60,
  capacity: 20,
  seats_left: 7,
  status: 'open',
  is_enrollable: true,
  ...over,
});

const course = (over: Partial<Course>): Course => ({
  id: 1,
  slug: 'sample',
  title: 'Sample course',
  title_en: 'Sample course',
  title_ar: 'دورة تجريبية',
  summary: 'A short fixture summary of what the course covers.',
  level: 'beginner',
  level_label: 'Beginner',
  audience: null,
  duration_weeks: 8,
  price: '1200',
  vat_amount: '180',
  price_with_vat: '1380',
  currency: 'SAR',
  cover_image: null,
  lessons_count: 12,
  track: asTrack('pro', 'Lisan Pro'),
  next_cohort: cohort(),
  ...over,
});

const COURSES: { course: Course; enrolled?: boolean }[] = [
  { course: course({ id: 1, title: 'Business Arabic Foundations', title_en: 'Business Arabic Foundations', title_ar: 'أساسيات العربية للأعمال' }) },
  {
    course: course({
      id: 2,
      title: 'Quranic Vocabulary',
      title_en: 'Quranic Vocabulary',
      title_ar: 'مفردات قرآنية',
      level: 'intermediate',
      level_label: 'Intermediate',
      price_with_vat: '690',
      track: asTrack('quran', 'Lisan Quran'),
      next_cohort: null,
    }),
  },
  { course: course({ id: 3, title: 'Gulf Workplace Communication', title_en: 'Gulf Workplace Communication', title_ar: 'التواصل في بيئة العمل', level: 'advanced', level_label: 'Advanced' }), enrolled: true },
];

const ORDER: Order = {
  number: 'LSN-2027-0042',
  status: 'pending',
  status_label: 'Pending',
  subtotal: '1200.00',
  vat_rate: '15',
  vat_amount: '180.00',
  total: '1380.00',
  refunded_amount: '0',
  currency: 'SAR',
  paid_at: null,
  created_at: null,
};

const PAYMENT: Payment = {
  id: 1,
  order_number: ORDER.number,
  gateway: 'test',
  method: 'visa',
  amount: '1380.00',
  currency: 'SAR',
  status: 'captured',
  checkout_url: null,
  card_brand: 'visa',
  card_last4: '4242',
  failure_reason: null,
  paid_at: null,
};

const NOW = Date.now();
const iso = (offsetMin: number) => new Date(NOW + offsetMin * 60_000).toISOString();
const session = (id: number, title: string, startMin: number, over: Partial<LiveSession> = {}): LiveSession => ({
  id,
  title,
  agenda: null,
  starts_at: iso(startMin),
  ends_at: iso(startMin + 60),
  duration_minutes: 60,
  provider: 'jitsi',
  status: 'scheduled',
  is_live: false,
  is_joinable: false,
  recording_url: null,
  tutor: { id: 1, name: 'Sample Tutor', initials: 'ST' },
  cohort: { id: 1, name: 'Evening cohort', course_title: 'Business Arabic Foundations', track_code: 'pro' },
  ...over,
});

const SESSIONS: { label: string; s: LiveSession }[] = [
  { label: 'Live now', s: session(1, 'Week 4 live class', -20, { status: 'live', is_live: true, is_joinable: true }) },
  { label: 'Starts in (join opens soon)', s: session(2, 'Week 5 live class', 60 * 50) },
  { label: 'Join opens within 10 minutes', s: session(3, 'Week 6 live class', 8, { cohort: { id: 2, name: 'Quran cohort', course_title: 'Quranic Vocabulary', track_code: 'quran' } }) },
  { label: 'Ended', s: session(4, 'Week 3 live class', -60 * 24 * 3, { status: 'ended' }) },
  { label: 'Ended with recording', s: session(5, 'Week 2 live class', -60 * 24 * 10, { status: 'ended', recording_url: 'https://example.test/recording' }) },
];

const user = (id: number, name: string, role: string) => ({ id, name, role });
const msg = (id: number, body: string, mine: boolean, who: ReturnType<typeof user>, over: Partial<UiMessage> = {}): UiMessage => ({
  id,
  conversation_id: 1,
  body,
  created_at: iso(-60 + id),
  is_mine: mine,
  user: who,
  ...over,
});
const TUTOR = user(2, 'Omar Al-Harbi', 'tutor');
const ME = user(1, 'Sarah M.', 'student');
const PEER = user(3, 'Layla K.', 'student');
const MESSAGES: { m: UiMessage; showName: boolean }[] = [
  { m: msg(1, 'Welcome everyone. Please read the lesson before Monday.', false, TUTOR), showName: true },
  { m: msg(2, 'Thank you. Will the recording be shared?', true, ME), showName: false },
  { m: msg(3, 'Yes, after each class.', false, TUTOR), showName: true },
  { m: msg(4, 'I have a question about lesson 2.', false, PEER), showName: true },
  { m: msg(5, 'This one did not send.', true, ME, { failed: true }), showName: false },
  { m: msg(6, 'Sending…', true, ME, { pending: true }), showName: false },
];

const PHASES: { phase: PaymentPhase; payment: Payment | null }[] = [
  { phase: 'checking', payment: null },
  { phase: 'success', payment: PAYMENT },
  { phase: 'failed', payment: { ...PAYMENT, status: 'failed', failure_reason: 'Card declined by the bank' } },
  { phase: 'pending', payment: { ...PAYMENT, status: 'pending' } },
];

/** Fixture conversation for the AI tutor layout (text from the design reference). The shipped screen has no sample conversation. */
const AI_MESSAGES: AiMessage[] = [
  { id: 1, from: 'ai', text: 'أهلاً! وش تبي تشرب؟', translation: 'Welcome! What would you like to drink?' },
  { id: 2, from: 'me', text: 'أبي قهوة لو سمحت', translation: 'I want a coffee please', clarity: 95 },
  { id: 3, from: 'ai', text: 'عربية ولا سعودية؟', translation: 'Arabic or Saudi coffee?' },
];

/** Fixture phrase for the speaking lesson layout (Gulf variant). The shipped screen has no sample phrases. */
const PHRASE: Phrase = {
  id: 1,
  meaning: 'How much is this?',
  text_ar: 'بكم هذا؟',
  transliteration: 'bikam haatha?',
  audio_url: null,
  tip: 'In Gulf Arabic you can use كم alone for the price.',
  accent_used: 'saudi-gulf',
  reviewer: { name: 'Layla K.', credential: 'native Gulf speaker', reviewed_at: '2026-11-20T09:00:00Z' },
  words: [
    { position: 1, text_ar: 'بكم', gloss: 'how much' },
    { position: 2, text_ar: 'هذا', gloss: 'this (masculine)' },
  ],
};
const ACCENTS: AccentOption[] = [
  { code: 'saudi-gulf', label: 'Gulf' },
  { code: 'egyptian', label: 'Egyptian' },
  { code: 'levantine', label: 'Levantine' },
  ...['Iraqi', 'Moroccan', 'Sudanese', 'Yemeni', 'Jordanian', 'Tunisian'].map((label) => ({ code: label.toLowerCase(), label })),
];

const day = (date: string, state: WeekDay['state']): WeekDay => ({ date, state });
/** Monday to Sunday: done, grace, missed (quiet), done, done, today, future. */
const WEEK_MIXED: WeekDay[] = [day('2026-11-30', 'done'), day('2026-12-01', 'grace'), day('2026-12-02', 'missed'), day('2026-12-03', 'done'), day('2026-12-04', 'done'), day('2026-12-05', 'today'), day('2026-12-06', 'future')];
const WEEK_NEW: WeekDay[] = [day('2026-11-30', 'missed'), day('2026-12-01', 'missed'), day('2026-12-02', 'missed'), day('2026-12-03', 'missed'), day('2026-12-04', 'missed'), day('2026-12-05', 'today'), day('2026-12-06', 'future')];
const goal = (done: number, target: number): DailyGoal => ({ target, done, remaining: Math.max(0, target - done), date: '2026-12-05' });

/** Fixture panel: a theme and a direction, like the UI kit screen. */
function Panel({ mode, dir, children }: { mode: 'light' | 'dark'; dir: 'ltr' | 'rtl'; children: React.ReactNode }) {
  return (
    <ThemeScope mode={mode}>
      <PanelBody dir={dir}>{children}</PanelBody>
    </ThemeScope>
  );
}
function PanelBody({ dir, children }: { dir: 'ltr' | 'rtl'; children: React.ReactNode }) {
  const c = useTheme();
  return (
    <DirectionOverrideContext.Provider value={dir}>
      <View style={{ direction: dir, backgroundColor: c.paper, borderRadius: 20, borderWidth: 1, borderColor: c.line, padding: 16, gap: 12 }}>{children}</View>
    </DirectionOverrideContext.Provider>
  );
}

function HomeGoalFixtures({ quiet }: { quiet: boolean }) {
  return (
    <>
      <Text variant="cap" tone="muted">
        {quiet ? 'QUIET MODE ON: ring only, no streak, no praise' : 'QUIET MODE OFF'}
      </Text>
      <DailyGoalCard goal={goal(0, 3)} quiet={quiet} />
      <DailyGoalCard goal={goal(2, 3)} quiet={quiet} />
      <DailyGoalCard goal={goal(3, 3)} quiet={quiet} />
      {quiet ? null : (
        <>
          <StreakCard week={WEEK_MIXED} streak={12} />
          <StreakCard week={WEEK_NEW} streak={0} />
        </>
      )}
    </>
  );
}

function MeRowsFixtures() {
  const [quiet, setQuiet] = useState(false);
  const [grace, setGrace] = useState(true);
  const [target, setTarget] = useState(3);
  const [pref, setPref] = useState<TeacherPreference>('women');
  return (
    <>
      <Group>
        <GoalRow value={target} onChange={setTarget} />
        <QuietRow value={quiet} onChange={setQuiet} />
        <GraceRow value={grace} onChange={setGrace} />
      </Group>
      <Group>
        <TeacherPrefRow value={pref} onChange={setPref} />
      </Group>
      <Group>
        <GoalRow value={1} onChange={() => {}} disabled />
        <QuietRow value onChange={() => {}} disabled />
      </Group>
    </>
  );
}

function Section({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <View style={{ gap: 12 }}>
      <Text variant="cap" tone="muted">
        {title}
      </Text>
      {children}
    </View>
  );
}

export default function DevPreviews() {
  const insets = useSafeAreaInsets();
  const c = useTheme();
  const [method, setMethod] = useState<'mada' | 'visa' | 'mastercard' | 'applepay'>('mada');
  const [filters, setFilters] = useState<ExpertFilterState>(NO_FILTERS);
  const [slot, setSlot] = useState('Thu 7:00 PM');
  if (!__DEV__) return <Redirect href="/" />;
  const noop = () => {};
  return (
    <ScrollView style={{ backgroundColor: c.paper }} contentContainerStyle={{ padding: 20, paddingTop: insets.top + 16, paddingBottom: insets.bottom + 40, gap: 36 }}>
      <Text variant="h1">Dev previews (fixtures)</Text>

      <Section title="COURSE LIST: pro, quran, enrolled">
        <View style={{ gap: 16 }}>
          {COURSES.map((x) => (
            <CourseCard key={x.course.id} course={x.course} enrolled={x.enrolled} onPress={noop} />
          ))}
        </View>
      </Section>

      <Section title="CHECKOUT: summary, methods, pay">
        <OrderSummary order={ORDER} title="Business Arabic Foundations" trackCode="pro" cohort={cohort()} />
        <MethodList methods={METHODS} value={method} onChange={setMethod} />
        <Button label="Pay SAR 1,380.00" icon="lock" size="lg" press full onPress={noop} />
      </Section>

      <Section title="PAYMENT RESULT: checking, success, failed, pending">
        {PHASES.map((p) => (
          <View key={p.phase} style={{ height: 640, borderWidth: 1, borderColor: c.line, borderRadius: 20, overflow: 'hidden' }}>
            <PaymentResultView phase={p.phase} order={{ ...ORDER, course: COURSES[0].course }} payment={p.payment} onGoToCourse={noop} onRetry={noop} onCheckAgain={noop} onHome={noop} />
          </View>
        ))}
      </Section>

      <Section title="CONVERSATION: human messages, failed-send retry">
        <View style={{ gap: 8 }}>
          {MESSAGES.map((x) => (
            <Bubble key={x.m.id} message={x.m} showName={x.showName} onRetry={noop} />
          ))}
        </View>
      </Section>

      <Section title="LIVE: live now, starts in, opens soon, ended, recording">
        <View style={{ gap: 16 }}>
          {SESSIONS.map((x) => (
            <View key={x.s.id} style={{ gap: 6 }}>
              <Text variant="sm" tone="muted">
                {x.label}
              </Text>
              <SessionCard session={x.s} now={NOW} onJoin={noop} onRecording={noop} />
            </View>
          ))}
        </View>
      </Section>

      <Section title="AI TUTOR (flag ai_tutor): banner, bubbles with AI avatar, chips, input. Fixture conversation">
        <View style={{ gap: 14 }}>
          <AiBanner note="Scenario reviewed by Layla K." />
          <AiMessageList messages={AI_MESSAGES} />
          <ReplyChips suggestions={['سعودية، شكراً']} onSuggestion={noop} onHint={noop} onSlower={noop} />
          <ReplyInput onMic={noop} />
        </View>
      </Section>

      <Section title="EXPERTS (flag expert_booking): filters and expert cards. Fixture experts, prices and times">
        <ExpertFilters value={filters} onChange={setFilters} accents={['Saudi / Gulf', 'Egyptian']} />
        <ExpertCard
          initials="LK"
          name="Layla K."
          bio="Native Gulf speaker · Riyadh"
          rating={4.9}
          ratingCount={212}
          gender="women"
          languages="English, Arabic"
          slots={['Thu 7:00 PM', 'Fri 4:30 PM', 'Sat 10:00 AM']}
          selectedSlot={slot}
          onSlot={setSlot}
          priceLabel="$14"
          priceUnit="30 min"
          onBook={noop}
        />
        <ExpertCard initials="FA" name="Faisal A." bio="Native Gulf speaker · Jeddah" rating={4.8} ratingCount={167} gender="men" languages="Small groups" priceLabel="$9" priceUnit="30 min group" onSeeTimes={noop} />
      </Section>

      <Section title="KIDS (flag kids_mode): kid home with a fixture adventure. Team up stays disabled">
        <View style={{ backgroundColor: c.kidsGround, borderRadius: 28, padding: 20 }}>
          <KidsHome name="Zaid" points={840} adventure={{ title: 'Fruit Island', arabic: 'تفاح', stars: 2 }} onPlay={noop} onMatch={noop} onSay={noop} onParent={noop} />
        </View>
      </Section>

      <Section title="HOME daily goal and streak week (G2/G3): 0, 2 and 3 of 3; done, grace, missed, today, future; light LTR">
        <Panel mode="light" dir="ltr"><HomeGoalFixtures quiet={false} /></Panel>
      </Section>
      <Section title="HOME with quiet mode ON: goal ring only (no streak, no goal-reached wording); light LTR">
        <Panel mode="light" dir="ltr"><HomeGoalFixtures quiet /></Panel>
      </Section>
      <Section title="HOME daily goal and streak week: dark RTL">
        <Panel mode="dark" dir="rtl"><HomeGoalFixtures quiet={false} /></Panel>
      </Section>
      <Section title="ME rows: Calm and privacy, Live sessions, disabled while saving (light LTR, then dark RTL)">
        <Panel mode="light" dir="ltr"><MeRowsFixtures /></Panel>
        <Panel mode="dark" dir="rtl"><MeRowsFixtures /></Panel>
      </Section>

      <Section title="SPEAKING LESSON (design mobile-03): tip shown, no audio yet. Fixture phrase">
        <PhraseCard phrase={PHRASE} accents={ACCENTS} activeAccent="saudi-gulf" onAccent={noop} step={{ current: 2, total: 5 }} onNext={noop} onClose={noop} onSkipTips={noop} />
      </Section>

      <Section title="SPEAKING LESSON: word by word open, tips skipped, audio url present (still disabled), last step">
        <PhraseCard
          phrase={{ ...PHRASE, audio_url: 'https://example.test/audio.mp3' }}
          accents={ACCENTS.slice(0, 3)}
          activeAccent="egyptian"
          onAccent={noop}
          step={{ current: 5, total: 5 }}
          onNext={noop}
          tipsHidden
          wordsDefaultOpen
        />
      </Section>
    </ScrollView>
  );
}
