import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useAssignments, useSubmitAssignment } from '@/api/hooks';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { dateTime } from '@/lib/format';
import { useTheme } from '@/theme';
import { Button, Card, Chip, Text } from '@/ui';

/** F-070: read the tutor's instructions, hand in an answer (editable until graded), then see the grade. */
export default function AssignmentScreen() {
  const { t } = useTranslation();
  const { id, enrollmentId } = useLocalSearchParams<{ id: string; enrollmentId: string }>();
  const list = useAssignments(Number(enrollmentId));
  const assignment = list.data?.find((a) => a.id === Number(id));

  if (list.isLoading) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (!assignment) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Error error={list.error} onRetry={() => list.refetch()} />
      </V2Screen>
    );
  }

  const mine = assignment.submission;
  const graded = mine?.graded_at != null;
  const overdue = assignment.due_at != null && new Date(assignment.due_at) < new Date();

  return (
    <V2Screen edges={['bottom']} refreshing={list.isRefetching} onRefresh={() => list.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading eyebrow={t('lms.assignment')} title={assignment.title} size="h2" />
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          {assignment.due_at ? <Chip tone={overdue ? 'bad' : 'dim'} icon="calendar" label={t('lms.due', { date: dateTime(assignment.due_at) })} /> : null}
          <Chip tone="dim" label={t('lms.outOf', { max: assignment.max_score })} />
        </View>
        <Card>
          <Text selectable>{assignment.instructions}</Text>
        </Card>

        {graded && mine ? (
          <Card style={{ gap: 8 }} testID="assignment-grade">
            <Text variant="h3">{t('lms.yourGrade')}</Text>
            <Text variant="kpi">{`${mine.score} / ${assignment.max_score}`}</Text>
            {mine.feedback ? <Text>{mine.feedback}</Text> : null}
            <Text variant="cap" tone="muted">{t('lms.yourAnswer')}</Text>
            <Text selectable>{mine.body}</Text>
          </Card>
        ) : (
          <AnswerForm key={assignment.id} assignmentId={assignment.id} initial={mine?.body ?? ''} submittedAt={mine?.submitted_at ?? null} enrollmentId={Number(enrollmentId)} />
        )}
      </View>
    </V2Screen>
  );
}

/** The draft answer. Remounted per assignment (key), so its first value comes from the saved submission. */
function AnswerForm({ assignmentId, initial, submittedAt, enrollmentId }: { assignmentId: number; initial: string; submittedAt: string | null; enrollmentId: number }) {
  const c = useTheme();
  const { t } = useTranslation();
  const submit = useSubmitAssignment(enrollmentId);
  const [body, setBody] = useState(initial);
  return (
    <Card style={{ gap: 12 }}>
      <Text variant="h3" nativeID="answer-label">{t('lms.yourAnswer')}</Text>
      {submittedAt ? <Text tone="muted">{t('lms.submittedNote', { date: dateTime(submittedAt) })}</Text> : null}
      <TextInput
        testID="assignment-body"
        accessibilityLabel={t('lms.yourAnswer')}
        accessibilityLabelledBy="answer-label"
        value={body}
        onChangeText={setBody}
        multiline
        maxLength={10000}
        textAlignVertical="top"
        style={{ minHeight: 160, borderRadius: 16, borderWidth: 1.5, borderColor: c.line, backgroundColor: c.paper, color: c.ink, padding: 14, fontSize: 16, textAlign: 'auto' }}
      />
      {submit.isError ? <V2Error error={submit.error} /> : null}
      {submit.isSuccess ? <Text tone="ok" accessibilityLiveRegion="polite">{t('lms.handedIn')}</Text> : null}
      <Button
        testID="assignment-submit"
        label={submittedAt ? t('lms.updateAnswer') : t('lms.handIn')}
        variant="gold"
        press
        full
        disabled={body.trim().length === 0}
        loading={submit.isPending}
        onPress={() => submit.mutate({ assignmentId, body })}
      />
    </Card>
  );
}
