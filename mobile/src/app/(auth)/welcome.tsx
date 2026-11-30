import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import type { LearnerType, TrackCode } from '@/api/types';
import { Wordmark } from '@/components/BrandMark';
import { Button } from '@/components/Button';
import { Icon, type IconName } from '@/components/Icon';
import { Text } from '@/components/Text';
import { setLanguage, useDirection, type Language } from '@/i18n';
import { prefsStorage } from '@/lib/storage';
import { colors, radius, shadow, space, tracks } from '@/theme';

const TOTAL = 3;

export default function Welcome() {
  const { t } = useTranslation();
  const { lang } = useDirection();
  const [step, setStep] = useState(0);
  const [track, setTrack] = useState<TrackCode | null>(null);
  const [learner, setLearner] = useState<LearnerType | null>(null);
  const [switching, setSwitching] = useState<Language | null>(null);

  // Resume after the reload triggered by a language switch.
  useEffect(() => {
    prefsStorage.get().then((p) => {
      if (p.onboardingStep) setStep(Math.min(p.onboardingStep, TOTAL - 1));
      if (p.track) setTrack(p.track);
      if (p.learnerType) setLearner(p.learnerType);
    });
  }, []);

  const goTo = (next: number) => {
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

  const chooseLearner = (type: LearnerType) => {
    setLearner(type);
    void prefsStorage.merge({ learnerType: type });
  };

  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: colors.sand50 }}>
      <View style={{ paddingHorizontal: space.md, paddingTop: space.sm, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
        {step > 0 ? (
          <Pressable accessibilityRole="button" accessibilityLabel={t('common.back')} onPress={() => goTo(step - 1)} hitSlop={12} style={{ padding: 4 }}>
            <Icon name="arrow-back" size={22} color={colors.brand900} directional />
          </Pressable>
        ) : (
          <Wordmark />
        )}
        <StepDots step={step} />
      </View>

      <ScrollView contentContainerStyle={{ padding: space.md, gap: space.lg, paddingBottom: space.xl }}>
        {step === 0 ? (
          <>
            <View style={{ backgroundColor: colors.brand900, borderRadius: radius.lg, padding: space.lg, gap: space.sm, overflow: 'hidden' }}>
              <View style={{ position: 'absolute', end: -30, top: -30, width: 140, height: 140, borderRadius: 70, backgroundColor: colors.brand700 }} />
              <View style={{ position: 'absolute', end: 40, bottom: -50, width: 100, height: 100, borderRadius: 50, backgroundColor: colors.brand500, opacity: 0.35 }} />
              <Text arabic variant="h2" weight="bold" color={colors.white}>
                تكلّمها… وافهمها
              </Text>
              <Text variant="title" weight="semibold" color={colors.brand100}>
                Speak it. Understand it.
              </Text>
              <Text color="rgba(255,255,255,0.8)" style={{ marginTop: space.xs }}>
                {t('onboarding.welcomeBody')}
              </Text>
            </View>
            <StepTitle title={t('onboarding.chooseLanguage')} hint={t('onboarding.languageHint')} />
            <View style={{ gap: space.sm }}>
              {(['en', 'ar'] as Language[]).map((code) => (
                <OptionRow
                  key={code}
                  selected={lang === code}
                  title={code === 'en' ? 'English' : 'العربية'}
                  subtitle={code === 'en' ? 'Left-to-right' : 'من اليمين إلى اليسار'}
                  arabic={code === 'ar'}
                  icon="globe-outline"
                  loading={switching === code}
                  onPress={() => chooseLanguage(code)}
                />
              ))}
            </View>
          </>
        ) : null}

        {step === 1 ? (
          <>
            <StepTitle title={t('onboarding.chooseTrack')} hint={t('onboarding.chooseTrackHint')} />
            <TrackCard code="pro" selected={track === 'pro'} onPress={() => chooseTrack('pro')} />
            <TrackCard code="quran" selected={track === 'quran'} onPress={() => chooseTrack('quran')} />
          </>
        ) : null}

        {step === 2 ? (
          <>
            <StepTitle title={t('onboarding.learnerType')} hint={t('onboarding.learnerTypeHint')} />
            <View style={{ gap: space.sm }}>
              {(
                [
                  ['professional', 'briefcase-outline'],
                  ['child', 'school-outline'],
                  ['general', 'person-outline'],
                ] as [LearnerType, IconName][]
              ).map(([type, icon]) => (
                <OptionRow
                  key={type}
                  selected={learner === type}
                  title={t(`learnerTypes.${type}`)}
                  subtitle={t(`learnerTypes.${type}Body`)}
                  icon={icon}
                  onPress={() => chooseLearner(type)}
                />
              ))}
            </View>
          </>
        ) : null}
      </ScrollView>

      <View style={{ padding: space.md, gap: space.xs, borderTopWidth: 1, borderTopColor: colors.sand200, backgroundColor: colors.sand50 }}>
        {step < TOTAL - 1 ? (
          <Button
            title={t('common.continue')}
            icon="arrow-forward"
            iconDirectional
            iconPosition="end"
            full
            disabled={step === 1 && !track}
            color={track ? tracks[track].main : undefined}
            variant={step === 1 && track ? 'track' : 'primary'}
            onPress={() => goTo(step + 1)}
          />
        ) : (
          <Button title={t('onboarding.getStarted')} full disabled={!learner} onPress={() => router.push('/register')} />
        )}
        <Button title={t('onboarding.haveAccount')} variant="ghost" full onPress={() => router.push('/login')} />
      </View>
    </SafeAreaView>
  );
}

function StepDots({ step }: { step: number }) {
  const { t } = useTranslation();
  return (
    <View accessibilityLabel={t('onboarding.step', { current: step + 1, total: TOTAL })} style={{ flexDirection: 'row', gap: 6 }}>
      {Array.from({ length: TOTAL }).map((_, i) => (
        <View key={i} style={{ width: i === step ? 22 : 8, height: 8, borderRadius: 4, backgroundColor: i <= step ? colors.brand700 : colors.sand200 }} />
      ))}
    </View>
  );
}

function StepTitle({ title, hint }: { title: string; hint: string }) {
  return (
    <View style={{ gap: 4 }}>
      <Text variant="h3" weight="bold" color={colors.brand900}>
        {title}
      </Text>
      <Text muted>{hint}</Text>
    </View>
  );
}

function OptionRow({
  selected,
  title,
  subtitle,
  icon,
  arabic,
  loading,
  onPress,
}: {
  selected: boolean;
  title: string;
  subtitle: string;
  icon: IconName;
  arabic?: boolean;
  loading?: boolean;
  onPress: () => void;
}) {
  return (
    <Pressable
      accessibilityRole="radio"
      accessibilityState={{ checked: selected, busy: !!loading }}
      onPress={onPress}
      style={({ pressed }) => [
        {
          flexDirection: 'row',
          alignItems: 'center',
          gap: space.sm,
          padding: space.md,
          borderRadius: radius.md,
          borderWidth: selected ? 2 : 1,
          borderColor: selected ? colors.brand700 : colors.sand200,
          backgroundColor: selected ? '#F3FAFB' : colors.white,
          opacity: pressed ? 0.9 : 1,
        },
        shadow.card,
      ]}>
      <View style={{ width: 40, height: 40, borderRadius: radius.sm, backgroundColor: colors.brand100, alignItems: 'center', justifyContent: 'center' }}>
        <Icon name={icon} size={20} color={colors.brand700} />
      </View>
      <View style={{ flex: 1 }}>
        <Text arabic={arabic} weight="semibold" color={colors.brand900}>
          {title}
        </Text>
        <Text arabic={arabic} variant="small" muted>
          {subtitle}
        </Text>
      </View>
      <Icon name={selected ? 'radio-button-on' : 'radio-button-off'} size={22} color={selected ? colors.brand700 : colors.textSubtle} />
    </Pressable>
  );
}

function TrackCard({ code, selected, onPress }: { code: TrackCode; selected: boolean; onPress: () => void }) {
  const { t } = useTranslation();
  const p = tracks[code];
  const isQuran = code === 'quran';
  return (
    <Pressable
      accessibilityRole="radio"
      accessibilityState={{ checked: selected }}
      onPress={onPress}
      style={({ pressed }) => ({
        borderRadius: radius.lg,
        backgroundColor: p.main,
        padding: space.lg,
        minHeight: 168,
        overflow: 'hidden',
        borderWidth: 3,
        borderColor: selected ? (isQuran ? p.accent : p.accent) : 'transparent',
        transform: [{ scale: pressed ? 0.99 : 1 }],
        opacity: selected || pressed ? 1 : 0.94,
      })}>
      {/* Ornament: geometric for Quran, soft circles for Pro */}
      {isQuran ? (
        <>
          <View style={{ position: 'absolute', end: 20, top: 20, width: 72, height: 72, borderWidth: 2, borderColor: p.accent, borderRadius: 12, transform: [{ rotate: '45deg' }] }} />
          <View style={{ position: 'absolute', end: 20, top: 20, width: 72, height: 72, borderWidth: 2, borderColor: p.accent, borderRadius: 12, opacity: 0.6 }} />
        </>
      ) : (
        <>
          <View style={{ position: 'absolute', end: -30, top: -30, width: 140, height: 140, borderRadius: 70, backgroundColor: p.deep, opacity: 0.6 }} />
          <View style={{ position: 'absolute', end: 50, bottom: -40, width: 90, height: 90, borderRadius: 45, backgroundColor: p.accent, opacity: 0.35 }} />
        </>
      )}
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
        <View style={{ backgroundColor: 'rgba(255,255,255,0.16)', borderRadius: radius.pill, paddingHorizontal: 10, paddingVertical: 4 }}>
          <Text arabic variant="small" weight="semibold" color={colors.white}>
            {isQuran ? 'لسان القرآن' : 'لسان المهني'}
          </Text>
        </View>
        {selected ? (
          <View style={{ width: 28, height: 28, borderRadius: 14, backgroundColor: colors.white, alignItems: 'center', justifyContent: 'center' }}>
            <Icon name="checkmark" size={18} color={p.main} />
          </View>
        ) : null}
      </View>
      <View style={{ marginTop: 'auto', paddingTop: space.lg, gap: 4 }}>
        <Text variant="h3" weight="bold" color={colors.white}>
          {t(`tracks.${code}`)}
        </Text>
        <Text weight="semibold" color={isQuran ? '#F2DDB4' : '#DCE2FF'}>
          {t(`tracks.${code}Tagline`)}
        </Text>
        <Text variant="small" color="rgba(255,255,255,0.85)">
          {t(`tracks.${code}Body`)}
        </Text>
      </View>
    </Pressable>
  );
}
