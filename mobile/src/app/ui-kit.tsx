/**
 * Dev-only UI kit (design v2). Shows every component in English (LTR) and Arabic (RTL), light and dark side by side.
 * The dark values are derived and NOT IN DESIGN; this screen exists so they can be reviewed.
 * Open it from Profile in a development build, or with the deep link lisan://ui-kit. It does nothing in production builds.
 * Sample names, numbers and Arabic words come from the design reference; the kit is the only place sample data may appear.
 */
import { Redirect } from 'expo-router';
import { useState } from 'react';
import { ScrollView, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

import type { LeaderboardEntry, Quiz, QuizResult } from '@/api/types';
import { QuizQuestionsView, QuizResultView } from '@/components/QuizViews';
import { RanksBoard } from '@/components/RanksView';
import { DirectionOverrideContext } from '@/i18n';
import { quranFontFamily, radii, ThemeScope, useTheme, type ColorSet } from '@/theme';
import {
  Avatar,
  Button,
  Card,
  ChatBubble,
  Chip,
  HeroPanel,
  Icon,
  IconButton,
  IconTile,
  KpiCard,
  LogoMark,
  Meter,
  PathTimeline,
  Podium,
  ProgressRing,
  RadioOption,
  SegmentedControl,
  SettingsRow,
  SoftCard,
  StreakWeek,
  Switch,
  TabBar,
  Text,
  TextField,
  TopBar,
} from '@/ui';
import { ICONS, type IconName } from '@/ui/icons';

type Lang = 'en' | 'ar';

/** Kit-only sample strings. Arabic words marked (new) are not in the design reference and need native review. */
const S = {
  en: {
    cont: 'Continue', claim: 'Claim 20 points', notNow: 'Not now', home: 'Home', live: 'Live', speak: 'Speak', ranks: 'Ranks', me: 'Me',
    level: 'Level 4', goal: 'Daily goal', path: 'Your path', complete: 'Complete', now: 'Now', locked: 'Locked', today: 'Today', greetings: 'Greetings',
    market: 'At the market', gulf: 'Saudi / Gulf', streak: '12 day streak', points: '1,240 points', grace: 'Grace', top: 'Top', you: 'You',
    correct: 'Correct', missed: 'Incorrect', name: 'Name', nameErr: 'Enter your name', helper: 'As it appears on your ID', step: 'Step 3 of 5',
    msgAi: 'Welcome! What would you like to drink?', msgMe: 'I want a coffee please', ai: 'AI', back: 'Back', search: 'Search', settings: 'Quiet mode',
    settingsSub: 'No confetti, praise or streak reminders', students: 'Active this week',
  },
  ar: {
    // From the design reference (mobile-11): cont, home, live, speak, ranks, me, level, goal, path, complete, now, locked, greetings, market, gulf, step.
    // Wording follows docs/design-v2/ARABIC_GLOSSARY.md (one glossary for both apps). Everything not in the reference is NEW and needs native review (docs/design-v2/ARABIC_REVIEW.md).
    cont: 'تابع', claim: 'احصل على 20 نقطة', notNow: 'ليس الآن', home: 'الرئيسية', live: 'مباشر', speak: 'تحدّث', ranks: 'الترتيب', me: 'أنا',
    level: 'المستوى 4', goal: 'الهدف اليومي', path: 'مسارك', complete: 'مكتمل', now: 'الآن', locked: 'مقفل', today: 'اليوم', greetings: 'التحيات',
    market: 'في السوق', gulf: 'السعودية / الخليج', streak: '12 يومًا متتاليًا', points: '1,240 نقطة', grace: 'يوم سماح', top: 'الأول', you: 'أنت',
    correct: 'صحيح', missed: 'غير صحيح', name: 'الاسم', nameErr: 'أدخل اسمك', helper: 'كما يظهر في هويتك', step: '2 من 5',
    msgAi: 'أهلاً! وش تبي تشرب؟', msgMe: 'أبي قهوة لو سمحت', ai: 'AI', back: 'رجوع', search: 'بحث', settings: 'الوضع الهادئ',
    settingsSub: 'بلا احتفالات أو ثناء أو تذكيرات السلسلة', students: 'نشطون هذا الأسبوع',
  },
} as const;

const DAYS = {
  en: [
    { label: 'Mon', initial: 'M' }, { label: 'Tue', initial: 'T' }, { label: 'Wed', initial: 'W' }, { label: 'Thu', initial: 'T' },
    { label: 'Fri', initial: 'F' }, { label: 'Sat', initial: 'S' }, { label: 'Sun', initial: 'S' },
  ],
  // NEW Arabic (weekday names and initials), needs native review.
  ar: [
    { label: 'الإثنين', initial: 'ن' }, { label: 'الثلاثاء', initial: 'ث' }, { label: 'الأربعاء', initial: 'ر' }, { label: 'الخميس', initial: 'خ' },
    { label: 'الجمعة', initial: 'ج' }, { label: 'السبت', initial: 'س' }, { label: 'الأحد', initial: 'ح' },
  ],
} as const;

const TOKEN_ROWS: (keyof ColorSet)[] = [
  'ink', 'ink2', 'paper', 'card', 'sunk', 'line', 'line2', 'track', 'teal', 'tealD', 'tealT', 'tealT2', 'tealX', 'gold', 'goldD', 'goldT', 'goldX',
  'flame', 'flameT', 'flameX', 'em', 'emD', 'emT', 'emX', 'ind', 'indT', 'indX', 'ok', 'okT', 'bad', 'badT',
];

function Section({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <View style={{ gap: 10 }}>
      <Text variant="cap" tone="muted">
        {title}
      </Text>
      {children}
    </View>
  );
}

function Swatches() {
  const c = useTheme();
  return (
    <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
      {TOKEN_ROWS.map((k) => (
        <View key={k} style={{ width: 96 }}>
          <View style={{ height: 36, borderRadius: 10, backgroundColor: c[k] as string, borderWidth: 1, borderColor: c.line }} />
          <Text variant="sm" weight="medium" style={{ fontSize: 11, lineHeight: 14 }}>
            {k}
          </Text>
          <Text variant="sm" tone="muted" style={{ fontSize: 10, lineHeight: 13 }}>
            {(c[k] as string).toUpperCase()}
          </Text>
        </View>
      ))}
    </View>
  );
}

function Samples({ lang }: { lang: Lang }) {
  const t = S[lang];
  const c = useTheme();
  const [seg, setSeg] = useState('class');
  const [sw, setSw] = useState(true);
  const [opt, setOpt] = useState('b');
  const rtl = lang === 'ar';

  return (
    <View style={{ gap: 22 }}>
      <Section title="Typography">
        <Text variant="display" style={{ fontSize: 40, lineHeight: 42 }}>{t.cont}</Text>
        <Text variant="h1">{t.level}</Text>
        <Text variant="h2">{t.path}</Text>
        <Text variant="h3">{t.market}</Text>
        <Text variant="lead" tone="muted">{t.helper}</Text>
        <Text>{t.settingsSub}</Text>
        <Text variant="sm" tone="muted">{t.step}</Text>
        <Text variant="cap" tone="muted">{t.goal}</Text>
        <Text variant="kpi">{t.points}</Text>
        <Text quran style={{ fontSize: 28, fontFamily: quranFontFamily() }}>مَرْحَبًا</Text>
      </Section>

      <Section title="Buttons">
        <View style={{ gap: 10 }}>
          <Button label={t.cont} press size="lg" iconEnd="chevron" />
          <Button label={t.claim} variant="gold" press icon="star-fill" />
          <Button label={t.cont} variant="em" press />
          <Button label={t.notNow} variant="quiet" press />
          <Button label={t.cont} variant="ind" icon="message" />
          <Button label={t.cont} variant="ink" size="sm" />
          <Button label={t.cont} variant="link" />
          <Button label={t.cont} disabled />
          <Button label={t.cont} loading />
          <View style={{ backgroundColor: c.inkSurface, borderRadius: radii.card, padding: 14 }}>
            <Button label={t.cont} variant="clear" />
          </View>
        </View>
        <View style={{ flexDirection: 'row', gap: 10, alignItems: 'center' }}>
          <IconButton icon="back" label={t.back} />
          <IconButton icon="search" label={t.search} round />
          <IconButton icon="bell" label={t.me} />
        </View>
      </Section>

      <Section title="Chips">
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          <Chip label={t.gulf} />
          <Chip label={t.gulf} tone="teal" />
          <Chip label={t.points} tone="gold" icon="star" />
          <Chip label={t.streak} tone="flame" icon="flame" />
          <Chip label={t.complete} tone="em" />
          <Chip label={t.ai} tone="ind" icon="info" />
          <Chip label={t.correct} tone="ok" icon="check" />
          <Chip label={t.missed} tone="bad" icon="x" />
          <Chip label={t.locked} tone="dim" icon="lock" />
          <Chip label={t.now} tone="on" />
        </View>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          <Chip label={t.ranks} onPress={() => {}} icon="chevron-down" />
          <Chip label={t.live} onPress={() => {}} selected />
        </View>
      </Section>

      <Section title="Meters, rings, avatars, tiles, logo">
        <Meter value={62} />
        <Meter value={40} tone="gold" />
        <Meter value={70} tone="em" />
        <Meter value={55} tone="flame" />
        <View style={{ flexDirection: 'row', gap: 16, alignItems: 'center' }}>
          <ProgressRing value={74}>
            <Text weight="semibold" style={{ fontSize: 20 }}>L4</Text>
          </ProgressRing>
          <ProgressRing value={50} size={56} stroke={6} tone="teal" />
          <Avatar initials="OM" size="s" />
          <Avatar initials="NK" />
          <Avatar initials="AK" size="l" me />
        </View>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, alignItems: 'center' }}>
          <IconTile icon="home" />
          <IconTile icon="star" tone="gold" />
          <IconTile icon="flame" tone="flame" />
          <IconTile icon="book" tone="em" />
          <IconTile icon="message" tone="ind" />
          <IconTile icon="lock" tone="dim" />
          <LogoMark size={40} />
          <LogoMark size={40} variant="em" />
          <LogoMark size={40} variant="gold" />
        </View>
      </Section>

      <Section title="Cards and hero panels">
        <Card>
          <Text weight="semibold">{t.market}</Text>
          <Text variant="sm" tone="muted">{t.step}</Text>
        </Card>
        <SoftCard>
          <Text variant="sm">{t.settingsSub}</Text>
        </SoftCard>
        <HeroPanel>
          <LogoMark size={36} variant="light" />
          <Text variant="h2" tone="onFill" style={{ marginTop: 10 }}>{t.market}</Text>
          <View style={{ marginTop: 10 }}><Meter value={66} tone="dark" /></View>
        </HeroPanel>
        <HeroPanel tone="em"><Text variant="h3" tone="onFill">{t.complete}</Text></HeroPanel>
        <HeroPanel tone="ink"><Text variant="h3" tone="onFill">{t.level}</Text></HeroPanel>
      </Section>

      <Section title="Controls">
        <SegmentedControl
          label={t.ranks}
          value={seg}
          onChange={setSeg}
          options={[
            { value: 'friends', label: t.home },
            { value: 'class', label: t.live },
            { value: 'global', label: t.me },
          ]}
        />
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12 }}>
          <Switch value={sw} onValueChange={setSw} label={t.settings} />
          <Switch value={false} onValueChange={() => {}} label={t.settings} />
        </View>
        <View style={{ gap: 8 }}>
          <RadioOption label={t.greetings} selected={opt === 'a'} onPress={() => setOpt('a')} />
          <RadioOption label={t.market} sublabel={t.step} selected={opt === 'b'} onPress={() => setOpt('b')} />
          <RadioOption label={t.complete} state="good" stateLabel={t.correct} selected />
          <RadioOption label={t.locked} state="bad" stateLabel={t.missed} />
        </View>
        <TextField label={t.name} helper={t.helper} placeholder={t.name} />
        <TextField label={t.name} error={t.nameErr} value="" />
      </Section>

      <Section title="Top bar and settings rows">
        <TopBar title={t.path} onBack={() => {}} backLabel={t.back} trailing={<IconButton icon="bell" label={t.me} />} />
        <Card padding={14}>
          <SettingsRow icon="moon" label={t.settings} sublabel={t.settingsSub} trailing={<Switch value={sw} onValueChange={setSw} label={t.settings} />} />
          <SettingsRow icon="language" tone="gold" label={t.gulf} onPress={() => {}} />
        </Card>
      </Section>

      <Section title="KPI, streak, path">
        <KpiCard label={t.students} value="21 / 24" note={t.complete} noteTone="ok" />
        <Card>
          <StreakWeek
            graceLabel={t.grace}
            todayLabel={t.today}
            days={DAYS[lang].map((d, i) => ({ ...d, state: (['done', 'done', 'done', 'grace', 'done', 'today', 'future'] as const)[i] }))}
          />
        </Card>
        <PathTimeline
          nowLabel={t.now}
          nodes={[
            { key: 'a', title: t.greetings, meta: t.complete, state: 'done' },
            { key: 'b', title: t.market, meta: t.step, state: 'now', onPress: () => {} },
            { key: 'c', title: t.path, meta: t.locked, state: 'locked' },
          ]}
        />
      </Section>

      <Section title="Chat bubbles (AI is always labelled)">
        <ChatBubble side="in" ai arabic={rtl} text={t.msgAi} translation={rtl ? undefined : 'Arabic or Saudi coffee?'} aiLabel={t.ai} />
        <ChatBubble side="out" arabic={rtl} text={t.msgMe} translation={rtl ? undefined : '95% clear'} />
      </Section>

      <Section title="Podium">
        <Podium
          topLabel={t.top}
          youLabel={t.you}
          entries={[
            { rank: 1, initials: 'BH', name: 'Bilal H.' },
            { rank: 2, initials: 'SA', name: 'Sara A.' },
            { rank: 3, initials: 'AK', name: 'Amina K.', me: true },
          ]}
        />
      </Section>

      <Section title="Tab bar">
        <View style={{ borderRadius: 16, borderWidth: 1, borderColor: c.line, marginTop: 32 }}>
          <TabBar
            activeKey="home"
            onPress={() => {}}
            items={[
              { key: 'home', label: t.home, icon: 'home' },
              { key: 'live', label: t.live, icon: 'video' },
              { key: 'speak', label: t.speak, icon: 'mic', mic: true },
              { key: 'ranks', label: t.ranks, icon: 'trophy' },
              { key: 'me', label: t.me, icon: 'user', badge: 3 },
            ]}
          />
        </View>
      </Section>
    </View>
  );
}

function Icons() {
  const c = useTheme();
  const names = Object.keys(ICONS) as IconName[];
  return (
    <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6 }}>
      {names.map((n) => (
        <View key={n} style={{ width: 72, alignItems: 'center', gap: 4, paddingVertical: 6 }}>
          <Icon name={n} size={24} color={c.ink} />
          <Text variant="sm" tone="muted" style={{ fontSize: 10, lineHeight: 12 }} numberOfLines={1}>
            {n}
          </Text>
        </View>
      ))}
    </View>
  );
}

/* Fixtures for the screen previews below: sample data lives only in this kit file. */
const FIX_QUIZ: Quiz = {
  id: 1,
  title: 'At the market',
  pass_percent: 70,
  points_reward: 40,
  best_score_percent: null,
  passed: false,
  questions: [
    { id: 1, prompt: 'How do you ask the price?', options: [{ index: 0, text: 'بكم؟' }, { index: 1, text: 'وين؟' }, { index: 2, text: 'ليش؟' }] },
    { id: 2, prompt: 'Which means "too expensive"?', options: [{ index: 0, text: 'غالي' }, { index: 1, text: 'رخيص' }] },
    { id: 3, prompt: 'Say "a little less"', options: [{ index: 0, text: 'أكثر شوي' }, { index: 1, text: 'أقل شوي' }] },
    { id: 4, prompt: 'Fourth question', options: [{ index: 0, text: 'A' }, { index: 1, text: 'B' }] },
  ],
};
const FIX_ANSWERS = { 1: 0, 2: 1 };
const FIX_RESULT: QuizResult = {
  score_percent: 75,
  passed: true,
  pass_percent: 70,
  points_awarded: 40,
  results: [
    { question_id: 1, chosen_index: 0, correct_index: 0, is_correct: true, explanation: null },
    { question_id: 2, chosen_index: 1, correct_index: 0, is_correct: false, explanation: null },
    { question_id: 3, chosen_index: 1, correct_index: 1, is_correct: true, explanation: null },
    { question_id: 4, chosen_index: 0, correct_index: 0, is_correct: true, explanation: null },
  ],
  gamification: { points: 1240, level: 4, level_progress_percent: 74, points_to_next_level: 160, current_streak: 12, longest_streak: 12 },
};
const FIX_BOARD: LeaderboardEntry[] = [
  { rank: 1, name: 'Bilal H.', points: 1320, level: 5, is_me: false },
  { rank: 2, name: 'Sara A.', points: 1260, level: 4, is_me: false },
  { rank: 3, name: 'Amina K.', points: 1240, level: 4, is_me: true },
  { rank: 4, name: 'Omar M.', points: 1190, level: 4, is_me: false },
  { rank: 5, name: 'Noor K.', points: 1040, level: 3, is_me: false },
  { rank: 6, name: 'Yusuf R.', points: 985, level: 3, is_me: false },
];

function ScreenPreviews() {
  return (
    <View style={{ gap: 24 }}>
      <Text variant="cap" tone="muted">Quiz questions (one answered, fixture)</Text>
      <QuizQuestionsView quiz={{ ...FIX_QUIZ, questions: FIX_QUIZ.questions.slice(0, 2) }} answers={FIX_ANSWERS} onAnswer={() => {}} />
      <Text variant="cap" tone="muted">Quiz result (fixture: 3 right, 1 wrong)</Text>
      <QuizResultView quiz={FIX_QUIZ} result={FIX_RESULT} onContinue={() => {}} onRetry={() => {}} />
      <Text variant="cap" tone="muted">Ranks (fixture)</Text>
      <RanksBoard entries={FIX_BOARD} />
    </View>
  );
}

function Panel({ mode }: { mode: 'light' | 'dark' }) {
  return (
    <ThemeScope mode={mode}>
      <PanelBody mode={mode} />
    </ThemeScope>
  );
}

function PanelBody({ mode }: { mode: 'light' | 'dark' }) {
  const c = useTheme();
  return (
    <View style={{ width: 420, backgroundColor: c.paper, borderRadius: 24, borderWidth: 1, borderColor: c.line, padding: 20, gap: 28 }}>
      <View style={{ gap: 4 }}>
        <Text variant="h1">{mode === 'light' ? 'Light' : 'Dark'}</Text>
        {mode === 'dark' ? (
          <Chip label="NOT IN DESIGN: derived values, for review" tone="gold" icon="info" />
        ) : (
          <Text variant="sm" tone="muted">Values from lisan2.css</Text>
        )}
      </View>
      <Section title="Screen previews (fixture data)"><ScreenPreviews /></Section>
      <Section title="Colour tokens"><Swatches /></Section>
      <Section title="English (LTR)">
        <DirectionOverrideContext.Provider value="ltr">
          <View style={{ direction: 'ltr' }}><Samples lang="en" /></View>
        </DirectionOverrideContext.Provider>
      </Section>
      <Section title="Arabic (RTL)">
        <DirectionOverrideContext.Provider value="rtl">
          <View style={{ direction: 'rtl' }}><Samples lang="ar" /></View>
        </DirectionOverrideContext.Provider>
      </Section>
      <Section title="Icons (61)"><Icons /></Section>
    </View>
  );
}

export default function UiKitScreen() {
  const insets = useSafeAreaInsets();
  if (!__DEV__) return <Redirect href="/" />;
  return (
    <ScrollView contentContainerStyle={{ padding: 16, paddingTop: insets.top + 12, paddingBottom: insets.bottom + 24, gap: 16 }}>
      <Text variant="h2">UI kit (design v2)</Text>
      <Text variant="sm" tone="muted">Light and dark side by side: swipe sideways on a phone. Dark values are not in the design.</Text>
      <ScrollView horizontal showsHorizontalScrollIndicator contentContainerStyle={{ gap: 16, alignItems: 'flex-start' }}>
        <Panel mode="light" />
        <Panel mode="dark" />
      </ScrollView>
    </ScrollView>
  );
}
