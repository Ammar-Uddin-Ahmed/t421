import { router } from 'expo-router';
import { useEffect, useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { useTracks } from '@/api/hooks';
import { useAuth } from '@/auth/AuthProvider';
import { AuthShell, FormError } from '@/components/AuthShell';
import { Button } from '@/components/Button';
import { Pill } from '@/components/primitives';
import { Text } from '@/components/Text';
import { TextField } from '@/components/TextField';
import { useDirection } from '@/i18n';
import { prefsStorage, type Prefs } from '@/lib/storage';
import { space, trackPalette, useTheme } from '@/theme';

export default function Register() {
  const colors = useTheme();
  const { t } = useTranslation();
  const { lang } = useDirection();
  const { register } = useAuth();
  const tracks = useTracks();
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

  const p = prefs.track ? trackPalette(prefs.track, colors) : null;

  return (
    <AuthShell title={t('auth.registerTitle')} subtitle={t('auth.registerSubtitle')}>
      {prefs.track || prefs.learnerType ? (
        <View style={{ gap: space.xs }}>
          <Text variant="caption" muted weight="semibold">
            {t('auth.yourChoices').toUpperCase()}
          </Text>
          <View style={{ flexDirection: 'row', gap: space.xs, flexWrap: 'wrap' }}>
            {prefs.track && p ? <Pill label={t(`tracks.${prefs.track}`)} color={p.text} background={p.tint} /> : null}
            {prefs.learnerType ? <Pill label={t(`learnerTypes.${prefs.learnerType}`)} /> : null}
          </View>
        </View>
      ) : null}
      <View style={{ gap: space.md }}>
        <FormError message={formError} />
        <TextField label={t('auth.name')} value={name} onChangeText={setName} autoComplete="name" textContentType="name" error={error?.field('name')} />
        <TextField
          label={t('auth.email')}
          value={email}
          onChangeText={setEmail}
          autoCapitalize="none"
          keyboardType="email-address"
          autoComplete="email"
          textContentType="emailAddress"
          error={error?.field('email')}
        />
        <TextField
          label={t('auth.password')}
          value={password}
          onChangeText={setPassword}
          secureTextEntry
          autoComplete="new-password"
          textContentType="newPassword"
          hint={t('auth.passwordHint')}
          error={error?.field('password')}
        />
        <TextField label={t('auth.passwordConfirm')} value={confirm} onChangeText={setConfirm} secureTextEntry onSubmitEditing={submit} />
        <Button title={t('auth.register')} onPress={submit} loading={busy} full size="lg" />
      </View>
      <View style={{ flexDirection: 'row', justifyContent: 'center', gap: 6, flexWrap: 'wrap' }}>
        <Text muted>{t('auth.haveAccount')}</Text>
        <Pressable accessibilityRole="link" onPress={() => router.replace('/login')}>
          <Text weight="semibold" color={colors.brand}>
            {t('auth.signIn')}
          </Text>
        </Pressable>
      </View>
    </AuthShell>
  );
}
