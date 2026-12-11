import { useEffect, useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { LessonPlayerData } from '@/api/types';
import { resolveMediaUrl } from '@/lib/media';
import { useTheme } from '@/theme';
import { Card, Icon, Text } from '@/ui';

/**
 * F-105 lesson player parts for both apps: chapters, captions, transcript and the course playlist. expo-video only
 * shows subtitle tracks that are inside the video stream, so the admin's WebVTT file is read here and the current
 * line is drawn under the picture (the same file the websites give to the browser as a <track>).
 */

export type CaptionCue = { start: number; end: number; text: string };

function toSeconds(stamp: string): number {
  const parts = stamp.trim().split(':').map(Number);
  return parts.reduce((total, part) => total * 60 + part, 0);
}

/** Cues of a WebVTT file. Anything that is not a timed cue (header, notes, styles) is skipped; tags are removed. */
export function parseWebVtt(source: string): CaptionCue[] {
  if (!/^(﻿)?WEBVTT/.test(source)) return [];
  const cues: CaptionCue[] = [];
  for (const block of source.replace(/\r\n?/g, '\n').split(/\n{2,}/)) {
    const lines = block.split('\n');
    const timing = lines.findIndex((line) => line.includes('-->'));
    if (timing < 0) continue;
    const match = /^\s*([\d:.]+)\s+-->\s+([\d:.]+)/.exec(lines[timing]);
    if (!match) continue;
    const text = lines
      .slice(timing + 1)
      .join('\n')
      .replace(/<[^>]+>/g, '')
      .trim();
    if (text) cues.push({ start: toSeconds(match[1]), end: toSeconds(match[2]), text });
  }
  return cues;
}

export function cueAt(cues: CaptionCue[], seconds: number): string | null {
  return cues.find((cue) => seconds >= cue.start && seconds < cue.end)?.text ?? null;
}

/** Downloads and parses one caption file. Returns no cues on any failure: the transcript stays available. */
export function useCaptionCues(url: string | null | undefined): CaptionCue[] {
  const [loaded, setLoaded] = useState<{ url: string; cues: CaptionCue[] } | null>(null);
  useEffect(() => {
    let alive = true;
    if (!url) return;
    fetch(resolveMediaUrl(url))
      .then((response) => (response.ok ? response.text() : ''))
      .then((text) => {
        if (alive) setLoaded({ url, cues: parseWebVtt(text) });
      })
      .catch(() => undefined);
    return () => {
      alive = false;
    };
  }, [url]);
  return url && loaded?.url === url ? loaded.cues : [];
}

/** The caption track for the app language, else the first one. */
export function pickCaption(captions: LessonPlayerData['captions'] | undefined, lang: string) {
  return captions?.find((c) => c.lang === lang) ?? captions?.[0] ?? null;
}

export function formatTime(seconds: number): string {
  const s = Math.max(0, Math.floor(seconds));
  const h = Math.floor(s / 3600);
  const m = Math.floor((s % 3600) / 60);
  const pad = (n: number) => String(n).padStart(2, '0');
  return h > 0 ? `${h}:${pad(m)}:${pad(s % 60)}` : `${pad(m)}:${pad(s % 60)}`;
}

/** Chapter list. With a self-hosted video each chapter seeks the player; a YouTube or Vimeo player only lists them. */
export function ChapterList({ chapters, onSeek }: { chapters: LessonPlayerData['chapters']; onSeek?: (seconds: number) => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  if (!chapters.length) return null;
  return (
    <Card style={{ gap: 4 }} testID="lesson-chapters">
      <Text weight="bold">{t('enrollment.chapters')}</Text>
      {!onSeek ? (
        <Text variant="sm" tone="muted">
          {t('enrollment.chaptersHint')}
        </Text>
      ) : null}
      {chapters.map((chapter) => {
        const time = formatTime(chapter.start_seconds);
        const row = (
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 44 }}>
            <Text variant="sm" weight="bold" tone="gold" style={{ width: 56, writingDirection: 'ltr' }}>
              {time}
            </Text>
            <Text style={{ flex: 1 }}>{chapter.title}</Text>
          </View>
        );
        return onSeek ? (
          <Pressable
            key={`${chapter.start_seconds}-${chapter.title}`}
            role="button"
            accessibilityLabel={`${chapter.title}. ${t('enrollment.playFrom', { time })}`}
            onPress={() => onSeek(chapter.start_seconds)}
            style={({ pressed }) => ({ borderRadius: 12, paddingHorizontal: 6, backgroundColor: pressed ? c.line : 'transparent' })}
            testID={`chapter-${chapter.start_seconds}`}>
            {row}
          </Pressable>
        ) : (
          <View key={`${chapter.start_seconds}-${chapter.title}`} style={{ paddingHorizontal: 6 }}>
            {row}
          </View>
        );
      })}
    </Card>
  );
}

/** The transcript, folded away behind a toggle so the screen stays short. */
export function TranscriptCard({ text }: { text: string | null | undefined }) {
  const { t } = useTranslation();
  const [open, setOpen] = useState(true);
  if (!text) return null;
  return (
    <Card style={{ gap: 8 }} testID="lesson-transcript">
      <Pressable
        role="button"
        accessibilityState={{ expanded: open }}
        accessibilityLabel={open ? t('enrollment.hideTranscript') : t('enrollment.showTranscript')}
        onPress={() => setOpen((v) => !v)}
        style={{ minHeight: 44, justifyContent: 'center' }}
        testID="transcript-toggle">
        <Text weight="bold">{t('enrollment.videoTranscript')}</Text>
        <Text variant="sm" tone="muted">
          {open ? t('enrollment.hideTranscript') : t('enrollment.showTranscript')}
        </Text>
      </Pressable>
      {open ? (
        <>
          <Text variant="sm" weight="bold">
            {t('enrollment.videoTranscriptDescription')}
          </Text>
          <Text style={{ lineHeight: 26 }}>{text}</Text>
        </>
      ) : null}
    </Card>
  );
}

/** Every lesson of the course in order. Locked lessons (LessonGate) show only their title and cannot be opened. */
export function PlaylistCard({ playlist, onOpen }: { playlist: LessonPlayerData['playlist']; onOpen: (lessonId: number) => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  if (playlist.length < 2) return null;
  return (
    <Card style={{ gap: 2 }} testID="lesson-playlist">
      <Text weight="bold" style={{ marginBottom: 4 }}>
        {t('enrollment.playlist')}
      </Text>
      {playlist.map((item) => {
        const state = item.locked ? t('enrollment.locked') : item.current ? t('enrollment.current') : item.completed ? t('enrollment.completed') : '';
        return (
          <Pressable
            key={item.id}
            role="button"
            disabled={item.locked || item.current}
            accessibilityState={{ disabled: item.locked, selected: item.current }}
            accessibilityLabel={[item.title, state].filter(Boolean).join(', ')}
            onPress={() => onOpen(item.id)}
            style={{ flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 44, paddingHorizontal: 6, borderRadius: 12, backgroundColor: item.current ? c.line : 'transparent' }}
            testID={`playlist-${item.id}`}>
            <Icon name={item.locked ? 'lock' : item.completed ? 'check' : 'play-fill'} size={16} color={item.locked ? c.ink2 : c.ink} />
            <Text variant="sm" weight={item.current ? 'bold' : undefined} tone={item.locked ? 'muted' : 'ink'} style={{ flex: 1 }}>
              {item.title}
            </Text>
            <Text variant="sm" tone="muted">
              {t('common.minutes', { count: item.duration_minutes })}
            </Text>
          </Pressable>
        );
      })}
    </Card>
  );
}
