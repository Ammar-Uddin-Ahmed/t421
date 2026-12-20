/**
 * Child-only routing: after the parent's password, pick which child uses this device. The child picked last is
 * listed first. Handing over logs the device into that child's own account, so no other child's data is loaded.
 */
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useQuery } from '@tanstack/react-query';
import { Redirect, router, Stack } from 'expo-router';
import { useEffect, useState } from 'react';
import { Alert, ScrollView } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useAuth } from '@/auth/AuthProvider';
import { V2Error, V2Loading } from '@/components/V2Screen';
import { useTheme } from '@/theme';
import { Button, Card, Text } from '@/ui';

export const LAST_CHILD_KEY = 'lisan.kids.last-child';

export default function SwitchChild() {
  const c = useTheme();
  const { t } = useTranslation();
  const { user, switchAccount } = useAuth();
  const q = useQuery({ queryKey: ['children'], queryFn: Api.children, enabled: !!user && !user.is_minor });
  const [last, setLast] = useState<string | null>(null);
  const [busy, setBusy] = useState<number | null>(null);

  useEffect(() => {
    AsyncStorage.getItem(LAST_CHILD_KEY).then(setLast, () => setLast(null));
  }, []);

  if (!user) return <Redirect href="/" />;
  if (user.is_minor) return <Redirect href="/kids/qaida" />;

  const open = async (id: number) => {
    setBusy(id);
    try {
      const res = await Api.kidsHandover(id);
      await AsyncStorage.setItem(LAST_CHILD_KEY, String(id));
      await switchAccount(res.token, res.user);
      router.replace('/kids/qaida');
    } catch (e) {
      Alert.alert(t('common.errorTitle'), e instanceof ApiError ? e.message : t('common.errorBody'));
    } finally {
      setBusy(null);
    }
  };

  const children = [...(q.data ?? [])].sort((a, b) => Number(String(b.id) === last) - Number(String(a.id) === last));

  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.kidsGround }}>
      <Stack.Screen options={{ headerShown: false }} />
      <ScrollView contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 12, paddingBottom: 32, gap: 16 }}>
        <Card style={{ gap: 14 }} testID="kids-switch">
          <Text variant="h2" role="heading">{t('qaidaPlayer.switchChild')}</Text>
          <Text tone="muted">{t('qaidaPlayer.switchChildBody')}</Text>
          {q.isLoading ? (
            <V2Loading />
          ) : q.isError ? (
            <V2Error error={q.error} onRetry={() => q.refetch()} />
          ) : children.length === 0 ? (
            <Text>{t('qaidaPlayer.noChildren')}</Text>
          ) : (
            children.map((ch) => {
              const isLast = String(ch.id) === last;
              return (
                <Button
                  key={ch.id}
                  label={isLast ? `${ch.nickname} · ${t('qaidaPlayer.lastActive')}` : ch.nickname}
                  variant={isLast ? 'gold' : 'quiet'}
                  size="lg"
                  full
                  loading={busy === ch.id}
                  disabled={busy !== null}
                  onPress={() => void open(ch.id)}
                  testID="kids-switch-child"
                />
              );
            })
          )}
          <Button label={t('qaidaPlayer.parentArea')} variant="link" onPress={() => router.replace('/parent')} />
        </Card>
      </ScrollView>
    </SafeAreaView>
  );
}
