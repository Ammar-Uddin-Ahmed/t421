import * as WebBrowser from 'expo-web-browser';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useTranscript } from '@/api/hooks';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Button, Card, Chip, Text } from '@/ui';

/** F-073: every course with progress, quiz and exam results, assignment grades and the certificate. Never paywalled. */
export default function TranscriptScreen() {
  const { t } = useTranslation();
  const q = useTranscript();

  if (q.isLoading) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (!q.data) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      </V2Screen>
    );
  }

  return (
    <V2Screen edges={['bottom']} refreshing={q.isRefetching} onRefresh={() => q.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('lms.transcript')} size="h2" />
        {q.data.length === 0 ? <Card><V2Empty icon="book" title={t('lms.noCourses')} /></Card> : null}
        {q.data.map((course) => (
          <Card key={course.enrollment_id} style={{ gap: 10 }} testID="transcript-course">
            <Text variant="sm" tone="muted">{`${course.track} · ${course.cohort}`}</Text>
            <Text variant="h3">{course.course}</Text>
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
              <Chip tone={course.certificate ? 'gold' : 'dim'} label={`${course.status_label} · ${course.progress_percent}%`} />
            </View>

            <Text variant="cap" tone="muted">{t('lms.quizzesAndExams')}</Text>
            {course.quizzes.length === 0 ? <Text tone="muted">{t('lms.noQuizzes')}</Text> : null}
            {course.quizzes.map((quiz) => (
              <View key={quiz.quiz_id} style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 8 }} accessible>
                <Text style={{ flex: 1 }}>{quiz.kind === 'exam' ? `${quiz.title} · ${t('lms.exam')}` : quiz.title}</Text>
                <Text tone={quiz.passed ? 'ok' : 'muted'}>
                  {quiz.attempts === 0 ? t('lms.notTaken') : `${quiz.best_score_percent ?? 0}% · ${quiz.passed ? t('lms.passed') : t('lms.notPassed')}`}
                </Text>
              </View>
            ))}

            <Text variant="cap" tone="muted">{t('lms.assignments')}</Text>
            {course.assignments.length === 0 ? <Text tone="muted">{t('lms.noAssignmentsHandedIn')}</Text> : null}
            {course.assignments.map((a) => (
              <View key={a.assignment_id} style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 8 }} accessible>
                <Text style={{ flex: 1 }}>{a.title}</Text>
                <Text tone="muted">{a.score == null ? t('lms.waitingForGrade') : `${a.score} / ${a.max_score}`}</Text>
              </View>
            ))}

            {course.certificate ? (
              <Button label={t('lms.viewCertificate')} variant="gold" press full onPress={() => WebBrowser.openBrowserAsync(course.certificate!.url)} />
            ) : null}
          </Card>
        ))}
      </View>
    </V2Screen>
  );
}
