/**
 * Kids hand-over, the way back: the parent enters their password and the device switches back to the parent account.
 * Only for a child account a parent opened (the server answers 422 for a wrong password, 404 when the flag is off).
 */
import { Redirect, router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { ScrollView } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useAuth } from '@/auth/AuthProvider';
import { useTheme } from '@/theme';
import { Button, Card, Text, TextField } from '@/ui';

export default function GrownUps() {
  const c = useTheme();
  const { t } = useTranslation();
  const { user, switchAccount } = useAuth();
  // then=switch (child-only routing): after the password, the parent picks which child uses the device.
  // then=add-course: after the password, the parent lands on the course picker for this child.
  const { then, childId } = useLocalSearchParams<{ then?: string; childId?: string }>();
  const addCourse = then === 'add-course' && !!childId;
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  if (!user?.is_minor) return <Redirect href="/" />;

  const leave = async () => {
    setBusy(true);
    setError(null);
    try {
      const res = await Api.kidsExit(password);
      await switchAccount(res.token, res.user);
      if (then === 'switch') router.replace('/kids/switch');
      else if (addCourse) router.replace({ pathname: '/parent/courses/[id]', params: { id: String(childId) } });
      else router.replace('/parent');
    } catch (e) {
      setError(e instanceof ApiError && e.status === 422 ? t('kids.wrongPassword') : e instanceof ApiError ? e.message : t('common.errorBody'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.kidsGround }}>
      <Stack.Screen options={{ headerShown: false }} />
      <ScrollView contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 12, paddingBottom: 32, gap: 16 }} keyboardShouldPersistTaps="handled">
        <Button label={t('kids.backToKids')} icon="back" variant="link" onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} />
        <Card style={{ gap: 14 }}>
          <Text variant="h2" role="heading">
            {addCourse ? t('kids.addCourse') : t('kids.grownUps')}
          </Text>
          <Text tone="muted">{addCourse ? t('kids.addCourseBody', { name: user.name }) : t('kids.grownUpsBody')}</Text>
          <TextField
            label={t('kids.parentPassword')}
            value={password}
            onChangeText={setPassword}
            secureTextEntry
            autoComplete="current-password"
            textContentType="password"
            onSubmitEditing={() => void leave()}
            testID="kids-parent-password"
          />
          {error ? (
            <Text tone="bad" accessibilityLiveRegion="polite" testID="kids-exit-error">
              {error}
            </Text>
          ) : null}
          <Button label={addCourse ? t('kids.continue') : t('kids.leave')} variant="gold" full loading={busy} disabled={password.length === 0} onPress={() => void leave()} testID="kids-exit" />
        </Card>
      </ScrollView>
    </SafeAreaView>
  );
}
