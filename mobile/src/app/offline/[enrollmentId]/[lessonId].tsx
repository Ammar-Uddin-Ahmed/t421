/**
 * An offline lesson (F-096): the saved text and reviewed phrases. "Mark as done" is queued on the phone and sent when
 * back online; the server then applies the same rules as online (lesson order, quiz gate, points once).
 */
import { useQueryClient } from '@tanstack/react-query';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useAuth } from '@/auth/AuthProvider';
import { SectionTitle, V2Empty, V2Loading, V2Screen } from '@/components/V2Screen';
import { offlineKeys, useSavedPack } from '@/hooks/useOffline';
import { finishLessonOffline, syncOutbox } from '@/lib/offline';
import { Button, Card, Chip, Text, TopBar } from '@/ui';

export default function OfflineLesson() {
  const { t } = useTranslation();
  const { user } = useAuth();
  const qc = useQueryClient();
  const { enrollmentId, lessonId } = useLocalSearchParams<{ enrollmentId: string; lessonId: string }>();
  const eid = Number(enrollmentId);
  const lid = Number(lessonId);
  const pack = useSavedPack(eid);
  const [saving, setSaving] = useState(false);
  const uid = user?.id ?? 0;

  const back = () => (router.canGoBack() ? router.back() : router.replace({ pathname: '/offline/[enrollmentId]', params: { enrollmentId: String(eid) } }));
  if (pack.isLoading) {
    return (
      <V2Screen>
        <V2Loading />
      </V2Screen>
    );
  }
  const lesson = pack.data?.lessons.find((l) => l.id === lid);

  const finish = async () => {
    setSaving(true);
    try {
      await finishLessonOffline(uid, eid, lid);
      await qc.invalidateQueries({ queryKey: offlineKeys.pack(uid, eid) });
      await qc.invalidateQueries({ queryKey: offlineKeys.outbox(uid) });
      // Try at once; if offline the event stays queued for later.
      const results = await syncOutbox(uid);
      if (results && results.length > 0) {
        void qc.invalidateQueries({ queryKey: offlineKeys.outbox(uid) });
        if (results.some((r) => r.result === 'applied')) void qc.invalidateQueries({ predicate: (q) => q.queryKey[0] !== 'offline' });
      }
    } finally {
      setSaving(false);
    }
  };

  return (
    <V2Screen>
      <Stack.Screen options={{ headerShown: false }} />
      <TopBar title={lesson?.title ?? t('offline.title')} onBack={back} />
      {!lesson || lesson.locked || lesson.content === null ? (
        <V2Empty icon="lock" title={t('offline.locked')} />
      ) : (
        <>
          <Text variant="sm" tone="muted">
            {lesson.module}
          </Text>
          <Card>
            <Text style={{ lineHeight: 26 }} testID="offline-lesson-content">
              {lesson.content}
            </Text>
          </Card>
          {lesson.phrases.length > 0 ? (
            <>
              <SectionTitle title={t('offline.phrases')} />
              {lesson.phrases.map((ph) => (
                <Card key={ph.id} style={{ gap: 4 }}>
                  <Text variant="h3" style={{ writingDirection: 'rtl', textAlign: 'right' }}>
                    {ph.text_ar}
                  </Text>
                  {ph.transliteration ? (
                    <Text variant="sm" tone="muted">
                      {ph.transliteration}
                    </Text>
                  ) : null}
                  <Text>{ph.meaning}</Text>
                </Card>
              ))}
            </>
          ) : null}
          <View style={{ gap: 8 }}>
            {lesson.completed ? (
              <View testID="offline-lesson-done">
                <Chip label={t('offline.done')} tone="ok" />
              </View>
            ) : lesson.quiz_required ? (
              <Text tone="muted">{t('offline.quizOnline')}</Text>
            ) : (
              <Button label={t('offline.markDone')} loading={saving} onPress={() => void finish()} testID="offline-mark-done" />
            )}
          </View>
        </>
      )}
    </V2Screen>
  );
}
