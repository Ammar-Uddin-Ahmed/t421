import { useQuery } from '@tanstack/react-query';
import { useLocalSearchParams, useRouter } from 'expo-router';
import * as Linking from 'expo-linking';
import { useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { FeatureGate } from '@/components/FeatureGate';
import { PracticeQuiz } from '@/components/PracticeQuiz';
import { StoryReader } from '@/components/StoryReader';
import type { ReligiousContentDetail } from '@/lib/religiousContent';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Button, Card, Chip, Text, TextField } from '@/ui';

const CATEGORIES = ['wording', 'source', 'translation', 'grading', 'other'] as const;

/**
 * Published religious content (board tooling, both apps): the text as the scholars approved it, its source and
 * attribution, who reviewed this version and when, the change log, and a way to report an error. Opens only while the
 * religious_content server flag is on; the server also refuses anything not published.
 */
export default function GuardedContent() {
  return (
    <FeatureGate name="religious_content" fallback="/">
      <ContentScreen />
    </FeatureGate>
  );
}

function ContentScreen() {
  const { t } = useTranslation();
  const router = useRouter();
  const params = useLocalSearchParams<{ id: string }>();
  const id = Number(params.id) || 0;
  const item = useQuery({ queryKey: ['content', id], queryFn: () => Api.content(id) as Promise<ReligiousContentDetail>, enabled: id > 0, retry: false });
  const [category, setCategory] = useState<(typeof CATEGORIES)[number]>('wording');
  const [note, setNote] = useState('');
  const [message, setMessage] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  if (item.isLoading) return <V2Screen edges={[]}><V2Loading /></V2Screen>;
  if (item.isError || !item.data) return <V2Screen edges={[]}><V2Error error={item.error} onRetry={() => item.refetch()} /></V2Screen>;
  const c = item.data;

  const report = async () => {
    setBusy(true);
    setMessage(null);
    try {
      const res = await Api.reportContent(id, category, note.trim());
      setMessage(res.message);
      setNote('');
    } catch (e) {
      setMessage(e instanceof ApiError && !e.isNetwork ? (e.field('note') ?? e.message) : t('common.errorBody'));
    } finally {
      setBusy(false);
    }
  };

  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      {c.is_demo ? <Chip tone="gold" label={t('content.demo')} /> : null}
      <Text role="heading" variant="h2">{c.title}</Text>
      {c.scenes?.length ? (
        <StoryReader key={c.id} scenes={c.scenes} illustrations={c.illustrations ?? []} questions={c.quiz ?? []} />
      ) : (
        <Card>
          <Text style={{ lineHeight: 28 }}>{c.text}</Text>
          {c.credit ? <Text variant="sm" tone="muted">{c.credit}</Text> : null}
        </Card>
      )}
      {c.explanation ? (
        <Card style={{ gap: 6 }} testID="content-explanation">
          <Text weight="semibold">{t('religiousContent.explanation')}</Text>
          <Text style={{ lineHeight: 26 }}>{c.explanation}</Text>
        </Card>
      ) : null}
      {c.lessons?.length ? (
        <Card style={{ gap: 6 }} testID="content-lessons">
          <Text weight="semibold">{t('religiousContent.lessons')}</Text>
          {c.lessons.map((lesson, i) => (
            <Text key={i} style={{ lineHeight: 24 }}>{'\u2022 '}{lesson}</Text>
          ))}
        </Card>
      ) : null}
      {c.quiz?.length && !c.scenes?.length ? <PracticeQuiz key={c.id} questions={c.quiz} /> : null}
      {c.source ? (
        <Card style={{ gap: 4 }}>
          <Text weight="semibold">{t('content.source')}</Text>
          <Text>{[c.source.name, c.source.edition, c.source.reference].filter(Boolean).join(' · ')}</Text>
          <Text variant="sm" tone="muted">{c.source.attribution}</Text>
          {c.hadith ? <Text>{t('content.grade', { grade: c.hadith.grade, authority: c.hadith.grading_authority })}</Text> : null}
        </Card>
      ) : null}
      {!c.source && c.references?.length ? (
        <Card style={{ gap: 10 }} testID="content-references">
          <Text weight="semibold">{t('content.source')}</Text>
          {c.references.map((r, i) => (
            <View key={i} style={{ gap: 2 }}>
              <Text
                role={r.content_item_id ? 'link' : undefined}
                tone={r.content_item_id ? 'teal' : 'ink'}
                onPress={r.content_item_id ? () => router.push({ pathname: '/content/[id]', params: { id: String(r.content_item_id) } }) : undefined}>
                {(c.references?.length ?? 0) > 1 ? `[${i + 1}] ` : ''}{r.title}
              </Text>
              {r.source || r.reference || r.grade ? <Text variant="sm" tone="muted">{[r.source, r.reference, r.grade].filter(Boolean).join(' · ')}</Text> : null}
            </View>
          ))}
        </Card>
      ) : null}
      {c.reference_detail ? (
        <Card style={{ gap: 4 }}>
          <Text weight="semibold">{t('religiousContent.references')}</Text>
          <Text arabic align="end" variant="sm" style={{ writingDirection: 'rtl', lineHeight: 24 }}>{c.reference_detail}</Text>
        </Card>
      ) : null}
      {c.source_url ? (
        <Button label={t('religiousContent.viewSource')} variant="quiet" icon="external" onPress={() => Linking.openURL(c.source_url as string)} />
      ) : null}
      <Card style={{ gap: 4 }}>
        <Text weight="semibold">{t('content.reviewedBy')}</Text>
        {c.reviewed_by.map((r, i) => (
          <View key={i} testID="content-reviewer">
            <Text>{[r.name ?? t('content.verifiedScholar'), r.school, r.date].filter(Boolean).join(' · ')}</Text>
            {r.qualifications ? <Text variant="sm" tone="muted">{r.qualifications}</Text> : null}
          </View>
        ))}
      </Card>
      <Card style={{ gap: 4 }}>
        <Text weight="semibold">{t('content.changes')}</Text>
        {c.changes.map((ch) => (
          <Text key={ch.version} variant="sm" tone="muted">{t('content.version', { n: ch.version })} · {ch.date} · {ch.note}</Text>
        ))}
      </Card>
      <Card style={{ gap: 10 }}>
        <Text weight="semibold">{t('content.report')}</Text>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          {CATEGORIES.map((k) => (
            <Chip key={k} label={t(`content.category.${k}`)} selected={category === k} onPress={() => setCategory(k)} />
          ))}
        </View>
        <TextField label={t('content.whatIsWrong')} value={note} onChangeText={setNote} />
        <Button label={t('content.sendReport')} variant="quiet" onPress={report} loading={busy} disabled={note.trim().length < 10} />
        {message ? <Text role="alert" weight="semibold">{message}</Text> : null}
      </Card>
    </V2Screen>
  );
}
