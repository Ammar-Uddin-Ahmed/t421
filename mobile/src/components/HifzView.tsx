/**
 * Memorisation tracker (F-021): per-surah strength with spaced revision, and the two test modes (F-019). Used for the
 * learner's own tracker and, by a parent, for a child profile (childId). Self-graded; nothing is recorded by voice.
 */
import { useQueryClient } from '@tanstack/react-query';
import { router } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { useQuranSurahs } from '@/api/hooks';
import { GradeButtons } from '@/components/QuranStudyParts';
import { V2Empty, V2Error, V2Loading } from '@/components/V2Screen';
import { QuranApi, useHifz, type HifzGrade } from '@/lib/quranStudy';
import { useTheme } from '@/theme';
import { Button, Card, Meter, Text, TextField } from '@/ui';

export function HifzView({ childId }: { childId?: number }) {
  const c = useTheme();
  const { t } = useTranslation();
  const qc = useQueryClient();
  const hifz = useHifz(childId);
  const surahs = useQuranSurahs();
  const [surah, setSurah] = useState('');
  const [upTo, setUpTo] = useState('');
  const [message, setMessage] = useState<string | null>(null);

  const done = (text: string) => {
    setMessage(text);
    void qc.invalidateQueries({ queryKey: ['hifz', childId ?? 'me'] });
  };
  const fail = (e: unknown) => setMessage(e instanceof ApiError && e.status === 403 ? t('quranStudy.consentNeeded') : e instanceof ApiError ? e.message : t('common.errorBody'));
  const revise = (s: number, grade: HifzGrade) =>
    QuranApi.recordHifz({ mode: 'review', surah: s, grade }, childId).then((r) => done(t('quranStudy.strength', { n: r.strength }))).catch(fail);
  const save = () => QuranApi.setHifz(Number(surah), Number(upTo), childId).then(() => done(t('quranStudy.save'))).catch(fail);

  if (hifz.isLoading) return <V2Loading />;
  if (hifz.isError || !hifz.data) return <V2Error error={hifz.error} onRetry={() => hifz.refetch()} />;
  const data = hifz.data;

  return (
    <View style={{ gap: 12 }}>
      <Text tone="muted">{t('quranStudy.hifzIntro')}</Text>
      {message ? <Text tone="em" accessibilityLiveRegion="polite" testID="hifz-message">{message}</Text> : null}
      <View style={{ flexDirection: 'row', gap: 8 }} testID="hifz-totals">
        {[
          [t('quranStudy.surahsTotal'), data.totals.surahs],
          [t('quranStudy.ayatTotal'), data.totals.ayat],
          [t('quranStudy.due'), data.totals.due],
        ].map(([label, n]) => (
          <Card key={String(label)} padding={12} style={{ flex: 1, alignItems: 'center' }}>
            <Text variant="h3">{String(n)}</Text>
            <Text variant="sm" tone="muted" align="center">{String(label)}</Text>
          </Card>
        ))}
      </View>
      {!childId && data.surahs.length ? (
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          <Button label={t('quranStudy.testHidden')} variant="gold" onPress={() => router.push('/quran/hifz-test?mode=hidden' as never)} testID="hifz-test-hidden" />
          <Button label={t('quranStudy.testRandom')} variant="quiet" onPress={() => router.push('/quran/hifz-test?mode=random_start' as never)} />
        </View>
      ) : null}
      {data.surahs.length === 0 ? <V2Empty icon="refresh" title={t('quranStudy.hifzEmpty')} /> : null}
      {data.surahs.map((s) => (
        <Card key={s.surah} padding={14} style={{ gap: 6 }} testID={`hifz-surah-${s.surah}`}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
            <Text weight="semibold">{s.surah}. {s.name ?? ''}</Text>
            <Text>{s.memorised_to} / {s.ayah_count}</Text>
          </View>
          <Meter value={s.strength} tone={s.strength < 60 ? 'gold' : 'teal'} label={t('quranStudy.strength', { n: s.strength })} />
          <Text variant="sm" tone={s.is_due ? 'bad' : 'muted'}>{t('quranStudy.strength', { n: s.strength })} · {s.is_due ? t('quranStudy.due') : t('quranStudy.dueOn', { date: s.due_on })}</Text>
          {s.weak_ayat.length ? <Text variant="sm" tone="muted">{t('quranStudy.weak', { list: s.weak_ayat.join(', ') })}</Text> : null}
          <Text variant="sm" weight="semibold">{t('quranStudy.revise')}</Text>
          <GradeButtons onGrade={(g) => void revise(s.surah, g)} />
        </Card>
      ))}
      <Card padding={14} style={{ gap: 8, borderColor: c.line }}>
        <Text weight="semibold">{t('quranStudy.addSurah')}</Text>
        <TextField label={`${t('quranStudy.chooseSurah')} (1-114)`} value={surah} onChangeText={setSurah} keyboardType="number-pad" />
        {surah && surahs.data ? <Text variant="sm" tone="muted">{surahs.data.find((x) => x.surah === Number(surah))?.name_transliteration ?? ''}</Text> : null}
        <TextField label={t('quranStudy.memorisedTo')} value={upTo} onChangeText={setUpTo} keyboardType="number-pad" />
        <Button label={t('quranStudy.save')} variant="gold" disabled={!surah || upTo === ''} onPress={() => void save()} testID="hifz-save" />
      </Card>
    </View>
  );
}
