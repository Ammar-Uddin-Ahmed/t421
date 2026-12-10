import { useState } from 'react';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import type { CohortTutor } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { useTheme } from '@/theme';
import { Button, Chip, Text } from '@/ui';

/**
 * F-062, both apps: whether the teacher's credentials were checked, the average rating once enough learners have
 * rated, and (adult accounts only) a star rating. Stars only, no text. The server checks again that the learner is an
 * adult in one of this teacher's groups.
 */
export function TeacherTrust({ tutor }: { tutor: CohortTutor }) {
  const c = useTheme();
  const { t } = useTranslation();
  const { user } = useAuth();
  const [stars, setStars] = useState(0);
  const [saved, setSaved] = useState(false);
  const [busy, setBusy] = useState(false);
  const canRate = !!tutor.verified && !user?.is_minor;

  const save = async () => {
    setBusy(true);
    try {
      await Api.rateTutor(tutor.id, stars);
      setSaved(true);
    } finally {
      setBusy(false);
    }
  };

  return (
    <View style={{ gap: 8 }} testID="teacher-trust">
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, alignItems: 'center' }}>
        {tutor.verified ? <Chip tone="ok" icon="check" label={t('teacher.verified')} /> : <Chip label={t('teacher.unverified')} />}
        {tutor.rating ? (
          <Text variant="sm" tone="muted">
            {t('teacher.rating', { average: tutor.rating.average.toFixed(1), count: tutor.rating.count })}
          </Text>
        ) : null}
      </View>
      {canRate ? (
        <View style={{ gap: 6 }}>
          <Text variant="sm" weight="semibold" role="heading">
            {t('teacher.rate')}
          </Text>
          <View style={{ flexDirection: 'row', gap: 4 }} role="radiogroup" accessibilityLabel={t('teacher.rate')}>
            {[1, 2, 3, 4, 5].map((n) => (
              <Pressable
                key={n}
                role="radio"
                aria-checked={stars === n}
                accessibilityLabel={t('teacher.stars', { count: n })}
                onPress={() => {
                  setStars(n);
                  setSaved(false);
                }}
                style={{ width: 44, height: 44, alignItems: 'center', justifyContent: 'center', borderRadius: 22, backgroundColor: stars === n ? c.goldSoft : 'transparent' }}>
                <Text style={{ fontSize: 22 }} color={n <= stars ? c.warning : c.muted}>
                  ★
                </Text>
              </Pressable>
            ))}
          </View>
          {saved ? (
            <Text variant="sm" tone="muted">
              {t('teacher.saved')}
            </Text>
          ) : (
            <Button label={t('teacher.save')} size="sm" variant="quiet" disabled={stars === 0} loading={busy} onPress={save} />
          )}
        </View>
      ) : null}
    </View>
  );
}
