import { useState } from 'react';
import { View } from 'react-native';
import Svg, { Circle, G, Path, Rect, SvgXml } from 'react-native-svg';
import { useTranslation } from 'react-i18next';

import type { PracticeQuestion } from '@/lib/religiousContent';
import { useTheme } from '@/theme';
import { Button, Card, Text } from '@/ui';

import { PracticeQuiz } from './PracticeQuiz';

/**
 * A published story, one scene (paragraph) at a time, with its practice questions after the last scene. The scenes
 * together are the text exactly as the scholars approved it.
 */
export function StoryReader({ scenes, illustrations, questions }: { scenes: string[]; illustrations: string[]; questions: PracticeQuestion[] }) {
  const { t } = useTranslation();
  const c = useTheme();
  const [step, setStep] = useState(0);
  const steps = scenes.length + (questions.length ? 1 : 0);
  const last = step === steps - 1;

  return (
    <View style={{ gap: 14 }} testID="content-story">
      {step < scenes.length ? (
        <Card padding={0} style={{ overflow: 'hidden' }} testID="content-story-scene">
          {illustrations[step] ? (
            <View key={step} aria-hidden style={{ width: '100%', aspectRatio: 800 / 450 }} testID="content-story-picture">
              <SvgXml xml={illustrations[step]} width="100%" height="100%" />
            </View>
          ) : (
            <SceneArt index={step} />
          )}
          <View aria-live="polite" style={{ padding: 20, gap: 8 }}>
            <Text variant="sm" weight="semibold" tone="teal">{t('religiousContent.scene', { n: step + 1, total: scenes.length })}</Text>
            <Text style={{ fontSize: 18, lineHeight: 31 }}>{scenes[step]}</Text>
          </View>
        </Card>
      ) : (
        <PracticeQuiz questions={questions} />
      )}
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 10 }}>
        <Button label={t('religiousContent.back')} variant="quiet" disabled={step === 0} onPress={() => setStep(step - 1)} />
        <View aria-hidden style={{ flex: 1, flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'center', gap: 5 }}>
          {Array.from({ length: steps }, (_, i) => (
            <View key={i} style={{ width: i === step ? 18 : 7, height: 7, borderRadius: 4, backgroundColor: i === step ? c.teal : c.line2 }} />
          ))}
        </View>
        {last ? (
          <Button label={t('religiousContent.readAgain')} variant="quiet" onPress={() => setStep(0)} />
        ) : (
          <Button label={step === scenes.length - 1 ? t('religiousContent.quiz') : t('religiousContent.next')} onPress={() => setStep(step + 1)} testID="content-story-next" />
        )}
      </View>
    </View>
  );
}

const STARS = [[90, 50], [180, 92], [265, 38], [350, 78], [450, 45], [535, 100], [720, 60]];
const PALMS = [[150, 1], [600, 1.15], [680, 0.8]];

/** Decorative landscape (same drawings as the website): dunes, night sky, sea or palms. Never people (F-099). */
function SceneArt({ index }: { index: number }) {
  const scene = index % 4;
  return (
    <View aria-hidden style={{ width: '100%', aspectRatio: 800 / 340 }}>
      <Svg width="100%" height="100%" viewBox="0 0 800 240" preserveAspectRatio="xMidYMax slice">
        {scene === 0 ? (
          <>
            <Rect width={800} height={240} fill="#f7dfb4" />
            <Circle cx={610} cy={82} r={38} fill="#eda94a" />
            <Path d="M0 160q200-70 420 0t380-20v100H0z" fill="#e0b678" />
            <Path d="M0 195q240-60 460 5t340-15v55H0z" fill="#c99654" />
          </>
        ) : scene === 1 ? (
          <>
            <Rect width={800} height={240} fill="#173b4d" />
            <Path d="M620 42a40 40 0 1 0 38 56a32 32 0 1 1-38-56z" fill="#f3d58a" />
            {STARS.map(([x, y]) => <Circle key={x} cx={x} cy={y} r={3} fill="#f3d58a" />)}
            <Path d="M0 190q180-60 400-5t400-10v65H0z" fill="#0f2a38" />
          </>
        ) : scene === 2 ? (
          <>
            <Rect width={800} height={240} fill="#d7ecef" />
            <Circle cx={190} cy={75} r={32} fill="#f3c873" />
            <Path d="M0 140q50-18 100 0t100 0 100 0 100 0 100 0 100 0 100 0 100 0v100H0z" fill="#7fb9c2" />
            <Path d="M0 180q50-18 100 0t100 0 100 0 100 0 100 0 100 0 100 0 100 0v60H0z" fill="#3f8793" />
          </>
        ) : (
          <>
            <Rect width={800} height={240} fill="#e3eed9" />
            <Path d="M0 185q220-50 430 0t370-10v65H0z" fill="#8bb27c" />
            {PALMS.map(([x, s]) => (
              <G key={x} transform={`translate(${x} 200) scale(${s})`}>
                <Path d="M-5 0q8-50 0-100h9q6 50 3 100z" fill="#8a6239" />
                <Path d="M0-98q-45-28-62 14q30-18 62-14q-20-48 18-52q-10 24-18 52q50-34 66 8q-32-14-66-8" fill="#3d7a4e" />
              </G>
            ))}
            <Path d="M0 212q260-30 480 0t320-5v33H0z" fill="#5f9160" />
          </>
        )}
      </Svg>
    </View>
  );
}
