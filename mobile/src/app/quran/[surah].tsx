/**
 * Quran reader (F-002 to F-012): Tanzil text, and only from approved, licensed editions a translation, word by word,
 * tajweed colours and recitation audio with verse repeat (F-009). Otherwise each layer shows "No approved source yet".
 */
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { Legend, NoSource, AyahText, QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { QuranApi, type RecitationData } from '@/lib/quranStudy';
import { useTheme } from '@/theme';
import { Button, Card, Switch, Text } from '@/ui';

const PAGE = 20;

export default function QuranReaderScreen() {
  return (
    <QuranGate>
      <Reader />
    </QuranGate>
  );
}

function Reader() {
  const c = useTheme();
  const { t } = useTranslation();
  const qc = useQueryClient();
  const params = useLocalSearchParams<{ surah: string }>();
  const surah = Math.min(114, Math.max(1, Number(params.surah) || 1));
  const [from, setFrom] = useState(1);
  const [words, setWords] = useState(false);
  const [translation, setTranslation] = useState<string | undefined>(undefined);
  const translations = useQuery({ queryKey: ['quran-editions', 'translation'], queryFn: () => QuranApi.editions('translation') });
  const chosen = translation ?? translations.data?.[0]?.code;
  const verses = useQuery({ queryKey: ['quran-verses', surah, from, chosen, words], queryFn: () => QuranApi.verses({ surah, from, to: from + PAGE - 1, translation: chosen, words }) });
  const data = verses.data;
  const count = data?.surah?.ayah_count ?? 0;
  const legend = useQuery({ queryKey: ['quran-tajweed'], queryFn: QuranApi.tajweed, enabled: data?.layers.tajweed.status === 'approved_engine' || data?.layers.tajweed.status === 'approved_source' });

  const toggleBookmark = async (ayah: number, on: boolean) => {
    if (on) await QuranApi.deleteBookmark(surah, ayah);
    else await QuranApi.saveBookmark(surah, ayah);
    void qc.invalidateQueries({ queryKey: ['quran-verses', surah] });
    void qc.invalidateQueries({ queryKey: ['quran-bookmarks'] });
  };

  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.surahN', { n: surah }) }} />
      {verses.isLoading ? (
        <V2Loading />
      ) : verses.isError || !data ? (
        <V2Error error={verses.error} onRetry={() => verses.refetch()} />
      ) : (
        <>
          <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
            <Text variant="h3">{data.surah?.name_transliteration ?? t('quranStudy.surahN', { n: surah })}</Text>
            <Text quran style={{ fontSize: 26, lineHeight: 44 }}>{data.surah?.name_ar ?? ''}</Text>
          </View>
          {translations.data && translations.data.length > 1 ? (
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
              {translations.data.map((e) => (
                <Button key={e.code} label={e.name} size="sm" variant={e.code === chosen ? 'gold' : 'quiet'} onPress={() => setTranslation(e.code)} />
              ))}
            </View>
          ) : null}
          {translations.data && translations.data.length === 0 ? <NoSource what={t('quranStudy.translation')} testID="translation-empty" /> : null}
          <Switch label={t('quranStudy.words')} value={words} onValueChange={setWords} />
          {data.layers.tajweed.status === 'pending_review' ? (
            <Text variant="sm" tone="muted" testID="tajweed-pending">{t('quranStudy.tajweedPending')}</Text>
          ) : null}
          {legend.data ? <Legend items={legend.data.legend} /> : null}
          <RecitationBar surah={surah} from={from} to={Math.min(count, from + PAGE - 1)} />

          <Card padding={16} style={{ backgroundColor: c.quranGround, gap: 4 }}>
            <Text variant="cap" tone="muted">{t('quranStudy.quranText')}</Text>
            {data.verses.map((v) => (
              <View key={v.ayah} testID={`ayah-${v.ayah}`} style={{ paddingVertical: 10, borderBottomWidth: 1, borderColor: c.line, gap: 6 }}>
                {v.bismillah ? <Text quran align="center" style={{ fontSize: 24, lineHeight: 44 }}>{v.bismillah}</Text> : null}
                <View style={{ direction: 'rtl', flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                  <View style={{ flex: 1 }}><AyahText verse={v} /></View>
                  <Text tone="gold" weight="semibold" accessibilityLabel={t('quranStudy.ayahN', { n: v.ayah })}>{v.ayah}</Text>
                </View>
                {v.translation ? <Text testID="ayah-translation">{v.translation}</Text> : null}
                {v.translation_footnotes ? <Text variant="cap" tone="muted" testID="ayah-footnotes">{v.translation_footnotes}</Text> : null}
                {v.words.length ? (
                  <View style={{ direction: 'rtl', flexDirection: 'row', flexWrap: 'wrap', gap: 6 }}>
                    {v.words.map((w) => (
                      <View key={w.position} style={{ padding: 6, borderRadius: 10, backgroundColor: c.card, alignItems: 'center' }}>
                        <Text arabic>{w.text_ar}</Text>
                        <Text variant="sm" tone="muted">{w.meaning}{w.root ? ` · ${w.root}` : ''}</Text>
                      </View>
                    ))}
                  </View>
                ) : null}
                <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6, justifyContent: 'flex-end' }}>
                  {v.has_kids_explanation ? <Text variant="sm" tone="gold">{t('quranStudy.forChildren')}</Text> : null}
                  <Button label={t('quranStudy.tafsir')} size="sm" variant="link" accessibilityLabel={`${t('quranStudy.tafsir')} ${t('quranStudy.ayahN', { n: v.ayah })}`} onPress={() => router.push(`/quran/tafsir?surah=${surah}&ayah=${v.ayah}` as never)} />
                  <Button
                    label={v.bookmarked ? t('quranStudy.bookmarked') : t('quranStudy.bookmark')}
                    icon="bookmark"
                    size="sm"
                    variant={v.bookmarked ? 'em' : 'quiet'}
                    accessibilityLabel={`${v.bookmarked ? t('quranStudy.removeBookmark') : t('quranStudy.bookmark')} ${t('quranStudy.ayahN', { n: v.ayah })}`}
                    onPress={() => void toggleBookmark(v.ayah, v.bookmarked)}
                    testID={`bookmark-${v.ayah}`}
                  />
                </View>
              </View>
            ))}
            <Text variant="sm" tone="muted" style={{ marginTop: 8 }}>
              {data.text_source.credit}
              {data.layers.translation ? ` · ${data.layers.translation.source.attribution}` : ''}
            </Text>
          </Card>
          <View style={{ flexDirection: 'row', gap: 12 }}>
            <View style={{ flex: 1 }}><Button label={t('quranStudy.previous')} variant="quiet" full disabled={from <= 1} onPress={() => setFrom(Math.max(1, from - PAGE))} /></View>
            <View style={{ flex: 1 }}><Button label={t('quranStudy.next')} variant="gold" full disabled={from + PAGE > count} onPress={() => setFrom(from + PAGE)} /></View>
          </View>
        </>
      )}
    </V2Screen>
  );
}

/** Recitation with verse repeat (F-008, F-009). Plays only files from an approved reciter edition. */
function RecitationBar({ surah, from, to }: { surah: number; from: number; to: number }) {
  const { t } = useTranslation();
  const [repeat, setRepeat] = useState(1);
  const rec = useQuery({ queryKey: ['quran-recitation', surah, from, to], queryFn: () => QuranApi.recitation(surah, from, to, 1), enabled: to >= from });
  if (rec.isLoading || !rec.data) return null;
  if (!rec.data.available) return <NoSource what={t('quranStudy.recitation')} testID="audio-empty" />;
  return <Player data={rec.data} repeat={repeat} setRepeat={setRepeat} />;
}

function Player({ data, repeat, setRepeat }: { data: RecitationData; repeat: number; setRepeat: (n: number) => void }) {
  const { t } = useTranslation();
  const [state, setState] = useState<{ index: number; round: number; active: boolean }>({ index: 0, round: 0, active: false });
  const file = data.files[state.index];
  const audio = usePhraseAudio(file?.url, () =>
    setState((s) => (s.round + 1 < repeat ? { ...s, round: s.round + 1 } : s.index + 1 < data.files.length ? { index: s.index + 1, round: 0, active: true } : { index: 0, round: 0, active: false })),
  );
  useEffect(() => {
    if (state.active) void audio.play();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [state.index, state.round, state.active]);

  return (
    <Card padding={14} style={{ gap: 8 }}>
      <Text weight="semibold">{data.reciter?.name}</Text>
      <Text variant="sm" tone="muted">{data.reciter?.source.attribution}</Text>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
        <Button label={state.active ? t('quranStudy.stop') : t('quranStudy.play')} icon={state.active ? 'pause' : 'play'} size="sm" variant="gold" onPress={() => (state.active ? (audio.stop(), setState({ index: 0, round: 0, active: false })) : setState({ index: 0, round: 0, active: true }))} />
        <Button label="−" size="sm" variant="quiet" accessibilityLabel={`${t('quranStudy.repeat', { n: repeat - 1 })}`} disabled={repeat <= 1} onPress={() => setRepeat(repeat - 1)} />
        <Text accessibilityLiveRegion="polite">{t('quranStudy.repeat', { n: repeat })}</Text>
        <Button label="+" size="sm" variant="quiet" accessibilityLabel={`${t('quranStudy.repeat', { n: repeat + 1 })}`} disabled={repeat >= 20} onPress={() => setRepeat(repeat + 1)} />
      </View>
    </Card>
  );
}
