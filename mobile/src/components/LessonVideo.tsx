import { useVideoPlayer, VideoView } from 'expo-video';
import { useEffect, useRef, useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { EmbedPlayer } from '@/components/EmbedPlayer';
import { cueAt, useCaptionCues, type CaptionCue } from '@/components/LessonPlayerParts';
import { resolveMediaUrl } from '@/lib/media';
import { onDark, useTheme } from '@/theme';
import { HeroPanel, Icon, Text } from '@/ui';

type SeekRequest = { seconds: number; n: number } | null;

/**
 * A self-hosted file in the native player. F-105: starts at the resume point, jumps to a chapter on request, draws the
 * current WebVTT caption line under the picture, and reports the position (every 15 seconds and on pause).
 */
function FilePlayer({ url, startAt = 0, seek, cues, onPosition }: { url: string; startAt?: number; seek?: SeekRequest; cues: CaptionCue[]; onPosition?: (seconds: number) => void }) {
  const player = useVideoPlayer(resolveMediaUrl(url), (p) => {
    p.timeUpdateEventInterval = 1;
    if (startAt > 0) p.currentTime = startAt;
    p.play();
  });
  const [caption, setCaption] = useState<string | null>(null);
  const lastReported = useRef(-15);

  useEffect(() => {
    const time = player.addListener('timeUpdate', ({ currentTime }) => {
      setCaption(cues.length ? cueAt(cues, currentTime) : null);
      if (onPosition && Math.abs(currentTime - lastReported.current) >= 15) {
        lastReported.current = currentTime;
        onPosition(currentTime);
      }
    });
    const playing = player.addListener('playingChange', ({ isPlaying }) => {
      if (!isPlaying && onPosition) onPosition(player.currentTime);
    });
    return () => {
      time.remove();
      playing.remove();
    };
  }, [player, cues, onPosition]);

  useEffect(() => {
    if (!seek) return;
    player.seekBy(seek.seconds - player.currentTime);
    player.play();
  }, [player, seek]);

  return (
    <View style={{ width: '100%', height: '100%' }}>
      <VideoView player={player} nativeControls fullscreenOptions={{ enable: true }} style={{ width: '100%', height: '100%' }} contentFit="contain" />
      {caption ? (
        <View pointerEvents="none" style={{ position: 'absolute', left: 12, right: 12, bottom: 52, alignItems: 'center' }}>
          <Text
            color="#FFFFFF"
            align="center"
            style={{ backgroundColor: 'rgba(0,0,0,0.78)', paddingHorizontal: 10, paddingVertical: 4, borderRadius: 6 }}
            testID="lesson-caption">
            {caption}
          </Text>
        </View>
      ) : null}
    </View>
  );
}

/**
 * The lesson video, played inside the app (never in an outside browser). Like the web lesson page (owner decision
 * D-3), nothing loads until the learner presses play: a self-hosted file plays in the native player, a YouTube or
 * Vimeo link in its embedded player. The server never sends YouTube or Vimeo links to child accounts.
 */
export function LessonVideo({
  videoUrl,
  embedUrl,
  tone,
  captionsUrl,
  resumeSeconds = 0,
  seek = null,
  onPosition,
}: {
  videoUrl: string | null;
  embedUrl?: string | null;
  tone: 'em' | 'teal';
  /** F-105: WebVTT file for the app language (self-hosted video only). */
  captionsUrl?: string | null;
  resumeSeconds?: number;
  /** A chapter the learner chose: starts the player when needed and jumps there. */
  seek?: SeekRequest;
  onPosition?: (seconds: number) => void;
}) {
  const c = useTheme();
  const { t } = useTranslation();
  const [pressedPlay, setPlaying] = useState(false);
  // Choosing a chapter also starts the player.
  const playing = pressedPlay || !!seek;
  const [captionsOn, setCaptionsOn] = useState(true);
  const isFile = !embedUrl && !!videoUrl;
  // Like the video itself, the caption file loads only once the learner presses play.
  const cues = useCaptionCues(playing && isFile ? captionsUrl : null);

  if (!videoUrl && !embedUrl) return null;

  if (playing) {
    return (
      <View style={{ gap: 8 }}>
        <View
          style={{ aspectRatio: 16 / 9, borderRadius: 24, overflow: 'hidden', backgroundColor: '#000' }}
          accessibilityLabel={t('enrollment.lessonVideo')}
          testID="lesson-video-player">
          {embedUrl ? (
            <EmbedPlayer url={embedUrl} title={t('enrollment.lessonVideo')} />
          ) : (
            <FilePlayer url={videoUrl!} startAt={seek ? seek.seconds : resumeSeconds} seek={seek} cues={captionsOn ? cues : []} onPosition={onPosition} />
          )}
        </View>
        {cues.length ? (
          <Pressable
            role="switch"
            accessibilityState={{ checked: captionsOn }}
            accessibilityLabel={t('enrollment.captions')}
            onPress={() => setCaptionsOn((v) => !v)}
            style={{ alignSelf: 'flex-start', minHeight: 44, justifyContent: 'center', paddingHorizontal: 4 }}
            testID="captions-toggle">
            <Text variant="sm" weight="semibold" color={c.ink2}>
              {captionsOn ? t('enrollment.captionsOn') : t('enrollment.captionsOff')}
            </Text>
          </Pressable>
        ) : null}
      </View>
    );
  }

  return (
    <Pressable role="button" accessibilityLabel={t('enrollment.watchVideo')} testID="lesson-video-play" onPress={() => setPlaying(true)}>
      <HeroPanel tone={tone} padding={0} style={{ aspectRatio: 16 / 9, alignItems: 'center', justifyContent: 'center', gap: 8 }}>
        <View style={{ width: 64, height: 64, borderRadius: 32, backgroundColor: onDark.chip, alignItems: 'center', justifyContent: 'center' }}>
          <Icon name="play-fill" size={30} color={c.onBrand} />
        </View>
        <Text weight="semibold" color={c.onBrand}>
          {t('enrollment.watchVideo')}
        </Text>
      </HeroPanel>
    </Pressable>
  );
}
