import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Redirect } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useAuth } from '@/auth/AuthProvider';
import { FeatureGate } from '@/components/FeatureGate';
import { V2Screen } from '@/components/V2Screen';
import { Button, Card, Text, TextField } from '@/ui';

/**
 * Ask a scholar (F-061, both apps). A verified human scholar answers; AI never does. Adults only: a child's question
 * goes through a parent, and the server refuses child accounts too. Opens only while scholar_questions is on.
 */
export default function GuardedAskAScholar() {
  const { user } = useAuth();
  if (user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="scholar_questions" fallback="/">
      <AskAScholar />
    </FeatureGate>
  );
}

function AskAScholar() {
  const { t } = useTranslation();
  const qc = useQueryClient();
  const questions = useQuery({ queryKey: ['scholar-questions'], queryFn: Api.scholarQuestions });
  const [question, setQuestion] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<string | null>(null);

  const send = async () => {
    setBusy(true);
    setMessage(null);
    try {
      const res = await Api.askScholar(question.trim());
      setMessage(res.message);
      setQuestion('');
      await qc.invalidateQueries({ queryKey: ['scholar-questions'] });
    } catch (e) {
      setMessage(e instanceof ApiError && !e.isNetwork ? (e.field('question') ?? e.message) : t('common.errorBody'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      <Text role="heading" variant="h2">{t('scholar.title')}</Text>
      <Text tone="muted">{t('scholar.intro')}</Text>
      <TextField label={t('scholar.yourQuestion')} value={question} onChangeText={setQuestion} />
      <Button label={t('scholar.send')} variant="gold" onPress={send} loading={busy} disabled={question.trim().length < 10} full />
      {message ? <Text role="alert" weight="semibold">{message}</Text> : null}
      <Text role="heading" weight="semibold">{t('scholar.yours')}</Text>
      {(questions.data ?? []).length === 0 ? <Text tone="muted">{t('scholar.none')}</Text> : null}
      {(questions.data ?? []).map((q) => (
        <Card key={q.id} style={{ gap: 6 }}>
          <Text>{q.question}</Text>
          <Text tone="muted">{q.status === 'answered' ? q.answer : q.status === 'declined' ? `${t('scholar.notAnswered')}: ${q.declined_reason ?? ''}` : t('scholar.waiting')}</Text>
        </Card>
      ))}
    </V2Screen>
  );
}
