import { router } from 'expo-router';
import { useRef, useState, type ComponentRef } from 'react';
import { Pressable, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { useAuth } from '@/auth/AuthProvider';
import { AuthShell, FormError } from '@/components/AuthShell';
import { useFeature } from '@/lib/useFeature';
import { useRiwaq } from '@/theme';
import { Button, Text, TextField } from '@/ui';

export default function Login() {
  const parentSignUp = useFeature('parent_registration');
  const { t } = useTranslation();
  const r = useRiwaq();
  const { login } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const passwordRef = useRef<ComponentRef<typeof TextInput>>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [formError, setFormError] = useState<string | null>(null);

  const submit = async () => {
    setError(null);
    setFormError(null);
    if (!email.trim() || !password) {
      setFormError(t('auth.required'));
      return;
    }
    setBusy(true);
    try {
      await login(email.trim(), password);
      // The protected stack swaps to (tabs) automatically.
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
    <AuthShell title={t('auth.loginTitle')} subtitle={t('auth.loginSubtitle')}>
      <View style={{ gap: 16 }}>
        <FormError message={formError} />
        <TextField
          label={t('auth.email')}
          value={email}
          onChangeText={setEmail}
          autoCapitalize="none"
          autoComplete="email"
          textContentType="emailAddress"
          returnKeyType="next"
          onSubmitEditing={() => passwordRef.current?.focus()}
          keyboardType="email-address"
          error={error?.field('email')}
        />
        <TextField
          inputRef={passwordRef}
          label={t('auth.password')}
          value={password}
          onChangeText={setPassword}
          secureTextEntry
          autoComplete="password"
          textContentType="password"
          returnKeyType="go"
          onSubmitEditing={submit}
          error={error?.field('password')}
        />
        <Pressable accessibilityRole="link" style={{ minHeight: 44, justifyContent: 'center', alignSelf: 'flex-end' }} onPress={() => router.push('/forgot-password')}>
          <Text weight="semibold" tone="teal">
            {t('auth.forgotLink')}
          </Text>
        </Pressable>
        <Button label={t('auth.login')} variant="gold" onPress={submit} loading={busy} full size="lg" />
      </View>
      {!parentSignUp ? null : r.calm ? (
        // Lisan Quran: the parent route is prominent (families are a core audience).
        <Button label={t('parent.signUpLink')} icon="group" variant="quiet" full onPress={() => router.replace('/register-parent')} />
      ) : (
        <View style={{ flexDirection: 'row', justifyContent: 'center', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
          <Pressable accessibilityRole="link" style={{ minHeight: 44, justifyContent: 'center' }} onPress={() => router.replace('/register-parent')}>
            <Text weight="semibold" tone="teal">
              {t('parent.signUpLink')}
            </Text>
          </Pressable>
        </View>
      )}
      <View style={{ flexDirection: 'row', justifyContent: 'center', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
        <Text tone="muted">{t('auth.noAccount')}</Text>
        <Pressable accessibilityRole="link" style={{ minHeight: 44, justifyContent: "center" }} onPress={() => router.replace('/register')}>
          <Text weight="semibold" tone="teal">
            {t('auth.createOne')}
          </Text>
        </Pressable>
      </View>
    </AuthShell>
  );
}
