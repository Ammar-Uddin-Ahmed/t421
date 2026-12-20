/**
 * Guided Qaida in kids mode (F-013, F-117). The child taps Start once; the player shows each item very large, plays its
 * sound (only from an approved recitation source; none yet, so it waits in silence and says so), gives a "your turn"
 * pause, repeats, and moves on by itself, saving the place after every item. After a short round it stops with "Well
 * done". Steps and items come unchanged from the server's Qaida (the same one the grown-ups' Qaida page shows).
 * Child accounts only; needs kids_mode and qaida (the server answers 404 otherwise).
 *
 * The new lesson player (QaidaLessonPlayer, shared engine, bundled audio, works offline) replaces it only when the app
 * was built with EXPO_PUBLIC_QAIDA_PLAYER_V2=1 AND the server's player_v2 is on. The server's answer is remembered,
 * so an offline launch opens the same player. Otherwise the existing player below stays.
 */
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Redirect, router, Stack } from 'expo-router';
import { useCallback, useEffect, useRef, useState } from 'react';
import { BackHandler, Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import type { KidsQaida } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { FeatureGate } from '@/components/FeatureGate';
import { QaidaLessonPlayer } from '@/components/QaidaLessonPlayer';
import { V2Error, V2Loading } from '@/components/V2Screen';
import { usePhraseAudio } from '@/hooks/usePhraseAudio';
import { ChildOnlyExits } from '@/qaida/ChildOnlyExits';
import { PLAYER_V2_BUILD, qaidaSessionQuery, useChildOnly } from '@/qaida/childOnly';
import { useTheme } from '@/theme';
import { Button, Card, Icon, Text } from '@/ui';

/** Silent pacing while no approved sound exists, and the "your turn" pause. */
const LISTEN_MS = 2500;
const TURN_MS = 3000;
/** Each item is said this many times before moving on. */
const REPEATS = 2;

type Phase = 'ready' | 'listen' | 'turn' | 'paused' | 'check' | 'well';

const PLAYER_V2_KEY = 'lisan.qaida.player-v2';

export default function GuardedKidQaida() {
  const { user } = useAuth();
  if (!user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="kids_mode" fallback="/">
      {PLAYER_V2_BUILD ? <ChooseQaidaPlayer childId={String(user.id)} /> : <KidQaida />}
    </FeatureGate>
  );
}

/** The server's player_v2 decides, remembered for offline launches. */
function ChooseQaidaPlayer({ childId }: { childId: string }) {
  const c = useTheme();
  // Read once: no refetch, so a lesson in progress is never restarted by new server data.
  const q = useQuery(qaidaSessionQuery);
  const childOnly = useChildOnly().active;
  // Child-only: the Android back button and iOS swipe-back do nothing here; the gate is the only way out.
  useEffect(() => {
    if (!childOnly) return;
    const sub = BackHandler.addEventListener('hardwareBackPress', () => true);
    return () => sub.remove();
  }, [childOnly]);
  const [remembered, setRemembered] = useState<boolean | null>(null);

  useEffect(() => {
    AsyncStorage.getItem(PLAYER_V2_KEY).then((v) => setRemembered(v === '1'), () => setRemembered(false));
  }, []);
  useEffect(() => {
    if (q.data) void AsyncStorage.setItem(PLAYER_V2_KEY, q.data.player_v2 ? '1' : '0');
  }, [q.data]);

  if (q.isPending || remembered === null) return <SafeAreaView style={{ flex: 1, backgroundColor: c.kidsGround }}><V2Loading /></SafeAreaView>;
  const on = q.data ? !!q.data.player_v2 : remembered;
  if (!on) return <KidQaida />;
  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.kidsGround }}>
      <Stack.Screen options={{ headerShown: false, gestureEnabled: !childOnly }} />
      <QaidaLessonPlayer childId={childId} session={q.data ?? null} exits={childOnly ? (close) => <ChildOnlyExits close={close} /> : undefined} />
    </SafeAreaView>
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
  const seen = useRef<number[]>([]);
  const [checkItems, setCheckItems] = useState<number[]>([]);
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
    if (!seen.current.includes(item)) seen.current.push(item);
    if (last || done.current >= session.round_size) {
      setCheckItems([...seen.current]);
      setPhase('check');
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

  if (phase === 'check') {
    return <QaidaCheck items={session.items} seen={checkItems} size={session.check_size} onDone={() => setPhase('well')} />;
  }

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

function shuffle<T>(a: T[]): T[] {
  return a.map((v) => [Math.random(), v] as const).sort((x, y) => x[0] - y[0]).map((p) => p[1]);
}

/**
 * Recognition after a round: "which one is this?" for items the child just saw. With an approved sound the child
 * listens; without one they match the shape shown. Wrong cards come from the same step. Two misses show the answer.
 */
function QaidaCheck({ items, seen, size, onDone }: { items: KidsQaida['items']; seen: number[]; size: number; onDone: () => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  const [qs] = useState(() =>
    items.length < 2
      ? []
      : shuffle(seen).slice(0, size).map((target) => ({
          target,
          opts: shuffle([target, ...shuffle(items.map((_, i) => i).filter((i) => i !== target)).slice(0, 2)]),
        })),
  );
  const [q, setQ] = useState(0);
  const [picked, setPicked] = useState<number | null>(null);
  const [reveal, setReveal] = useState(false);
  const misses = useRef(0);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const cur = qs[q];
  const audio = usePhraseAudio(cur ? items[cur.target].audio_url : null);

  useEffect(() => {
    if (!cur) onDone();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [cur]);
  useEffect(() => {
    if (cur && audio.available) void audio.play();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [q, audio.available]);
  useEffect(() => () => {
    if (timer.current) clearTimeout(timer.current);
  }, []);

  if (!cur) return null;

  const later = (ms: number, then: () => void) => {
    timer.current = setTimeout(then, ms);
  };
  const nextQ = () => {
    misses.current = 0;
    setPicked(null);
    setReveal(false);
    setQ((n) => n + 1);
  };
  const answer = (i: number) => {
    if (picked !== null || reveal) return;
    const right = i === cur.target;
    void Api.kidsQaidaAnswer(items[cur.target].key, right).catch(() => {});
    setPicked(i);
    if (right) {
      later(1200, nextQ);
      return;
    }
    misses.current += 1;
    later(700, () => {
      setPicked(null);
      if (audio.available) void audio.play();
      if (misses.current >= 2) {
        setReveal(true);
        later(2200, nextQ);
      }
    });
  };

  return (
    <Card padding={24} style={{ borderRadius: 32, alignItems: 'center', gap: 16 }} testID="kids-qaida-check">
      <Text weight="semibold" align="center" style={{ fontSize: 22, lineHeight: 30 }}>{t('kids.whichOne')}</Text>
      {audio.available ? (
        <Button label={t('kids.listenAgain')} icon="speaker" size="lg" variant="quiet" onPress={() => void audio.play()} />
      ) : (
        <Text arabic align="center" style={{ fontSize: 56, lineHeight: 96 }}>{items[cur.target].text}</Text>
      )}
      <View style={{ flexDirection: 'row-reverse', gap: 12, alignSelf: 'stretch' }}>
        {cur.opts.map((i) => {
          const good = (picked === i && i === cur.target) || (reveal && i === cur.target);
          const bad = picked === i && i !== cur.target;
          return (
            <Pressable
              key={i}
              testID="kids-qaida-option"
              accessibilityRole="button"
              accessibilityLabel={items[i].text}
              onPress={() => answer(i)}
              style={{
                flex: 1,
                minHeight: 112,
                borderRadius: 24,
                borderWidth: 4,
                borderColor: good ? c.ok : bad ? c.bad : 'transparent',
                backgroundColor: c.card,
                alignItems: 'center',
                justifyContent: 'center',
                transform: [{ scale: good ? 1.05 : 1 }],
              }}
            >
              <Text arabic align="center" style={{ fontSize: 40, lineHeight: 72 }}>{items[i].text}</Text>
            </Pressable>
          );
        })}
      </View>
      <View style={{ minHeight: 28, flexDirection: 'row', alignItems: 'center', gap: 6 }}>
        {picked !== null && picked === cur.target ? (
          <>
            <Icon name="star-fill" size={22} color={c.gold} />
            <Text weight="semibold" style={{ fontSize: 20, color: c.ok }}>{t('kids.yes')}</Text>
          </>
        ) : picked !== null ? (
          <Text weight="semibold" style={{ fontSize: 20 }}>{t('kids.tryAgain')}</Text>
        ) : reveal ? (
          <Text weight="semibold" style={{ fontSize: 20 }}>{t('kids.thisOne')}</Text>
        ) : null}
      </View>
    </Card>
  );
}
