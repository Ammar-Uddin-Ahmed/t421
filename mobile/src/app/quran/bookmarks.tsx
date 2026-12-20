/** Bookmarks and notes (F-012). Notes are kept for adults and teens; the server never stores one for a child account. */
import { useQueryClient } from '@tanstack/react-query';
import { router, Stack } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useAuth } from '@/auth/AuthProvider';
import { QuranGate } from '@/components/QuranStudyParts';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { QuranApi, useBookmarks, type Bookmark } from '@/lib/quranStudy';
import { Button, Card, Text, TextField } from '@/ui';

export default function BookmarksScreen() {
  return (
    <QuranGate>
      <Bookmarks />
    </QuranGate>
  );
}

function Bookmarks() {
  const { t } = useTranslation();
  const list = useBookmarks();
  return (
    <V2Screen edges={[]} gap={10} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.bookmarks') }} />
      {list.isLoading ? (
        <V2Loading />
      ) : list.isError ? (
        <V2Error error={list.error} onRetry={() => list.refetch()} />
      ) : (list.data ?? []).length === 0 ? (
        <V2Empty icon="bookmark" title={t('quranStudy.noBookmarks')} />
      ) : (
        (list.data ?? []).map((b) => <Row key={`${b.surah}:${b.ayah}`} b={b} />)
      )}
    </V2Screen>
  );
}

function Row({ b }: { b: Bookmark }) {
  const { t } = useTranslation();
  const { user } = useAuth();
  const qc = useQueryClient();
  const [note, setNote] = useState(b.note ?? '');
  const refresh = () => void qc.invalidateQueries({ queryKey: ['quran-bookmarks'] });
  return (
    <Card padding={14} style={{ gap: 8 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
        <Button label={`${b.surah}:${b.ayah}`} variant="link" onPress={() => router.push(`/quran/${b.surah}` as never)} />
        <Button label={t('quranStudy.removeBookmark')} size="sm" variant="clear" onPress={() => void QuranApi.deleteBookmark(b.surah, b.ayah).then(refresh)} />
      </View>
      {user?.is_minor ? null : (
        <>
          <TextField label={t('quranStudy.note')} value={note} onChangeText={setNote} />
          <Button label={t('quranStudy.save')} size="sm" variant="quiet" onPress={() => void QuranApi.saveBookmark(b.surah, b.ayah, note).then(refresh)} />
        </>
      )}
      <Text variant="sm" tone="muted">{b.updated_at?.slice(0, 10)}</Text>
    </Card>
  );
}
