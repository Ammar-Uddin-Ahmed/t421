import { router } from 'expo-router';
import { useRef, useState, type ComponentRef } from 'react';
import { Pressable, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { useAuth } from '@/auth/AuthProvider';
import { AuthShell, FormError } from '@/components/AuthShell';
import { FeatureGate } from '@/components/FeatureGate';
import { Button, Text, TextField } from '@/ui';

/** G-2: parent sign-up opens only while the parent_registration server flag is on. */
export default function GuardedRegisterParent() {
  return (
    <FeatureGate name="parent_registration" fallback="/login">
      <RegisterParent />
    </FeatureGate>
  );
}

function RegisterParent() {
  const { t } = useTranslation();
  const { registerParent } = useAuth();
  const emailRef = useRef<ComponentRef<typeof TextInput>>(null);
  const passwordRef = useRef<ComponentRef<typeof TextInput>>(null);
  const confirmRef = useRef<ComponentRef<typeof TextInput>>(null);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [formError, setFormError] = useState<string | null>(null);

  const submit = async () => {
    setError(null);
    setFormError(null);
    if (!name.trim() || !email.trim() || !password) return setFormError(t('auth.required'));
    if (password !== confirm) return setFormError(t('auth.passwordsDontMatch'));
    setBusy(true);
    try {
      await registerParent({ name: name.trim(), email: email.trim(), password, password_confirmation: confirm });
      // The protected stack swaps to (tabs), which sends parents to the parent area.
    } catch (e) {
      if (e instanceof ApiError) {
        setError(e);
        if (e.isNetwork) setFormError(t('common.networkError'));
        else if (!e.errors) setFormError(e.message);
      } else setFormError(t('common.errorBody'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <AuthShell title={t('parent.signUpTitle')} subtitle={t('parent.signUpSubtitle')}>
      <View style={{ gap: 16 }}>
        <FormError message={formError} />
        <TextField
          label={t('auth.name')}
          value={name}
          onChangeText={setName}
          autoComplete="name"
          textContentType="name"
          returnKeyType="next"
          onSubmitEditing={() => emailRef.current?.focus()}
          error={error?.field('name')}
        />
        <TextField
          inputRef={emailRef}
          label={t('auth.email')}
          value={email}
          onChangeText={setEmail}
          autoCapitalize="none"
          keyboardType="email-address"
          autoComplete="email"
          textContentType="emailAddress"
          returnKeyType="next"
          onSubmitEditing={() => passwordRef.current?.focus()}
          error={error?.field('email')}
        />
        <TextField
          inputRef={passwordRef}
          label={t('auth.password')}
          value={password}
          onChangeText={setPassword}
          secureTextEntry
          autoComplete="new-password"
          textContentType="newPassword"
          returnKeyType="next"
          onSubmitEditing={() => confirmRef.current?.focus()}
          helper={t('auth.passwordHint')}
          error={error?.field('password')}
        />
        <TextField
          inputRef={confirmRef}
          label={t('auth.passwordConfirm')}
          value={confirm}
          onChangeText={setConfirm}
          secureTextEntry
          autoComplete="new-password"
          textContentType="newPassword"
          returnKeyType="go"
          onSubmitEditing={submit}
        />
        <Button label={t('parent.create')} variant="gold" onPress={submit} loading={busy} full size="lg" />
      </View>
      <View style={{ flexDirection: 'row', justifyContent: 'center', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
        <Text tone="muted">{t('auth.haveAccount')}</Text>
        <Pressable accessibilityRole="link" style={{ minHeight: 44, justifyContent: 'center' }} onPress={() => router.replace('/login')}>
          <Text weight="semibold" tone="teal">
            {t('auth.signIn')}
          </Text>
        </Pressable>
      </View>
    </AuthShell>
  );
}
