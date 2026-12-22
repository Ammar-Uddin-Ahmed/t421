/**
 * The Qaida lesson player (kids mode): one screen, no navigation for the child. Per lesson: big letter, tap to hear
 * (slow repeat too), tap each vowel, "which one did you hear?", stars, next, by itself. Grown-ups reach progress, sound
 * and reset through the lock in the corner: press and hold, then a sum. The logic is the shared engine, wired by
 * useQaidaPlayer; this file is the look (Riwaq kids: green rounded header, gold action, raised tiles; light only).
 */
import { useEffect, useRef, useState, type ReactNode } from 'react';
import { Modal, Pressable, ScrollView, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { KidsQaida } from '@/api/types';
import { useDirection } from '@/i18n';
import { useQaidaPlayer } from '@/qaida/useQaidaPlayer';
import { quranFontFamily, useTheme } from '@/theme';
import { Button, Icon, Text } from '@/ui';

const HOLD_MS = 2000;
const chunky = (shadow: string, depth = 6) => ({ boxShadow: `0px ${depth}px 0px ${shadow}` }) as const;

/** exits: extra grown-up actions shown in the gate panel (child-only routing); given a function that closes the panel. */
export function QaidaLessonPlayer({ childId, session, exits }: { childId: string; session: KidsQaida | null; exits?: (close: () => void) => ReactNode }) {
  const c = useTheme();
  const { t } = useTranslation();
  const { isRTL } = useDirection();
  const p = useQaidaPlayer(childId, session);
  const v = p.view;
  // Arabic tiles always read right to left, whatever the interface language.
  const arabicRow = { flexDirection: isRTL ? 'row' : 'row-reverse' } as const;
  const glyphFont = { fontFamily: quranFontFamily('regular'), color: c.text } as const;
  const tile = { backgroundColor: c.card, borderRadius: 28, ...chunky(c.kidsShadow) } as const;
  const round = { width: 72, height: 72, borderRadius: 36, alignItems: 'center', justifyContent: 'center', backgroundColor: c.card, ...chunky(c.kidsShadow, 4) } as const;

  const [gate, setGate] = useState<'closed' | 'holding' | 'sum'>('closed');
  const [hold, setHold] = useState(0);
  const [sum, setSum] = useState({ a: 0, b: 0, answer: '', error: false });
  const [parentOpen, setParentOpen] = useState(false);
  const [confirmReset, setConfirmReset] = useState(false);
  const holdTimer = useRef<ReturnType<typeof setInterval> | null>(null);
  useEffect(() => () => { if (holdTimer.current) clearInterval(holdTimer.current); }, []);

  const holdStart = () => {
    setGate('holding');
    const started = Date.now();
    if (holdTimer.current) clearInterval(holdTimer.current);
    holdTimer.current = setInterval(() => {
      const pct = Math.min(1, (Date.now() - started) / HOLD_MS);
      setHold(pct);
      if (pct >= 1) {
        if (holdTimer.current) clearInterval(holdTimer.current);
        setSum({ a: 3 + Math.floor(Math.random() * 7), b: 3 + Math.floor(Math.random() * 7), answer: '', error: false });
        setGate('sum');
      }
    }, 50);
  };
  const holdEnd = () => {
    if (holdTimer.current) clearInterval(holdTimer.current);
    setHold(0);
    setGate((g) => (g === 'holding' ? 'closed' : g));
  };
  const checkSum = () => {
    if (Number(sum.answer) === sum.a + sum.b) {
      setGate('closed');
      setParentOpen(true);
      p.stopAudio();
    } else {
      setSum((s) => ({ ...s, answer: '', error: true }));
    }
  };
  const closeAll = () => {
    setGate('closed');
    setParentOpen(false);
    setConfirmReset(false);
  };

  return (
    <ScrollView contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 12, paddingBottom: 32, gap: 20 }} testID="qaida-player">
      {/* Green rounded header: stars, progress, grown-ups' corner. */}
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, borderRadius: 28, paddingHorizontal: 16, paddingVertical: 12, backgroundColor: c.teal, ...chunky(c.kidsShadow) }}>
        <View accessible accessibilityLabel={`${v.stars} ${t('qaidaPlayer.stars')}`} style={{ flexDirection: 'row', alignItems: 'center', gap: 6, minHeight: 48, paddingHorizontal: 14, borderRadius: 999, backgroundColor: 'rgba(255,255,255,0.15)' }} testID="qaida-stars">
          <Icon name="star-fill" size={22} color={c.gold} />
          <Text weight="semibold" color="#fff" style={{ fontSize: 20, lineHeight: 26 }}>{v.stars}</Text>
        </View>
        <View accessibilityRole="progressbar" accessibilityLabel={t('qaidaPlayer.progress')} accessibilityValue={{ min: 0, max: 100, now: Math.round(v.progress * 100) }} style={{ flex: 1, height: 16, borderRadius: 8, backgroundColor: 'rgba(255,255,255,0.25)', overflow: 'hidden' }}>
          <View style={{ width: `${Math.round(v.progress * 100)}%`, height: '100%', borderRadius: 8, backgroundColor: c.gold }} />
        </View>
        <Pressable onPressIn={holdStart} onPressOut={holdEnd} accessibilityRole="button" accessibilityLabel={t('qaidaPlayer.parentHold')} testID="qaida-parent"
                   style={{ width: 48, height: 48, borderRadius: 24, alignItems: 'center', justifyContent: 'center', backgroundColor: `rgba(255,255,255,${0.15 + hold * 0.45})` }}>
          <Icon name="lock" size={20} color="#fff" />
        </Pressable>
      </View>

      <View accessibilityLiveRegion="polite" style={{ minHeight: 460, alignItems: 'center', justifyContent: 'center', borderRadius: 32, paddingHorizontal: 16, paddingVertical: 32, backgroundColor: c.card, ...chunky(c.kidsShadow) }}>
        {!v.ready ? <Text tone="muted">…</Text> : null}
        {/* What this screen is for: one line, for the grown-up sitting with the child. */}
        {v.ready && v.stage && ['intro', 'hear', 'harakat', 'quiz'].includes(v.phase) ? (
          <View testID="qaida-stage" style={{ backgroundColor: '#f6ecd3', borderRadius: 999, paddingHorizontal: 14, paddingVertical: 4, marginBottom: 10 }}>
            <Text weight="semibold" style={{ fontSize: 15, lineHeight: 20, color: '#7a5a12' }}>{t(`qaidaPlayer.stage_${v.stage}` as 'qaidaPlayer.stage_letters')}{v.stageLesson ? ` · ${t('qaidaPlayer.stageLesson', { n: v.stageLesson, total: v.stageTotal })}` : ''}</Text>
          </View>
        ) : null}

        {v.ready && ['intro', 'hear', 'harakat', 'quiz', 'reward'].includes(v.phase) ? (
          <Text tone="muted" align="center" testID="qaida-step-hint" style={{ fontSize: 16, lineHeight: 22, marginBottom: 20, maxWidth: 520 }}>
            {t(`qaidaPlayer.hint_${v.phase === 'harakat' && v.joined ? (v.items.length === 2 ? 'joined_two' : 'joined') : v.phase === 'intro' && !v.hasOwnSound ? 'intro_group' : v.phase}` as 'qaidaPlayer.hint_intro')}
          </Text>
        ) : null}

        {v.ready && (v.phase === 'intro' || v.phase === 'hear') ? (
          <View style={{ alignItems: 'center', gap: 24, width: '100%' }}>
            <Pressable onPress={v.phase === 'intro' ? p.tapGlyph : () => p.replay()} accessibilityRole="button" accessibilityLabel={t(v.hasOwnSound ? 'qaidaPlayer.tapToHear' : 'qaidaPlayer.tapToStart')} testID="qaida-glyph"
                       style={{ ...tile, minWidth: 220, minHeight: 220, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 32 }}>
              <Text quran style={{ ...glyphFont, fontSize: 128, lineHeight: 200 }}>{v.glyph}</Text>
            </Pressable>
            {v.phase === 'intro' ? (
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                {v.hasOwnSound ? <Icon name="speaker" size={24} color={c.textMuted} /> : null}
                <Text weight="semibold" tone="muted" style={{ fontSize: 20, lineHeight: 26 }}>{t(v.hasOwnSound ? 'qaidaPlayer.tapToHear' : 'qaidaPlayer.tapToStart')}</Text>
              </View>
            ) : (
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 16 }}>
                <Pressable onPress={() => p.replay()} style={round} accessibilityRole="button" accessibilityLabel={t('qaidaPlayer.hearAgain')} testID="qaida-replay"><Icon name="speaker" size={32} color={c.text} /></Pressable>
                <Pressable onPress={() => p.replay(true)} style={round} accessibilityRole="button" accessibilityLabel={t('qaidaPlayer.hearSlowly')} testID="qaida-slow"><Icon name="gauge" size={32} color={c.text} /></Pressable>
                <Button label={t('qaidaPlayer.next')} variant="gold" size="lg" iconEnd="chevron" onPress={p.next} testID="qaida-next" />
              </View>
            )}
          </View>
        ) : null}

        {v.ready && v.phase === 'harakat' ? (
          <View style={{ alignItems: 'center', gap: 16, width: '100%' }}>
            {v.hasOwnSound ? <Text quran style={{ ...glyphFont, fontSize: 56, lineHeight: 90, color: c.textMuted }}>{v.glyph}</Text> : null}
            <View style={{ ...arabicRow, flexWrap: 'wrap', justifyContent: 'center', gap: 14 }}>
              {v.items.map((it, i) => (
                <Pressable key={i} onPress={() => p.tapItem(i)} accessibilityRole="button" accessibilityLabel={it.glyph} testID="qaida-item"
                           style={{ ...tile, width: 100, minHeight: 132, alignItems: 'center', justifyContent: 'center', borderWidth: 4, borderColor: it.heard ? c.teal : 'transparent' }}>
                  <Text quran style={{ ...glyphFont, fontSize: 56, lineHeight: 96 }}>{it.glyph}</Text>
                  {it.heard ? (
                    <View style={{ position: 'absolute', top: 6, end: 6, width: 26, height: 26, borderRadius: 13, alignItems: 'center', justifyContent: 'center', backgroundColor: c.teal }}>
                      <Icon name="check" size={14} color="#fff" />
                    </View>
                  ) : null}
                </Pressable>
              ))}
            </View>
            <Button label={t('qaidaPlayer.next')} variant="gold" size="lg" iconEnd="chevron" onPress={p.next} testID="qaida-harakat-next"
                    disabled={!v.items.every((it) => it.heard)} />
          </View>
        ) : null}

        {v.ready && v.phase === 'quiz' ? (
          <View style={{ alignItems: 'center', gap: 16, width: '100%' }}>
            <Text weight="semibold" align="center" style={{ fontSize: 24, lineHeight: 32 }}>{t('qaidaPlayer.whichHeard')}</Text>
            <View style={{ flexDirection: 'row', gap: 16 }}>
              <Pressable onPress={() => p.replay()} style={{ ...round, width: 60, height: 60 }} accessibilityRole="button" accessibilityLabel={t('qaidaPlayer.hearAgain')}><Icon name="speaker" size={28} color={c.text} /></Pressable>
              <Pressable onPress={() => p.replay(true)} style={{ ...round, width: 60, height: 60 }} accessibilityRole="button" accessibilityLabel={t('qaidaPlayer.hearSlowly')}><Icon name="gauge" size={28} color={c.text} /></Pressable>
            </View>
            <View style={{ ...arabicRow, justifyContent: 'center', gap: 14 }}>
              {v.choices.map((ch, i) => (
                <Pressable key={i} onPress={() => p.answer(i)} accessibilityRole="button" accessibilityLabel={ch.glyph} testID="qaida-choice"
                           style={{ ...tile, flex: 1, maxWidth: 140, minHeight: 150, alignItems: 'center', justifyContent: 'center', borderWidth: 4,
                                    borderColor: v.right === i ? c.success : v.wrong === i ? c.gold : 'transparent', transform: [{ scale: v.right === i ? 1.05 : 1 }] }}>
                  <Text quran style={{ ...glyphFont, fontSize: 60, lineHeight: 100 }}>{ch.glyph}</Text>
                </Pressable>
              ))}
            </View>
          </View>
        ) : null}

        {v.ready && v.phase === 'reward' ? (
          <View style={{ alignItems: 'center', gap: 16 }} testID="qaida-reward">
            <View style={{ flexDirection: 'row', gap: 12 }}>
              {Array.from({ length: v.lastStars }, (_, n) => <Icon key={n} name="star-fill" size={72} color={c.gold} />)}
            </View>
            <Text weight="semibold" style={{ fontSize: 30, lineHeight: 38 }}>{t('qaidaPlayer.wellDone')}</Text>
          </View>
        ) : null}

        {v.ready && (v.phase === 'soon' || v.phase === 'done') ? (
          <View style={{ alignItems: 'center', gap: 12 }} testID="qaida-soon">
            <Icon name="star-fill" size={64} color={c.gold} />
            <Text weight="semibold" align="center" style={{ fontSize: 26, lineHeight: 34 }}>{v.phase === 'done' ? t('qaidaPlayer.allDone') : t('qaidaPlayer.comingSoon')}</Text>
            <Text tone="muted" align="center" style={{ fontSize: 18, lineHeight: 26 }}>{t('qaidaPlayer.playAgainHint')}</Text>
            <Button label={t('qaidaPlayer.playAgain')} icon="play-fill" variant="gold" size="lg" onPress={p.replayAll} testID="qaida-replay-all" />
          </View>
        ) : null}
      </View>

      {/* Parental gate: a sum, after the hold. */}
      <Modal visible={gate === 'sum'} transparent animationType="fade" onRequestClose={closeAll}>
        <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', padding: 20, backgroundColor: 'rgba(0,0,0,0.4)' }}>
          <View style={{ width: '100%', maxWidth: 380, borderRadius: 28, padding: 24, gap: 12, backgroundColor: c.card }} testID="qaida-gate">
            <Text variant="h3" role="heading">{t('qaidaPlayer.grownUps')}</Text>
            <Text style={{ fontSize: 18 }}>{`${sum.a} + ${sum.b} = ?`}</Text>
            <TextInput value={sum.answer} onChangeText={(answer) => setSum((s) => ({ ...s, answer, error: false }))} keyboardType="number-pad" autoFocus onSubmitEditing={checkSum}
                       accessibilityLabel={`${sum.a} + ${sum.b}`} style={{ minHeight: 52, borderRadius: 16, borderWidth: 1, borderColor: c.subtle, paddingHorizontal: 16, fontSize: 20, color: c.text }} />
            {sum.error ? <Text tone="bad">{t('qaidaPlayer.notQuite')}</Text> : null}
            <View style={{ flexDirection: 'row', justifyContent: 'flex-end', gap: 12 }}>
              <Button label={t('qaidaPlayer.cancel')} variant="quiet" onPress={closeAll} />
              <Button label={t('qaidaPlayer.open')} variant="gold" onPress={checkSum} />
            </View>
          </View>
        </View>
      </Modal>

      {/* Grown-ups: progress, sound, start again. */}
      <Modal visible={parentOpen} transparent animationType="fade" onRequestClose={closeAll}>
        <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', padding: 20, backgroundColor: 'rgba(0,0,0,0.4)' }}>
          <View style={{ width: '100%', maxWidth: 440, borderRadius: 28, padding: 24, gap: 14, backgroundColor: c.card }} testID="qaida-parent-panel">
            <Text variant="h3" role="heading">{t('qaidaPlayer.title')}</Text>
            <View style={{ flexDirection: 'row', gap: 12 }}>
              <View style={{ flex: 1, borderRadius: 16, padding: 14, backgroundColor: c.surface2 }}>
                <Text tone="muted">{t('qaidaPlayer.lessons')}</Text>
                <Text weight="semibold" style={{ fontSize: 22, lineHeight: 30 }}>{`${v.lessonsDone} / ${v.lessonsTotal}`}</Text>
              </View>
              <View style={{ flex: 1, borderRadius: 16, padding: 14, backgroundColor: c.surface2 }}>
                <Text tone="muted">{t('qaidaPlayer.stars')}</Text>
                <Text weight="semibold" style={{ fontSize: 22, lineHeight: 30 }}>{v.stars}</Text>
              </View>
            </View>
            <Pressable onPress={p.toggleSound} accessibilityRole="switch" accessibilityState={{ checked: v.soundOn }} testID="qaida-sound"
                       style={{ minHeight: 56, borderRadius: 16, paddingHorizontal: 14, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', backgroundColor: c.surface2 }}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}><Icon name="speaker" size={20} color={c.text} /><Text weight="semibold">{t('qaidaPlayer.sound')}</Text></View>
              <View style={{ width: 48, height: 28, borderRadius: 14, padding: 4, alignItems: v.soundOn ? 'flex-end' : 'flex-start', backgroundColor: v.soundOn ? c.teal : c.subtle }}>
                <View style={{ width: 20, height: 20, borderRadius: 10, backgroundColor: '#fff' }} />
              </View>
            </Pressable>
            {!confirmReset ? (
              <Button label={t('qaidaPlayer.reset')} icon="refresh" variant="quiet" onPress={() => setConfirmReset(true)} testID="qaida-reset" />
            ) : (
              <View style={{ borderRadius: 16, padding: 14, gap: 10, backgroundColor: c.surface2 }}>
                <Text>{t('qaidaPlayer.resetConfirm')}</Text>
                <View style={{ flexDirection: 'row', justifyContent: 'flex-end', gap: 12 }}>
                  <Button label={t('qaidaPlayer.cancel')} variant="quiet" onPress={() => setConfirmReset(false)} />
                  <Button label={t('qaidaPlayer.startAgain')} variant="gold" onPress={() => { p.resetProgress(); closeAll(); }} testID="qaida-reset-confirm" />
                </View>
              </View>
            )}
            {exits ? exits(closeAll) : null}
            <View style={{ flexDirection: 'row', justifyContent: 'flex-end' }}>
              <Button label={t('qaidaPlayer.done')} variant="gold" onPress={closeAll} />
            </View>
            <Text variant="sm" tone="muted" testID="qaida-voice-credit">{t('qaidaPlayer.voiceCredit')}</Text>
          </View>
        </View>
      </Modal>
    </ScrollView>
  );
}
