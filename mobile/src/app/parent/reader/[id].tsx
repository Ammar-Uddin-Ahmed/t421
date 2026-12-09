import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import { ApiError } from '@/api/client';
import { useQuranAyat, useQuranSurahs, useReaderPosition } from '@/api/hooks';
import type { QuranSurah } from '@/api/types';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useTheme } from '@/theme';
import { Button, Card, Text } from '@/ui';

const PAGE = 20;

const surahTitle = (s: QuranSurah, fallback: string) => s.name_ar ?? s.name_transliteration ?? s.name_en ?? fallback;

/**
 * Guarded reader. The route is only linked from the child screen when GET quran/surahs succeeds, and it re-probes here:
 * a 404 (server flag off) shows an empty state. Every character of Quran text comes from the API response.
 */
export default function Reader() {
  const c = useTheme();
  const { t } = useTranslation();
  const params = useLocalSearchParams<{ id: string }>();
  const childId = Number(params.id) || 0;
  const surahs = useQuranSurahs();
  const position = useReaderPosition(childId);
  const [picked, setPicked] = useState<{ surah: number; from: number } | null>(null);
  const [savedAyah, setSavedAyah] = useState<number | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const p = position.data;
  // Until the parent picks a surah, resume from the saved position (if any).
  const surah = picked ? picked.surah : (p?.surah ?? 0);
  const from = picked ? picked.from : (p ? (p.ayah_from ?? p.ayah) : 1);
  const ayat = useQuranAyat(surah, from, from + PAGE - 1);

  const save = async (ayah: number) => {
    setMessage(null);
    try {
      await Api.saveReaderPosition(childId, { surah, ayah, ayah_from: from });
      setSavedAyah(ayah);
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
        <Text variant="h3" accessibilityRole="header">{t('parent.chooseSurah')}</Text>
        {(surahs.data ?? []).map((s) => (
          <Pressable
            key={s.surah}
            accessibilityRole="button"
            accessibilityLabel={surahTitle(s, t('parent.surahN', { n: s.surah }))}
            onPress={() => {
              setPicked({ surah: s.surah, from: 1 });
              setSavedAyah(null);
            }}
            style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 48, paddingHorizontal: 14, borderRadius: 12, backgroundColor: c.card, opacity: pressed ? 0.85 : 1 })}>
            <Text tone="muted" style={{ minWidth: 28 }}>{s.surah}</Text>
            <Text quran style={{ flex: 1 }}>{surahTitle(s, '')}</Text>
          </Pressable>
        ))}
      </V2Screen>
    );
  }

  const list = ayat.data ?? [];
  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
      <Button label={t('parent.chooseSurah')} variant="quiet" icon="book" onPress={() => setPicked({ surah: 0, from: 1 })} />
      <Text variant="sm" tone="muted">{t('parent.tapToSave')}</Text>
      {message ? <Text tone="bad" accessibilityLiveRegion="polite">{message}</Text> : null}
      {ayat.isLoading ? (
        <V2Loading />
      ) : ayat.isError ? (
        <V2Error error={ayat.error} onRetry={() => ayat.refetch()} />
      ) : (
        <Card style={{ gap: 4 }}>
          {list.map((a) => (
            <View key={a.ayah}>
            {/* The Bismillah comes only from the imported Tanzil data (QuranAyah.bismillah); nothing is typed here. */}
            {a.bismillah ? (
              <Text quran variant="h3" align="center" style={{ writingDirection: 'rtl', paddingVertical: 8 }}>
                {a.bismillah}
              </Text>
            ) : null}
            <Pressable
              accessibilityRole="button"
              accessibilityLabel={`${a.ayah}`}
              onPress={() => save(a.ayah)}
              style={{ minHeight: 44, paddingVertical: 6, borderRadius: 8, backgroundColor: savedAyah === a.ayah ? c.card : undefined }}>
              <Text quran variant="h3" align="end" style={{ writingDirection: 'rtl' }}>
                {a.text} {a.ayah}
              </Text>
              {savedAyah === a.ayah ? <Text variant="sm" tone="ok">{t('parent.savedPosition')}</Text> : null}
            </Pressable>
            </View>
          ))}
        </Card>
      )}
      {list.length >= PAGE ? <Button label={t('parent.nextPage')} iconEnd="chevron" full onPress={() => setPicked({ surah, from: from + PAGE })} /> : null}
    </V2Screen>
  );
}
