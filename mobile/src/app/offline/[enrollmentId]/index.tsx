/** One saved offline pack (F-096): its lessons, read from the phone with no network. */
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { V2Empty, V2Loading, V2Screen } from '@/components/V2Screen';
import { useSavedPack } from '@/hooks/useOffline';
import { Card, Chip, Icon, Text, TopBar } from '@/ui';

export default function OfflineCourse() {
  const { t } = useTranslation();
  const { enrollmentId } = useLocalSearchParams<{ enrollmentId: string }>();
  const eid = Number(enrollmentId);
  const pack = useSavedPack(eid);

  const back = () => (router.canGoBack() ? router.back() : router.replace('/offline'));
  if (pack.isLoading) {
    return (
      <V2Screen>
        <V2Loading />
      </V2Screen>
    );
  }
  const p = pack.data;
  return (
    <V2Screen>
      <Stack.Screen options={{ headerShown: false }} />
      <TopBar title={p?.course ?? t('offline.title')} onBack={back} />
      {!p ? (
        <V2Empty icon="download" title={t('offline.notSaved')} />
      ) : (
        p.lessons.map((l) => (
          <Pressable
            key={l.id}
            testID={`offline-lesson-${l.id}`}
            disabled={l.locked}
            accessibilityRole="button"
            onPress={() => router.push({ pathname: '/offline/[enrollmentId]/[lessonId]', params: { enrollmentId: String(eid), lessonId: String(l.id) } })}>
            <Card style={{ gap: 4, opacity: l.locked ? 0.55 : 1 }}>
              <Text variant="sm" tone="muted">
                {l.module}
              </Text>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                <Text variant="h3" style={{ flex: 1 }}>
                  {l.title}
                </Text>
                {l.completed ? <Chip label={t('offline.done')} tone="ok" /> : l.locked ? <Icon name="lock" size={18} /> : null}
              </View>
            </Card>
          </Pressable>
        ))
      )}
    </V2Screen>
  );
}
