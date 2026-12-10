import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Redirect, router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import type { Scholarship } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { FeatureGate } from '@/components/FeatureGate';
import { V2Screen } from '@/components/V2Screen';
import { Button, Card, Text, TextField } from '@/ui';

/**
 * Ask for a scholarship (F-098, both apps). Adults only, one open request per course, a short optional reason; a person
 * decides and an award comes off the next order for this course. Opens only while the scholarships flag is on.
 */
export default function GuardedScholarship() {
  const { user } = useAuth();
  if (user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="scholarships" fallback="/">
      <ScholarshipScreen />
    </FeatureGate>
  );
}

const OPEN: Scholarship['status'][] = ['pending', 'awarded'];

function ScholarshipScreen() {
  const { t } = useTranslation();
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const qc = useQueryClient();
  const list = useQuery({ queryKey: ['scholarships'], queryFn: Api.scholarships });
  const mine = (list.data ?? []).filter((s) => s.course_slug === slug);
  const open = mine.find((s) => OPEN.includes(s.status));
  const [reason, setReason] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<string | null>(null);

  const run = async (action: () => Promise<unknown>, done: string) => {
    setBusy(true);
    setMessage(null);
    try {
      await action();
      setMessage(done);
      setReason('');
      await qc.invalidateQueries({ queryKey: ['scholarships'] });
    } catch (e) {
      setMessage(e instanceof ApiError && !e.isNetwork ? (e.field('reason') ?? e.field('course') ?? e.message) : t('common.errorBody'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      <Text role="heading" variant="h2">{t('scholarship.title')}</Text>
      <Text tone="muted">{t('scholarship.intro')}</Text>
      {open ? null : (
        <>
          <TextField label={t('scholarship.reason')} helper={t('scholarship.reasonHint')} value={reason} onChangeText={setReason} />
          <Button label={t('scholarship.send')} variant="gold" loading={busy} full onPress={() => run(() => Api.applyScholarship(slug, reason.trim() || null), t('scholarship.sent'))} />
        </>
      )}
      {message ? <Text role="alert" weight="semibold">{message}</Text> : null}
      <Text role="heading" weight="semibold">{t('scholarship.yours')}</Text>
      {mine.length === 0 ? <Text tone="muted">{t('scholarship.none')}</Text> : null}
      {mine.map((s) => (
        <Card key={s.id} style={{ gap: 6 }} testID={`scholarship-${s.status}`}>
          <Text weight="semibold">{t(`scholarship.status.${s.status}`, { percent: s.percent ?? 0 })}</Text>
          {s.status === 'declined' && s.decision_note ? <Text tone="muted">{s.decision_note}</Text> : null}
          {OPEN.includes(s.status) ? (
            <Button label={t('scholarship.withdraw')} variant="quiet" size="sm" disabled={busy} onPress={() => run(() => Api.withdrawScholarship(s.id), t('scholarship.withdrawn'))} />
          ) : null}
        </Card>
      ))}
      <Button label={t('scholarship.back')} variant="quiet" onPress={() => router.back()} />
    </V2Screen>
  );
}
