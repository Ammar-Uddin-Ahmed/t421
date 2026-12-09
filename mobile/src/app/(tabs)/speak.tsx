import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useCurrentLesson } from '@/hooks/useCurrentLesson';
import { features } from '@/lib/features';
import { onDark } from '@/theme';
import { Button, Card, Chip, CurvedHeader, HeroPanel, Text } from '@/ui';

/**
 * Speak tab (the raised centre button; Redesign v2 board M03 header and panel). Voice scoring is not built, so this opens the current lesson in listen-and-read mode (the existing lesson
 * screen). "Hold to speak" exists only behind features.voice_scoring (off): a disabled shell with no recording behind it.
 */
export default function Speak() {
  const { t } = useTranslation();
  const current = useCurrentLesson();
  const href = current.href;

  return (
    <V2Screen edges={[]} contentStyle={{ paddingBottom: 120 }}>
      <View style={{ marginHorizontal: -20, marginTop: -12 }}>
        <CurvedHeader title={t('tabs.speak')} />
      </View>
      {current.isLoading ? (
        <V2Loading />
      ) : current.enrollments.isError && !current.enrollments.data ? (
        <V2Error error={current.enrollments.error} onRetry={() => current.enrollments.refetch()} />
      ) : current.next && href ? (
        <HeroPanel padding={18} style={{ borderRadius: 24, gap: 10 }}>
          <Chip tone="dark" icon="speaker" label={t('speak.listenRead')} />
          <Text variant="h2" tone="onFill" style={{ lineHeight: 30 }}>
            {current.next.lesson.title}
          </Text>
          <Text variant="sm" color={onDark.soft}>
            {t('speak.listenReadBody')}
          </Text>
          <Button
            label={current.next.lesson.has_phrases ? t('speaking.practise') : t('speak.open')}
            variant="gold"
            press
            full
            icon="play-fill"
            onPress={() =>
              current.next?.lesson.has_phrases && current.active
                ? router.push({ pathname: '/practice/[lessonId]', params: { lessonId: String(current.next.lesson.id), enrollmentId: String(current.active.id) } })
                : router.push(href)
            }
          />
        </HeroPanel>
      ) : (
        <Card>
          <V2Empty icon="mic" title={t('speak.empty')} body={t('speak.emptyBody')} action={t('home.browse')} onAction={() => router.push('/courses')} />
        </Card>
      )}
      {features.voice_scoring ? (
        <View>
          <Button label={t('play.holdToSpeak')} icon="mic" variant="primary" size="lg" full disabled />
        </View>
      ) : null}
    </V2Screen>
  );
}
