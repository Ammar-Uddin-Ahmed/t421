import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { useDialects } from '@/api/hooks';
import type { LearnerType, TrackCode } from '@/api/types';
import { setLanguage, useDirection, type Language } from '@/i18n';
import { useTopInset } from '@/hooks/useTopInset';
import { accentPref } from '@/lib/accentPref';
import { useFeature } from '@/lib/useFeature';
import { useLanguageChoices } from '@/lib/useLanguageChoices';
import { prefsStorage } from '@/lib/storage';
import { LOCKED_TRACK } from '@/lib/variant';
import { getAppProfile, onDark, useRiwaq, useTheme } from '@/theme';
import { ArchFrame, TwoToneHeading } from '@/components/Riwaq';
import { Button, Chip, HeroPanel, Icon, IconButton, LogoMark, Meter, RadioOption, Text } from '@/ui';

const TOTAL = 4;
const ACCENTS_SHOWN = 5;

export default function Welcome() {
  const parentSignUp = useFeature('parent_registration');
  const languages = useLanguageChoices();
  const c = useTheme();
  const r = useRiwaq();
  const topInset = useTopInset();
  const { t } = useTranslation();
  const { lang } = useDirection();
  const dialects = useDialects();
  const [step, setStep] = useState(0);
  const [track, setTrack] = useState<TrackCode | null>(LOCKED_TRACK);
  const [learner, setLearner] = useState<LearnerType | null>(null);
  const [accent, setAccent] = useState<number | null>(null);
  const [allAccents, setAllAccents] = useState(false);
  const [switching, setSwitching] = useState<Language | null>(null);

  // Resume after the reload triggered by a language switch.
  useEffect(() => {
    prefsStorage.get().then((p) => {
      if (p.onboardingStep) setStep(Math.min(p.onboardingStep, TOTAL - 1));
      if (p.track) setTrack(p.track);
      if (p.learnerType) setLearner(p.learnerType);
    });
    accentPref.get().then(setAccent);
    if (LOCKED_TRACK) void prefsStorage.merge({ track: LOCKED_TRACK });
  }, []);

  // A single-track app skips the track step.
  const goTo = (target: number, from = step) => {
    const next = LOCKED_TRACK && target === 1 ? (from < 1 ? 2 : 0) : target;
    setStep(next);
    void prefsStorage.merge({ onboardingStep: next });
  };

  const chooseLanguage = async (next: Language) => {
    if (next === lang) return;
    setSwitching(next);
    await prefsStorage.merge({ onboardingStep: 0 });
    await setLanguage(next); // may reload the app to flip RTL
    setSwitching(null);
  };

  const chooseTrack = (code: TrackCode) => {
    setTrack(code);
    void prefsStorage.merge({ track: code });
  };

  const chooseLearner = (type: Exclude<LearnerType, 'child'>) => {
    setLearner(type);
    void prefsStorage.merge({ learnerType: type });
  };

  const chooseAccent = (id: number) => {
    setAccent(id);
    void accentPref.set(id);
  };

  const list = dialects.data ?? [];
  const shown = allAccents ? list : list.slice(0, ACCENTS_SHOWN);

  return (
    <SafeAreaView edges={['bottom', 'left', 'right']} style={{ flex: 1, backgroundColor: c.paper }}>
      <View style={{ height: topInset }} />
      <View style={{ paddingHorizontal: 20, paddingTop: 12, flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 56 }}>
        {step > 0 ? <IconButton icon="back" label={t('common.back')} onPress={() => goTo(step - 1)} /> : <LogoMark size={40} variant={r.calm ? 'em' : 'teal'} />}
        <View style={{ flex: 1 }}>
          <Meter value={((step + 1) / TOTAL) * 100} tone="gold" label={t('onboarding.step', { current: step + 1, total: TOTAL })} />
        </View>
        <Text variant="sm" tone="muted" style={{ fontVariant: ['tabular-nums'] }}>
          {t('onboarding.step', { current: step + 1, total: TOTAL })}
        </Text>
      </View>

      <ScrollView contentContainerStyle={{ padding: 20, gap: 16, paddingBottom: 24 }}>
        {step === 0 ? (
          <>
            {r.calm ? (
              // Lisan Quran: calm, centred arch with the app name, a two-tone heading and the parent route up front.
              <View style={{ alignItems: 'center', gap: 16 }}>
                <ArchFrame width={180} height={216}>
                  <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', gap: 10, paddingTop: 28, paddingHorizontal: 18 }}>
                    <LogoMark size={48} variant="light" />
                    <Text weight="semibold" align="center" color={c.onBrand} style={{ fontSize: 19, lineHeight: 26 }}>
                      {t('tracks.quran')}
                    </Text>
                    <View style={{ width: 40, height: 1, backgroundColor: r.goldTo }} />
                    <Text variant="sm" align="center" color={onDark.soft}>
                      {t('riwaq.quranArchLine')}
                    </Text>
                  </View>
                </ArchFrame>
                <TwoToneHeading title={t('riwaq.quranHeroTitle')} highlight={t('riwaq.quranHeroHighlight')} lead={t('onboarding.welcomeBody')} size="h1" center />
                {parentSignUp ? <Button label={t('riwaq.forParents')} icon="group" variant="quiet" onPress={() => router.push('/register-parent')} /> : null}
              </View>
            ) : (
              // Lisan Pro: the deep ink hero with a white headline and a gold second line.
              <HeroPanel padding={22} style={{ gap: 12 }}>
                <TwoToneHeading eyebrow={getAppProfile().name} title={t('riwaq.proHeroTitle')} highlight={t('riwaq.proHeroHighlight')} lead={t('onboarding.welcomeBody')} size="h1" onDark stacked />
                <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
                  <Chip tone="dark" icon="briefcase" label={t('riwaq.builtForOffice')} />
                  <Chip tone="dark" icon="video" label={t('riwaq.weeklyLive')} />
                </View>
              </HeroPanel>
            )}
            <StepTitle title={t('onboarding.chooseLanguage')} hint={t('onboarding.languageHint')} />
            <View role="radiogroup" style={{ gap: 8 }}>
              {languages.map(({ code, label, draft }) => (
                <RadioOption
                  key={code}
                  selected={lang === code}
                  label={draft ? `${label} · ${t('language.draft')}` : label}
                  sublabel={switching === code ? t('common.loading') : { en: 'Left-to-right', ar: 'من اليمين إلى اليسار', ur: 'دائیں سے بائیں' }[code]}
                  onPress={() => chooseLanguage(code)}
                />
              ))}
            </View>
            {lang === 'ur' ? (
              <Text variant="sm" tone="muted" testID="language-draft-note">
                {t('language.draftNote')}
              </Text>
            ) : null}
          </>
        ) : null}

        {step === 1 ? (
          <>
            <StepTitle title={t('onboarding.chooseTrack')} hint={t('onboarding.chooseTrackHint')} />
            <View role="radiogroup" style={{ gap: 12 }}>
              <TrackCard code="pro" selected={track === 'pro'} onPress={() => chooseTrack('pro')} />
              <TrackCard code="quran" selected={track === 'quran'} onPress={() => chooseTrack('quran')} />
            </View>
          </>
        ) : null}

        {step === 2 ? (
          <>
            <StepTitle title={t('onboarding.learnerType')} hint={t('onboarding.learnerTypeHint')} />
            <View role="radiogroup" style={{ gap: 8 }}>
              {/* D-5: "child" is never self-selected; children come through the parent route. */}
              {(['professional', 'general'] as const).map((type) => (
                <RadioOption key={type} selected={learner === type} label={t(`learnerTypes.${type}`)} sublabel={t(`learnerTypes.${type}Body`)} onPress={() => chooseLearner(type)} />
              ))}
            </View>
          </>
        ) : null}

        {step === 3 ? (
          <>
            <StepTitle title={t('onboarding.chooseAccent')} hint={t('onboarding.chooseAccentHint')} />
            <View role="radiogroup" style={{ gap: 8 }}>
              {shown.map((d) => (
                <RadioOption key={d.id} selected={accent === d.id} label={d.name} sublabel={d.region ?? undefined} onPress={() => chooseAccent(d.id)} />
              ))}
              {!allAccents && list.length > ACCENTS_SHOWN ? (
                <Pressable
                  role="button"
                  onPress={() => setAllAccents(true)}
                  style={{ minHeight: 52, borderRadius: 16, backgroundColor: c.card, borderWidth: 1.5, borderColor: c.line, flexDirection: 'row', alignItems: 'center', gap: 4, paddingHorizontal: 14 }}>
                  <View style={{ flex: 1 }}>
                    <Text variant="sm" weight="medium">
                      {t('onboarding.otherAccents')}
                    </Text>
                  </View>
                  <Text variant="sm" weight="semibold" tone="teal">
                    {t('onboarding.seeAllAccents', { count: list.length })}
                  </Text>
                  <Icon name="chevron" size={18} color={c.tealX} />
                </Pressable>
              ) : null}
            </View>
          </>
        ) : null}
      </ScrollView>

      <View style={{ padding: 20, gap: 8, borderTopWidth: 1, borderTopColor: c.line, backgroundColor: c.card, boxShadow: r.lift }}>
        {step < TOTAL - 1 ? (
          <Button label={t('common.continue')} iconEnd="chevron" variant="gold" size="lg" press full disabled={(step === 1 && !track) || (step === 2 && !learner)} onPress={() => goTo(step + 1)} />
        ) : (
          <Button label={t('onboarding.getStarted')} variant="gold" size="lg" press full disabled={!learner} onPress={() => router.push('/register')} />
        )}
        <Button label={t('onboarding.haveAccount')} variant="link" full onPress={() => router.push('/login')} />
      </View>
    </SafeAreaView>
  );
}

function StepTitle({ title, hint }: { title: string; hint: string }) {
  const { t } = useTranslation();
  return <TwoToneHeading eyebrow={t('riwaq.setupEyebrow')} title={title} lead={hint} size="h1" />;
}

function TrackCard({ code, selected, onPress }: { code: TrackCode; selected: boolean; onPress: () => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  const quran = code === 'quran';
  return (
    <Pressable role="radio" aria-checked={selected} accessibilityLabel={t(`tracks.${code}`)} onPress={onPress}>
      <HeroPanel tone={quran ? 'em' : 'teal'} padding={20} style={{ minHeight: 150, gap: 6, borderWidth: 3, borderColor: selected ? c.gold : 'transparent' }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
          <Chip tone="dark" label={t(`tracks.${code}`)} />
          {selected ? <Icon name="check" size={22} color={c.onBrand} /> : null}
        </View>
        <Text variant="h3" tone="onFill" style={{ marginTop: 'auto' }}>
          {t(`tracks.${code}Tagline`)}
        </Text>
        <Text variant="sm" color={onDark.soft}>
          {t(`tracks.${code}Body`)}
        </Text>
      </HeroPanel>
    </Pressable>
  );
}
