import { router } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { useAddChild } from '@/api/hooks';
import { AGE_BANDS, type AgeBand } from '@/api/types';
import { FormError } from '@/components/AuthShell';
import { V2Screen } from '@/components/V2Screen';
import { Button, Chip, Text, TextField } from '@/ui';

export default function AddChild() {
  const { t } = useTranslation();
  const add = useAddChild();
  const [nickname, setNickname] = useState('');
  const [band, setBand] = useState<AgeBand | null>(null);
  const [error, setError] = useState<ApiError | null>(null);
  const [formError, setFormError] = useState<string | null>(null);

  const submit = async () => {
    setError(null);
    setFormError(null);
    if (!nickname.trim() || !band) return setFormError(t('auth.required'));
    try {
      await add.mutateAsync({ nickname: nickname.trim(), age_band: band });
      router.back();
    } catch (e) {
      if (e instanceof ApiError) {
        setError(e);
        if (e.isNetwork) setFormError(t('common.networkError'));
        else if (!e.errors) setFormError(e.message);
      } else setFormError(t('common.errorBody'));
    }
  };

  return (
    <V2Screen edges={[]} gap={16}>
      <FormError message={formError} />
      <TextField
        label={t('parent.nickname')}
        value={nickname}
        onChangeText={(v) => setNickname(v.slice(0, 30))}
        helper={t('parent.nicknameHint')}
        returnKeyType="done"
        error={error?.field('nickname')}
      />
      <View style={{ gap: 8 }}>
        <Text variant="cap" tone="muted">{t('parent.ageBand')}</Text>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          {AGE_BANDS.map((b) => (
            <Chip key={b} label={t('parent.bandYears', { band: b })} selected={band === b} onPress={() => setBand(b)} />
          ))}
        </View>
        {error?.field('age_band') ? <Text variant="sm" tone="bad">{error.field('age_band')}</Text> : null}
      </View>
      <Button label={t('parent.save')} variant="gold" full size="lg" loading={add.isPending} onPress={submit} />
    </V2Screen>
  );
}
