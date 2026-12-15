/**
 * Guided Qaida in kids mode (F-013, F-117). The child taps Start once; the player shows each item very large, plays its
 * sound (only from an approved recitation source; none yet, so it waits in silence and says so), gives a "your turn"
 * pause, repeats, and moves on by itself, saving the place after every item. After a short round it stops with "Well
 * done". Steps and items come unchanged from the server's Qaida (the same one the grown-ups' Qaida page shows).
 * Child accounts only; needs kids_mode and qaida (the server answers 404 otherwise).
 */
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Redirect, router, Stack } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import type { KidsQaida } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { FeatureGate } from '@/components/FeatureGate';
import { V2Error, V2Loading } from '@/components/V2Screen';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { useTheme } from '@/theme';
import { Button, Card, Icon, Text } from '@/ui';

/** Silent pacing while no approved sound exists, and the "your turn" pause. */
const LISTEN_MS = 2500;
const TURN_MS = 3000;
/** Each item is said this many times before moving on. */
const REPEATS = 2;

type Phase = 'ready' | 'listen' | 'turn' | 'paused' | 'well';

export default function GuardedKidQaida() {
  const { user } = useAuth();
  if (!user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="kids_mode" fallback="/">
      <KidQaida />
    </FeatureGate>
  );
}

function KidQaida() {
  const c = useTheme();
  const { t } = useTranslation();
  const q = useQuery({ queryKey: ['kids-qaida'], queryFn: Api.kidsQaida });

  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.kidsGround }}>
      <Stack.Screen options={{ headerShown: false }} />
      <ScrollView contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 12, paddingBottom: 32, gap: 16 }}>
        <Button label={t('kids.home')} icon="back" variant="link" onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} />
        {q.isLoading ? (
          <V2Loading />
        ) : q.isError || !q.data ? (
          <V2Error error={q.error} onRetry={() => q.refetch()} />
        ) : q.data.finished ? (
          <Card padding={32} style={{ borderRadius: 32, alignItems: 'center', gap: 12 }} testID="kids-qaida-finished">
            <Icon name="star-fill" size={64} color={c.gold} />
            <Text variant="h2" align="center">{t('kids.qaidaDone')}</Text>
          </Card>
        ) : (
          // Keyed by step and place so a new round starts from a fresh player.
          <Player key={`${q.data.step}-${q.data.item}`} session={q.data} />
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

function Player({ session }: { session: KidsQaida }) {
  const c = useTheme();
  const { t } = useTranslation();
  const qc = useQueryClient();
  const [item, setItem] = useState(session.item);
  const [phase, setPhase] = useState<Phase>('ready');
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const rep = useRef(0);
  const done = useRef(0);
  const turnRef = useRef<() => void>(() => {});

  const url = session.items[item]?.audio_url ?? null;
  const audio = usePhraseAudio(url, () => turnRef.current());

  const wait = (ms: number, then: () => void) => {
    if (timer.current) clearTimeout(timer.current);
    timer.current = setTimeout(then, ms);
  };
  useEffect(() => () => {
    if (timer.current) clearTimeout(timer.current);
  }, []);

  const next = useCallback(async () => {
    const last = item + 1 >= session.items.length;
    const to = last ? { step: session.step + 1, item: 0 } : { step: session.step, item: item + 1 };
    try {
      await Api.kidsQaidaMove(to.step, to.item);
    } catch {
      setPhase('paused');
      return;
    }
    done.current += 1;
    rep.current = 0;
    if (last || done.current >= session.round_size) {
      setPhase('well');
      return;
    }
    setItem(to.item);
    setPhase('listen');
  }, [item, session]);

  const turn = useCallback(() => {
    setPhase('turn');
    wait(TURN_MS, () => {
      rep.current += 1;
      if (rep.current < REPEATS) setPhase('listen');
      else void next();
    });
  }, [next]);
  useEffect(() => {
    turnRef.current = turn;
  }, [turn]);

  // Entering "listen" (also for a new item): play the approved sound, or wait in silence when there is none.
  useEffect(() => {
    if (phase !== 'listen') return;
    if (audio.available) void audio.play();
    else wait(LISTEN_MS, turn);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [phase, item]);

  const pause = () => {
    if (timer.current) clearTimeout(timer.current);
    audio.stop();
    setPhase('paused');
  };

  const more = () => void qc.invalidateQueries({ queryKey: ['kids-qaida'] });

  return (
    <View style={{ gap: 16 }}>
      <Text weight="semibold" tone="muted" testID="kids-qaida-step" style={{ fontSize: 17, lineHeight: 24 }}>
        {t('kids.stepOf', { n: session.step + 1, total: session.step_count })} · {session.step_title}
      </Text>
      <Card padding={24} style={{ borderRadius: 32, minHeight: 260, justifyContent: 'center', alignItems: 'center' }}>
        <Text
          arabic
          align="center"
          testID="kids-qaida-item"
          style={{ fontSize: 72, lineHeight: 120, transform: [{ scale: phase === 'listen' ? 1.1 : 1 }] }}
        >
          {session.items[item]?.text}
        </Text>
        <View style={{ minHeight: 32, marginTop: 8 }} accessibilityLiveRegion="polite">
          {phase === 'listen' ? (
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
              <Icon name="speaker" size={24} color={c.ink} />
              <Text weight="semibold" style={{ fontSize: 22, lineHeight: 30 }}>{t('kids.listen')}</Text>
            </View>
          ) : phase === 'turn' ? (
            <Text weight="semibold" style={{ fontSize: 22, lineHeight: 30, color: c.em }}>{t('kids.yourTurn')}</Text>
          ) : null}
        </View>
      </Card>
      {session.audio_pending ? (
        <View testID="kids-qaida-audio-pending" style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, opacity: 0.8 }}>
          <Icon name="speaker" size={20} color={c.ink2} />
          <Text variant="sm" tone="muted" style={{ flexShrink: 1 }}>{t('kids.qaidaAudioPending')}</Text>
        </View>
      ) : session.audio_credit ? (
        <Text variant="sm" tone="muted" align="center" testID="kids-qaida-audio-credit">{session.audio_credit}</Text>
      ) : null}
      {phase === 'ready' || phase === 'paused' ? (
        <Button
          label={phase === 'paused' ? t('kids.playAgain') : t('kids.start')}
          icon="play"
          size="lg"
          variant="gold"
          full
          testID="kids-qaida-start"
          onPress={() => {
            rep.current = 0;
            setPhase('listen');
          }}
        />
      ) : phase === 'well' ? (
        <View style={{ alignItems: 'center', gap: 12 }} testID="kids-qaida-well-done">
          <Icon name="star-fill" size={56} color={c.gold} />
          <Text variant="h2">{t('kids.wellDone')}</Text>
          <Button label={t('kids.more')} size="lg" variant="gold" full onPress={more} />
        </View>
      ) : (
        <Button label={t('kids.pause')} icon="pause" size="lg" variant="quiet" full testID="kids-qaida-pause" onPress={pause} />
      )}
    </View>
  );
}
