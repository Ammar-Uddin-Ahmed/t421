import { useQuery } from '@tanstack/react-query';
import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import type { CaptionCue, LessonPlayer } from '@/api/types';
import { useTheme } from '@/theme';
import { Card, Chip, Icon, Text } from '@/ui';

const ARABIC = /[؀-ۿ]/;

function clock(seconds: number): string {
  const s = Math.floor(seconds);
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
}

/**
 * Everything around the lesson video (F-105, both apps): DEMO label, chapters, the transcript (DRAFT until a person
 * checks the captions), vocabulary, materials and who reviewed the lesson. The data comes from the same server payload
 * the websites use. `onSeek` jumps the in-app player to a time; without it, chapters and lines are shown as a list.
 */
export function LessonPlayerPanel({ enrollmentId, lessonId, onSeek }: { enrollmentId: number; lessonId: number; onSeek?: (seconds: number) => void }) {
  const query = useQuery({
    queryKey: ['lesson-player', enrollmentId, lessonId],
    queryFn: () => Api.lessonPlayer(enrollmentId, lessonId),
    staleTime: 60_000,
  });
  if (!query.data) return null;
  return <PlayerDetails player={query.data} onSeek={onSeek} />;
}

function PlayerDetails({ player, onSeek }: { player: LessonPlayer; onSeek?: (seconds: number) => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  const [showTranscript, setShowTranscript] = useState(false);
  const canSeek = !!onSeek && player.video?.type === 'file';

  return (
    <View style={{ gap: 14 }} testID="lesson-player">
      {player.is_demo ? (
        <Card style={{ flexDirection: 'row', gap: 10, alignItems: 'flex-start', borderStyle: 'dashed', borderColor: c.gold }} testID="lesson-demo">
          <Chip label="DEMO" tone="gold" />
          <Text variant="sm" style={{ flex: 1 }}>
            {t('player.demo')}
          </Text>
        </Card>
      ) : null}

      {player.video && player.resume_at > 0 ? (
        <Text variant="sm" tone="muted" testID="lesson-resume">
          {t('player.resume', { time: clock(player.resume_at) })}
        </Text>
      ) : null}

      {player.chapters.length > 0 ? (
        <Card style={{ gap: 4 }} testID="lesson-chapters">
          <Text variant="h3" role="heading">
            {t('player.chapters')}
          </Text>
          {player.chapters.map((chapter) => {
            const row = (
              <View style={{ flexDirection: 'row', gap: 14, alignItems: 'center', minHeight: 44 }}>
                <Text variant="sm" weight="semibold" style={{ width: 48, writingDirection: 'ltr' }} color={c.brand}>
                  {chapter.clock}
                </Text>
                <Text style={{ flex: 1 }}>{chapter.title}</Text>
              </View>
            );
            return canSeek ? (
              <Pressable key={chapter.starts_at} role="button" accessibilityLabel={t('player.playFrom', { time: chapter.clock }) + ', ' + chapter.title} onPress={() => onSeek!(chapter.starts_at)}>
                {row}
              </Pressable>
            ) : (
              <View key={chapter.starts_at}>{row}</View>
            );
          })}
        </Card>
      ) : null}

      {player.transcript ? (
        <Card style={{ gap: 8 }} testID="lesson-transcript">
          <Pressable
            role="button"
            aria-expanded={showTranscript}
            accessibilityLabel={showTranscript ? t('player.hideTranscript') : t('player.showTranscript')}
            onPress={() => setShowTranscript((v) => !v)}
            style={{ flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 44 }}>
            <Text variant="h3" role="heading" style={{ flex: 1 }}>
              {t('player.transcript')}
            </Text>
            {player.transcript.is_draft ? <Chip label={t('player.draft')} tone="gold" /> : null}
            <View style={{ transform: [{ rotate: showTranscript ? "-90deg" : "90deg" }] }}><Icon name="chevron" size={16} color={c.muted} /></View>
          </Pressable>
          {player.transcript.is_draft ? (
            <Text variant="sm" tone="muted">
              {t('player.captionsDraft')}
            </Text>
          ) : null}
          {showTranscript ? player.transcript.cues.map((cue, i) => <CueRow key={i} cue={cue} onSeek={canSeek ? onSeek : undefined} />) : null}
        </Card>
      ) : null}

      {player.vocabulary.length > 0 ? (
        <Card style={{ gap: 10 }} testID="lesson-vocabulary">
          <Text variant="h3" role="heading">
            {t('player.vocabulary')}
          </Text>
          {player.vocabulary.map((word, i) => (
            <View key={i} style={{ gap: 2, paddingVertical: 4 }}>
              <Text arabic style={{ fontSize: 22, lineHeight: 34, writingDirection: 'rtl', textAlign: 'right' }} weight="semibold">
                {word.term_ar}
              </Text>
              <Text variant="sm">
                {word.transliteration ? `${word.transliteration} · ` : ''}
                {word.meaning}
              </Text>
            </View>
          ))}
        </Card>
      ) : null}

      {player.materials.length > 0 ? (
        <Card style={{ gap: 4 }} testID="lesson-materials">
          <Text variant="h3" role="heading">
            {t('player.materials')}
          </Text>
          {player.materials.map((m) =>
            m.url ? (
              <Pressable key={m.id} role="link" onPress={() => WebBrowser.openBrowserAsync(m.url!)} style={{ flexDirection: 'row', gap: 10, alignItems: 'center', minHeight: 44 }}>
                <Icon name="file" size={16} color={c.brand} />
                <Text weight="semibold" color={c.brand}>
                  {m.title}
                </Text>
              </Pressable>
            ) : null,
          )}
        </Card>
      ) : null}

      <View style={{ flexDirection: 'row', gap: 8, alignItems: 'center' }} testID="lesson-review">
        <Icon name="shield-check" size={16} color={c.muted} />
        <Text variant="sm" tone="muted" style={{ flex: 1 }}>
          {player.review.reviewed
            ? t('player.reviewedBy', { name: player.review.reviewer ?? '', date: player.review.reviewed_at ?? '' })
            : t('player.notReviewed')}
        </Text>
      </View>
    </View>
  );
}

function CueRow({ cue, onSeek }: { cue: CaptionCue; onSeek?: (seconds: number) => void }) {
  const c = useTheme();
  const arabic = ARABIC.test(cue.text);
  const row = (
    <View style={{ flexDirection: 'row', gap: 12, alignItems: 'baseline', paddingVertical: 4 }}>
      <Text variant="sm" tone="muted" style={{ width: 44, writingDirection: 'ltr' }}>
        {clock(cue.start)}
      </Text>
      <Text arabic={arabic} style={{ flex: 1, lineHeight: 24, writingDirection: arabic ? 'rtl' : undefined }} color={c.text}>
        {cue.text}
      </Text>
    </View>
  );
  return onSeek ? (
    <Pressable role="button" onPress={() => onSeek(cue.start)}>
      {row}
    </Pressable>
  ) : (
    row
  );
}
