import { router } from 'expo-router';
import { useEffect, useRef, useState, type ComponentRef } from 'react';
import { Pressable, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { useTracks } from '@/api/hooks';
import { useAuth } from '@/auth/AuthProvider';
import { AuthShell, FormError } from '@/components/AuthShell';
import { useDirection } from '@/i18n';
import { accentPref } from '@/lib/accentPref';
import { prefsStorage, type Prefs } from '@/lib/storage';
import { Button, Chip, Text, TextField } from '@/ui';

export default function Register() {
  const { t } = useTranslation();
  const { lang } = useDirection();
  const { register, updateProfile } = useAuth();
  const tracks = useTracks();
  const emailRef = useRef<ComponentRef<typeof TextInput>>(null);
  const passwordRef = useRef<ComponentRef<typeof TextInput>>(null);
  const confirmRef = useRef<ComponentRef<typeof TextInput>>(null);
  const [prefs, setPrefs] = useState<Prefs>({});
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [formError, setFormError] = useState<string | null>(null);

  useEffect(() => {
    prefsStorage.get().then(setPrefs);
  }, []);

  const submit = async () => {
    setError(null);
    setFormError(null);
    if (!name.trim() || !email.trim() || !password) return setFormError(t('auth.required'));
    if (password !== confirm) return setFormError(t('auth.passwordsDontMatch'));
    setBusy(true);
    try {
      const trackId = tracks.data?.find((tr) => tr.code === prefs.track)?.id ?? null;
      await register({
        name: name.trim(),
        email: email.trim(),
        password,
        password_confirmation: confirm,
        locale: lang,
        learner_type: prefs.learnerType,
        preferred_track_id: trackId,
      });
      await prefsStorage.merge({ onboardingStep: 0 });
      const dialectId = await accentPref.get();
      if (dialectId !== null) {
        try {
          await updateProfile({ dialect_id: dialectId });
        } catch {
          // the learner can change the accent later in Me
        }
        await accentPref.set(null);
      }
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
    <AuthShell title={t('auth.registerTitle')} subtitle={t('auth.registerSubtitle')}>
      {prefs.track || prefs.learnerType ? (
        <View style={{ gap: 8 }}>
          <Text variant="cap" tone="muted">{t('auth.yourChoices')}</Text>
          <View style={{ flexDirection: 'row', gap: 8, flexWrap: 'wrap' }}>
            {prefs.track ? <Chip tone={prefs.track === 'quran' ? 'em' : 'teal'} label={t(`tracks.${prefs.track}`)} /> : null}
            {prefs.learnerType ? <Chip tone="dim" label={t(`learnerTypes.${prefs.learnerType}`)} /> : null}
          </View>
        </View>
      ) : null}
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
        <Button label={t('auth.register')} variant="gold" onPress={submit} loading={busy} full size="lg" />
      </View>
      <View style={{ flexDirection: 'row', justifyContent: 'center', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
        <Text tone="muted">{t('auth.haveAccount')}</Text>
        <Pressable accessibilityRole="link" style={{ minHeight: 44, justifyContent: "center" }} onPress={() => router.replace('/login')}>
          <Text weight="semibold" tone="teal">
            {t('auth.signIn')}
          </Text>
        </Pressable>
      </View>
    </AuthShell>
  );
}
