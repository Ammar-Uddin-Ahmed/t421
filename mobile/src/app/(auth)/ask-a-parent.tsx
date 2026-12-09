import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { AuthShell } from '@/components/AuthShell';
import { useFeature } from '@/lib/useFeature';
import { Button, Text } from '@/ui';

/**
 * D-5: shown after the sign-up age question when a parent or guardian needs to set up the learner (both apps).
 * It never names the cut-off. Parent sign-up opens only while the parent_registration server flag is on.
 */
export default function AskAParent() {
  const { t } = useTranslation();
  const parentSignUp = useFeature('parent_registration');

  return (
    <AuthShell title={t('auth.askParentTitle')} subtitle={t('auth.askParentBody')}>
      <View style={{ gap: 16 }}>
        {parentSignUp ? (
          <Button label={t('auth.askParentCta')} icon="group" variant="gold" full onPress={() => router.replace('/register-parent')} />
        ) : (
          <Text accessibilityRole="text" tone="muted">
            {t('auth.askParentClosed')}
          </Text>
        )}
        <Button label={t('auth.backToLogin')} variant="quiet" full onPress={() => router.replace('/login')} />
      </View>
    </AuthShell>
  );
}
