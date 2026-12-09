import { router } from 'expo-router';
import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { AuthShell, FormError } from '@/components/AuthShell';
import { Button, Text, TextField } from '@/ui';

/**
 * Forgot password (both apps). The server gives the same answer whether or not the email has an account, so this screen
 * does too. The emailed link opens the website's reset page; the new password signs the account out on every device.
 */
export default function ForgotPassword() {
  const { t } = useTranslation();
  const [email, setEmail] = useState('');
  const [busy, setBusy] = useState(false);
  const [sent, setSent] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [formError, setFormError] = useState<string | null>(null);

  const submit = async () => {
    setError(null);
    setFormError(null);
    if (!email.trim()) {
      setFormError(t('auth.required'));
      return;
    }
    setBusy(true);
    try {
      await Api.forgotPassword(email.trim());
      setSent(true);
    } catch (e) {
      if (e instanceof ApiError) {
        setError(e);
        if (e.isNetwork) setFormError(t('common.networkError'));
        else if (!e.errors) setFormError(e.message);
      } else {
        setFormError(t('common.errorBody'));
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthShell title={t('auth.forgotTitle')} subtitle={t('auth.forgotSubtitle')}>
      <View style={{ gap: 16 }}>
        {sent ? (
          <Text accessibilityRole="alert" weight="semibold" tone="teal">
            {t('auth.forgotSent')}
          </Text>
        ) : (
          <>
            <FormError message={formError} />
            <TextField
              label={t('auth.email')}
              value={email}
              onChangeText={setEmail}
              autoCapitalize="none"
              autoComplete="email"
              textContentType="emailAddress"
              keyboardType="email-address"
              returnKeyType="send"
              onSubmitEditing={submit}
              error={error?.field('email')}
            />
            <Button label={t('auth.forgotSend')} variant="gold" onPress={submit} loading={busy} full size="lg" />
          </>
        )}
      </View>
      <Pressable accessibilityRole="link" style={{ minHeight: 44, justifyContent: 'center', alignItems: 'center' }} onPress={() => router.replace('/login')}>
        <Text weight="semibold" tone="teal">
          {t('auth.backToLogin')}
        </Text>
      </Pressable>
    </AuthShell>
  );
}
