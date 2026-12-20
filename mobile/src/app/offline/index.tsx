/**
 * Offline packs (F-096), both apps. Saved packs live on this phone and open with no network, so this screen is not
 * behind a FeatureGate: what is saved always shows. Downloading needs the offline_packs server flag and a connection.
 * Packs hold course text and reviewed phrases only (no video or audio). They are wiped on sign-out.
 */
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { router, Stack } from 'expo-router';
import { useState } from 'react';
import { Alert, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import type { OfflinePackSummary } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { SectionTitle, V2Empty, V2Loading, V2Screen } from '@/components/V2Screen';
import { offlineKeys, useOfflineSync, useOutbox, useSavedPacks } from '@/hooks/useOffline';
import { deletePack, savePack, type SavedPackInfo } from '@/lib/offline';
import { useFeature } from '@/lib/useFeature';
import { Button, Card, Chip, Text, TopBar } from '@/ui';

const kb = (bytes: number) => Math.max(1, Math.round(bytes / 1024));

export default function OfflineScreen() {
  const { t } = useTranslation();
  const { user } = useAuth();
  const qc = useQueryClient();
  const uid = user?.id ?? 0;
  const on = useFeature('offline_packs');
  useOfflineSync();

  const saved = useSavedPacks();
  const queue = useOutbox();
  const available = useQuery({ queryKey: ['offline', 'available'], queryFn: Api.offlinePacks, enabled: on, retry: 0 });
  const [busy, setBusy] = useState<number | null>(null);

  const refreshLocal = () => {
    void qc.invalidateQueries({ queryKey: offlineKeys.saved(uid) });
    void qc.invalidateQueries({ queryKey: ['offline', 'pack', uid] });
  };

  const download = async (p: OfflinePackSummary) => {
    setBusy(p.enrollment_id);
    try {
      await savePack(uid, await Api.offlinePack(p.enrollment_id));
      refreshLocal();
    } catch (e) {
      Alert.alert(t('common.errorTitle'), e instanceof ApiError ? e.message : t('offline.downloadFailed'));
    } finally {
      setBusy(null);
    }
  };

  const remove = (p: SavedPackInfo) =>
    Alert.alert(t('offline.removeTitle'), t('offline.removeBody', { course: p.course }), [
      { text: t('common.cancel'), style: 'cancel' },
      {
        text: t('offline.remove'),
        style: 'destructive',
        onPress: async () => {
          await deletePack(uid, p.enrollment_id);
          refreshLocal();
        },
      },
    ]);

  const savedList = Object.values(saved.data ?? {});
  const pending = queue.data?.length ?? 0;
  const notSaved = (available.data ?? []).filter((p) => !saved.data?.[p.enrollment_id]);

  return (
    <V2Screen onRefresh={() => void available.refetch()} refreshing={available.isRefetching}>
      <Stack.Screen options={{ headerShown: false }} />
      <TopBar title={t('offline.title')} onBack={() => (router.canGoBack() ? router.back() : router.replace('/profile'))} />
      <Text tone="muted">{t('offline.intro')}</Text>
      {pending > 0 ? (
        <View testID="offline-pending">
          <Chip label={t('offline.pending', { count: pending })} tone="gold" />
        </View>
      ) : null}

      <SectionTitle title={t('offline.saved')} />
      {saved.isLoading ? (
        <V2Loading />
      ) : savedList.length === 0 ? (
        <Text tone="muted" testID="offline-none-saved">
          {t('offline.noneSaved')}
        </Text>
      ) : (
        savedList.map((p) => {
          const server = available.data?.find((a) => a.enrollment_id === p.enrollment_id);
          const outdated = !!server && server.version !== p.version;
          return (
            <Card key={p.enrollment_id} testID={`saved-pack-${p.enrollment_id}`} style={{ gap: 8 }}>
              <Text variant="h3">{p.course}</Text>
              <Text variant="sm" tone="muted">
                {t('offline.size', { kb: kb(p.size_bytes) })}
              </Text>
              {outdated ? <Chip label={t('offline.updateReady')} tone="gold" /> : null}
              <View style={{ flexDirection: 'row', gap: 8, flexWrap: 'wrap' }}>
                <Button label={t('offline.open')} onPress={() => router.push({ pathname: '/offline/[enrollmentId]', params: { enrollmentId: String(p.enrollment_id) } })} testID={`open-pack-${p.enrollment_id}`} />
                {outdated && server ? <Button label={t('offline.update')} variant="quiet" loading={busy === p.enrollment_id} onPress={() => void download(server)} /> : null}
                <Button label={t('offline.remove')} variant="link" onPress={() => remove(p)} testID={`remove-pack-${p.enrollment_id}`} />
              </View>
            </Card>
          );
        })
      )}

      {on ? (
        <>
          <SectionTitle title={t('offline.available')} />
          {available.isLoading ? (
            <V2Loading />
          ) : available.isError ? (
            <Text tone="muted">{t('offline.noConnection')}</Text>
          ) : notSaved.length === 0 ? (
            <V2Empty icon="download" title={t('offline.allSaved')} />
          ) : (
            notSaved.map((p) => (
              <Card key={p.enrollment_id} testID={`pack-${p.enrollment_id}`} style={{ gap: 8 }}>
                <Text variant="h3">{p.course}</Text>
                <Text variant="sm" tone="muted">
                  {t('offline.lessons', { count: p.lessons })} · {t('offline.size', { kb: kb(p.size_bytes) })}
                </Text>
                <Button label={t('offline.download')} icon="download" loading={busy === p.enrollment_id} onPress={() => void download(p)} testID={`download-pack-${p.enrollment_id}`} />
              </Card>
            ))
          )}
        </>
      ) : null}
    </V2Screen>
  );
}
