/**
 * Hidden-verse and random-start tests (F-019): the learner recites from memory, reveals the answer and grades
 * themselves. Children get stars, never a fail. Text from the API only.
 */
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { useAuth } from '@/auth/AuthProvider';
import { GradeButtons, QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { QuranApi, type HifzGrade } from '@/lib/quranStudy';
import { useTheme } from '@/theme';
import { Button, Card, Text } from '@/ui';

export default function HifzTestScreen() {
  return (
    <QuranGate flag="hifz_tools">
      <HifzTest />
    </QuranGate>
  );
}

function HifzTest() {
  const c = useTheme();
  const { t } = useTranslation();
  const { user } = useAuth();
  const qc = useQueryClient();
  const params = useLocalSearchParams<{ mode?: string }>();
  const mode = params.mode === 'random_start' ? 'random_start' : 'hidden';
  const [round, setRound] = useState(0);
  const [shown, setShown] = useState(false);
  const [result, setResult] = useState<string | null>(null);
  const test = useQuery({ queryKey: ['hifz-test', mode, round], queryFn: () => QuranApi.hifzTest(mode), gcTime: 0 });
  const d = test.data;

  const grade = async (g: HifzGrade) => {
    if (!d) return;
    const r = await QuranApi.recordHifz({ mode, surah: d.surah, ayah: d.ayah, grade: g });
    setResult(user?.is_minor ? `${'★'.repeat(r.stars)} ${t('quranStudy.stars', { n: r.stars })}` : t('quranStudy.strength', { n: r.strength }));
    void qc.invalidateQueries({ queryKey: ['hifz', 'me'] });
  };

  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: mode === 'hidden' ? t('quranStudy.testHidden') : t('quranStudy.testRandom') }} />
      <Text tone="muted">{mode === 'hidden' ? t('quranStudy.testHiddenIntro') : t('quranStudy.testRandomIntro')}</Text>
      {test.isLoading ? (
        <V2Loading />
      ) : test.isError || !d ? (
        <V2Error error={test.error} onRetry={() => test.refetch()} />
      ) : (
        <>
          <Text weight="semibold">{t('quranStudy.surahN', { n: d.surah })}{d.prompt_ayah ? ` · ${t('quranStudy.ayahN', { n: d.prompt_ayah })}` : ''}</Text>
          <Card padding={16} style={{ backgroundColor: c.quranGround }}>
            <Text quran align="end" testID="hifz-prompt" style={{ fontSize: 26, lineHeight: 50, writingDirection: 'rtl' }}>{d.prompt ?? '…'}</Text>
          </Card>
          {shown ? (
            <Card padding={16} style={{ gap: 6 }} testID="hifz-answer">
              {d.answer.map((a) => (
                <Text key={a.ayah} quran align="end" style={{ fontSize: 24, lineHeight: 46, writingDirection: 'rtl' }}>{a.text} ({a.ayah})</Text>
              ))}
            </Card>
          ) : (
            <Button label={t('quranStudy.reveal')} variant="gold" onPress={() => setShown(true)} testID="hifz-reveal" />
          )}
          {result ? (
            <>
              <Text tone="em" weight="semibold" accessibilityLiveRegion="polite" testID="hifz-result">{result}</Text>
              <Button label={t('quranStudy.next')} variant="gold" onPress={() => { setShown(false); setResult(null); setRound(round + 1); }} />
              <Button label={t('quranStudy.hifz')} variant="link" onPress={() => router.back()} />
            </>
          ) : shown ? (
            <GradeButtons onGrade={(g) => void grade(g)} />
          ) : null}
        </>
      )}
    </V2Screen>
  );
}
