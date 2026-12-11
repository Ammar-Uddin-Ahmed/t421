import { useVideoPlayer, VideoView } from 'expo-video';
import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { EmbedPlayer } from '@/components/EmbedPlayer';
import { resolveMediaUrl } from '@/lib/media';
import { onDark, useTheme } from '@/theme';
import { HeroPanel, Icon, Text } from '@/ui';

function FilePlayer({ url }: { url: string }) {
  const player = useVideoPlayer(resolveMediaUrl(url), (p) => {
    p.play();
  });
  return <VideoView player={player} nativeControls fullscreenOptions={{ enable: true }} style={{ width: '100%', height: '100%' }} contentFit="contain" />;
}

/**
 * The lesson video, played inside the app (never in an outside browser). Like the web lesson page (owner decision
 * D-3), nothing loads until the learner presses play: a self-hosted file plays in the native player, a YouTube or
 * Vimeo link in its embedded player. The server never sends YouTube or Vimeo links to child accounts.
 */
export function LessonVideo({ videoUrl, embedUrl, tone }: { videoUrl: string | null; embedUrl?: string | null; tone: 'em' | 'teal' }) {
  const c = useTheme();
  const { t } = useTranslation();
  const [playing, setPlaying] = useState(false);

  if (!videoUrl && !embedUrl) return null;

  if (playing) {
    return (
      <View
        style={{ aspectRatio: 16 / 9, borderRadius: 24, overflow: 'hidden', backgroundColor: '#000' }}
        accessibilityLabel={t('enrollment.lessonVideo')}
        testID="lesson-video-player">
        {embedUrl ? <EmbedPlayer url={embedUrl} title={t('enrollment.lessonVideo')} /> : <FilePlayer url={videoUrl!} />}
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
