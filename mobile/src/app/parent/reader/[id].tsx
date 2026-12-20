import { useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useQuranAyat, useQuranSurahs, useReaderPosition } from '@/api/hooks';
import type { QuranSurah } from '@/api/types';
import { FeatureGate } from '@/components/FeatureGate';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { QuranApi } from '@/lib/quranStudy';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { onDark, useRiwaq, useTheme } from '@/theme';
import { Button, Card, Icon, StarPattern, Text } from '@/ui';

const PAGE = 20;

const surahTitle = (s: QuranSurah, fallback: string) => s.name_ar ?? s.name_transliteration ?? s.name_en ?? fallback;

/** Distinct number marker (brand doc 37: verse numbers use a distinct marker): a 34px circle ringed in gold. Decorative to screen readers. */
function VerseMarker({ n }: { n: number }) {
  const c = useTheme();
  return (
    <View accessibilityElementsHidden importantForAccessibility="no-hide-descendants" style={{ width: 34, height: 34, borderRadius: 17, borderWidth: 1.5, borderColor: c.gold, alignItems: 'center', justifyContent: 'center' }}>
      <Text variant="sm" weight="semibold" tone="gold" style={{ fontVariant: ['tabular-nums'] }}>
        {n}
      </Text>
    </View>
  );
}

/** Per-verse speaker for a verse that has an approved recitation file: plays it, or stops it while it plays. */
function VerseAudio({ verse, playing, onPress }: { verse: number; playing: boolean; onPress: () => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View style={{ alignItems: 'flex-end', paddingHorizontal: 8 }}>
      <Pressable
        role="button"
        accessibilityLabel={playing ? t('quranStudy.stop') : t('parent.listenVerse', { n: verse })}
        accessibilityState={{ selected: playing }}
        onPress={onPress}
        hitSlop={6}
        testID={`verse-audio-${verse}`}
        style={{ width: 44, height: 44, borderRadius: 22, alignItems: 'center', justifyContent: 'center', backgroundColor: playing ? c.goldT : undefined }}>
        <Icon name={playing ? 'pause' : 'speaker'} size={22} color={playing ? c.goldX : c.teal} />
      </Pressable>
    </View>
  );
}

/**
 * Per-verse speaker, shown disabled when no approved recitation source has this verse. Recitation audio is a religious content area: nothing plays until the scholar board
 * approves a recitation source (plan file 20, section 4). Phones have no hover, so a tap shows the reason under the verse.
 */
function RecitationPending({ verse, open, onToggle }: { verse: number; open: boolean; onToggle: () => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View style={{ alignItems: 'flex-end', paddingHorizontal: 8, gap: 2 }}>
      <Pressable
        role="button"
        aria-disabled
        accessibilityLabel={`${t('parent.listenVerse', { n: verse })}. ${t('parent.recitationPending')}`}
        onPress={onToggle}
        hitSlop={6}
        style={{ width: 44, height: 44, alignItems: 'center', justifyContent: 'center', opacity: 0.5 }}>
        <Icon name="speaker" size={22} color={c.ink2} />
      </Pressable>
      {open ? (
        <Text variant="sm" tone="muted" accessibilityLiveRegion="polite">
          {t('parent.recitationPending')}
        </Text>
      ) : null}
    </View>
  );
}

/**
 * Guarded reader. The route is only linked from the child screen when GET quran/surahs succeeds, and it re-probes here:
 * a 404 (server flag off) shows an empty state. Every character of Quran text comes from the API response.
 */
/** G-3: the reader opens only while the quran_reader server flag is on for this app (off in every release). */
export default function GuardedReader() {
  return (
    <FeatureGate name="quran_reader" fallback="/parent">
      <Reader />
    </FeatureGate>
  );
}

function Reader() {
  const c = useTheme();
  const rq = useRiwaq();
  const { t } = useTranslation();
  const params = useLocalSearchParams<{ id: string }>();
  const childId = Number(params.id) || 0;
  const surahs = useQuranSurahs();
  const position = useReaderPosition(childId);
  const qc = useQueryClient();
  const [picked, setPicked] = useState<{ surah: number; from: number } | null>(null);
  const [savedAyah, setSavedAyah] = useState<number | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const [audioNote, setAudioNote] = useState<number | null>(null);
  const p = position.data;
  // Until the parent picks a surah, resume on the page that holds the saved verse (same rule as the web reader),
  // so the verses before it on that page stay visible.
  const surah = picked ? picked.surah : (p?.surah ?? 0);
  const from = picked ? picked.from : p ? p.ayah - ((p.ayah - 1) % PAGE) : 1;
  // The saved verse is highlighted: the one just saved, else the last-read place when it is in this surah.
  const highlighted = savedAyah ?? (p && p.surah === surah ? p.ayah : null);
  const ayat = useQuranAyat(surah, from, from + PAGE - 1);
  // Recitation (F-008): only files from a board-approved, licensed reciter edition; none means the disabled speaker.
  const recitation = useQuery({ queryKey: ['quran-recitation', surah, from, from + PAGE - 1], queryFn: () => QuranApi.recitation(surah, from, from + PAGE - 1, 1), enabled: surah > 0 });
  const audioFor = (ayah: number) => (recitation.data?.available ? recitation.data.files.find((f) => f.surah === surah && f.ayah === ayah)?.url : undefined);
  const [playingAyah, setPlayingAyah] = useState<number | null>(null);
  const audio = usePhraseAudio(playingAyah ? audioFor(playingAyah) : null, () => setPlayingAyah(null));
  useEffect(() => {
    if (playingAyah) void audio.play();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [playingAyah]);

  const save = async (ayah: number) => {
    setMessage(null);
    try {
      await Api.saveReaderPosition(childId, { surah, ayah, ayah_from: from });
      setSavedAyah(ayah);
      // Coming back to the reader (or the child screen) shows the new place and progress.
      void qc.invalidateQueries({ queryKey: ['reader-position', childId] });
      void qc.invalidateQueries({ queryKey: ['child-progress', childId] });
    } catch (e) {
      if (e instanceof ApiError && e.status === 403) setMessage(t('parent.consentRequired'));
      else setMessage(t('common.errorBody'));
    }
  };

  if (surahs.isLoading) return <V2Screen edges={[]}><V2Loading /></V2Screen>;
  if (surahs.isError) {
    const hidden = surahs.error instanceof ApiError && surahs.error.status === 404;
    return (
      <V2Screen edges={[]}>
        {hidden ? <V2Empty icon="book" title={t('parent.reader')} action={t('common.back')} onAction={() => router.back()} /> : <V2Error error={surahs.error} onRetry={() => surahs.refetch()} />}
      </V2Screen>
    );
  }

  if (surah === 0) {
    return (
      <V2Screen edges={[]} gap={10} contentStyle={{ paddingBottom: 48 }}>
        <TwoToneHeading eyebrow={t('parent.reader')} title={t('parent.chooseSurah')} size="h2" />
        {(surahs.data ?? []).map((s) => (
          <Pressable
            key={s.surah}
            role="button"
            accessibilityLabel={surahTitle(s, t('parent.surahN', { n: s.surah }))}
            onPress={() => {
              setPicked({ surah: s.surah, from: 1 });
              setSavedAyah(null);
            }}
            style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 56, paddingHorizontal: 14, borderRadius: rq.radius.card, backgroundColor: c.card, borderWidth: 1, borderColor: c.line, boxShadow: rq.lift, opacity: pressed ? 0.85 : 1 })}>
            <VerseMarker n={s.surah} />
            <Text quran style={{ flex: 1 }}>{surahTitle(s, '')}</Text>
          </Pressable>
        ))}
      </V2Screen>
    );
  }

  const list = ayat.data ?? [];
  const current = surahs.data?.find((x) => x.surah === surah);
  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
      {/* Emerald heading panel (v2 board M09) with a gold edge. The surah name comes from GET quran/surahs. */}
      {/* Design v5: arch-topped (mihrab) heading panel in the app accent with a hairline gold frame. */}
      <View style={{ backgroundColor: rq.calm ? rq.accent : c.em, borderTopLeftRadius: 120, borderTopRightRadius: 120, borderBottomLeftRadius: rq.radius.card, borderBottomRightRadius: rq.radius.card, paddingTop: 36, paddingBottom: 16, paddingHorizontal: 18, flexDirection: 'row', alignItems: 'center', gap: 14, borderWidth: 1, borderColor: rq.frame, overflow: 'hidden', boxShadow: rq.float }}>
        <StarPattern />
        <View style={{ flex: 1, gap: 2 }}>
          <Text variant="cap" color={onDark.soft}>{t('parent.reader')}</Text>
          <Text weight="semibold" tone="onFill">{t('parent.surahN', { n: surah })}</Text>
        </View>
        {current ? <Text quran tone="onFill" style={{ fontSize: 28, lineHeight: 44 }}>{surahTitle(current, '')}</Text> : null}
      </View>
      <Button label={t('parent.chooseSurah')} variant="quiet" icon="book" onPress={() => setPicked({ surah: 0, from: 1 })} />
      <Text variant="sm" tone="muted">{t('parent.tapToSave')}</Text>
      {message ? <Text tone="bad" accessibilityLiveRegion="polite">{message}</Text> : null}
      {ayat.isLoading ? (
        <V2Loading />
      ) : ayat.isError ? (
        <V2Error error={ayat.error} onRetry={() => ayat.refetch()} />
      ) : (
        <Card style={{ gap: 4, paddingVertical: 18, paddingHorizontal: 16, backgroundColor: c.quranGround }}>
          {/* Brand rule: Quran text sits in its own labelled block. */}
          <Text variant="cap" tone="muted" style={{ marginBottom: 4 }}>{t('parent.quranTextLabel')}</Text>
          {list.map((a) => (
            <View key={a.ayah}>
            {/* The Bismillah comes only from the imported Tanzil data (QuranAyah.bismillah); nothing is typed here. */}
            {a.bismillah ? (
              <Text quran variant="h3" align="center" style={{ writingDirection: 'rtl', paddingVertical: 8 }}>
                {a.bismillah}
              </Text>
            ) : null}
            <Pressable
              role="button"
              accessibilityLabel={t('parent.verseN', { n: a.ayah })}
              onPress={() => save(a.ayah)}
              style={{
                minHeight: 48,
                paddingVertical: 6,
                paddingHorizontal: 8,
                borderRadius: 12,
                // The saved verse: a clear gold wash and edge (goldT is the same colour as the Quran ground, so it did not show).
                backgroundColor: highlighted === a.ayah ? `${c.gold}38` : undefined,
                borderWidth: 1.5,
                borderColor: highlighted === a.ayah ? c.gold : 'transparent',
              }}>
              {/* Right-to-left row: the verse text, then its gold-ringed number marker at the reading end. */}
              <View style={{ direction: 'rtl', flexDirection: 'row', alignItems: 'center', gap: 10 }}>
                <Text quran variant="h3" align="end" style={{ flex: 1, writingDirection: 'rtl' }}>
                  {a.text}
                </Text>
                <VerseMarker n={a.ayah} />
              </View>
              {highlighted === a.ayah ? <Text variant="sm" tone="ok">{t('parent.savedPosition')}</Text> : null}
            </Pressable>
            {audioFor(a.ayah) ? (
              <VerseAudio
                verse={a.ayah}
                playing={playingAyah === a.ayah}
                onPress={() => {
                  if (playingAyah === a.ayah) {
                    audio.stop();
                    setPlayingAyah(null);
                  } else {
                    setPlayingAyah(a.ayah);
                  }
                }}
              />
            ) : (
              <RecitationPending verse={a.ayah} open={audioNote === a.ayah} onToggle={() => setAudioNote(audioNote === a.ayah ? null : a.ayah)} />
            )}
            </View>
          ))}
        </Card>
      )}
      {from > 1 ? <Button label={t('parent.previousPage')} icon="back" variant="quiet" press full onPress={() => setPicked({ surah, from: Math.max(1, from - PAGE) })} /> : null}
      {list.length >= PAGE ? <Button label={t('parent.nextPage')} iconEnd="chevron" variant="gold" press full onPress={() => setPicked({ surah, from: from + PAGE })} /> : null}
    </V2Screen>
  );
}
