/**
 * Kid reader (F-010): one ayah per screen in very large Quran script, with big Back and Next buttons and a count of
 * verses read. Text verbatim from the Tanzil import with its credit line. Child accounts only; needs kids_mode and the
 * Quran reader (the server answers 404 otherwise).
 */
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Redirect, router, Stack } from 'expo-router';
import { useState } from 'react';
import { ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import { useAuth } from '@/auth/AuthProvider';
import { FeatureGate } from '@/components/FeatureGate';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { V2Error, V2Loading } from '@/components/V2Screen';
import { useDirection } from '@/i18n';
import { useTheme } from '@/theme';
import { Button, Card, Icon, Text } from '@/ui';

export default function GuardedKidReader() {
  const { user } = useAuth();
  if (!user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="kids_mode" fallback="/">
      <KidReader />
    </FeatureGate>
  );
}

/** F-008: a big Listen button when an approved reciter edition has this verse; otherwise the reason, disabled. */
function Listen({ url, credit }: { url: string | null; credit: string | null }) {
  const c = useTheme();
  const { t } = useTranslation();
  const audio = usePhraseAudio(url);
  if (!url) {
    return (
      <View testID="kids-listen-pending" style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, opacity: 0.7 }}>
        <Icon name="speaker" size={20} color={c.ink2} />
        <Text variant="sm" tone="muted">{t('parent.recitationPending')}</Text>
      </View>
    );
  }
  return (
    <View style={{ alignItems: 'center', gap: 6 }}>
      <Button
        label={t('kids.listen')}
        icon={audio.playing ? 'pause' : 'speaker'}
        size="lg"
        variant="quiet"
        testID="kids-listen"
        onPress={() => (audio.playing ? audio.stop() : void audio.play())}
      />
      {credit ? <Text variant="sm" tone="muted" align="center">{credit}</Text> : null}
    </View>
  );
}

function KidReader() {
  const c = useTheme();
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const qc = useQueryClient();
  const [place, setPlace] = useState<{ surah: number; ayah: number } | null>(null);
  const ayah = useQuery({ queryKey: ['kids-ayah', place?.surah, place?.ayah], queryFn: () => Api.kidsAyah(place?.surah, place?.ayah) });
  const [moving, setMoving] = useState(false);

  const go = async (surah: number, ayahNo: number) => {
    setMoving(true);
    try {
      await Api.kidsSavePosition(surah, ayahNo);
      setPlace({ surah, ayah: ayahNo });
      void qc.invalidateQueries({ queryKey: ['kids-home'] });
    } finally {
      setMoving(false);
    }
  };

  const a = ayah.data;
  const name = a ? ((isArabic ? a.surah_name_ar : a.surah_name) ?? a.surah_name ?? String(a.surah)) : '';
  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.kidsGround }}>
      <Stack.Screen options={{ headerShown: false }} />
      <ScrollView contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 12, paddingBottom: 32, gap: 16 }}>
        <Button label={t('kids.home')} icon="back" variant="link" onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} />
        {ayah.isLoading ? (
          <V2Loading />
        ) : ayah.isError || !a ? (
          <V2Error error={ayah.error} onRetry={() => ayah.refetch()} />
        ) : (
          <>
            <Text weight="semibold" tone="muted" style={{ fontSize: 17, lineHeight: 24 }}>
              {name} · {t('kids.verseOf', { n: a.ayah, total: a.ayah_count })}
            </Text>
            <Card padding={24} style={{ borderRadius: 32, minHeight: 220, justifyContent: 'center' }}>
              <Text quran align="center" testID="kids-ayah" style={{ fontSize: 34, lineHeight: 72 }}>
                {a.text}
              </Text>
            </Card>
            <Listen url={a.audio_url} credit={a.audio_credit} />
            <Text variant="sm" tone="muted" align="center">
              {a.credit}
            </Text>
            <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6 }}>
              <Icon name="star-fill" size={20} color={c.gold} />
              <Text weight="semibold" testID="kids-read-count">
                {t('kids.versesRead', { count: a.ayat_read })}
              </Text>
            </View>
            <View style={{ flexDirection: 'row', gap: 12 }}>
              <View style={{ flex: 1 }}>
                <Button label={t('kids.back')} icon="back" size="lg" variant="quiet" full disabled={!a.has_previous || moving} onPress={() => void go(a.surah, a.ayah - 1)} />
              </View>
              <View style={{ flex: 1 }}>
                <Button
                  label={a.has_next ? t('kids.next') : t('kids.nextSurah')}
                  iconEnd="chevron"
                  size="lg"
                  variant="gold"
                  full
                  disabled={(!a.has_next && a.surah >= 114) || moving}
                  onPress={() => void (a.has_next ? go(a.surah, a.ayah + 1) : go(a.surah + 1, 1))}
                  testID="kids-next"
                />
              </View>
            </View>
          </>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}
