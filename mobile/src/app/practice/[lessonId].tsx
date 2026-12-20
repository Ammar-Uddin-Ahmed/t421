import { router, useLocalSearchParams } from 'expo-router';
import { useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { useAuth } from '@/auth/AuthProvider';
import { useCompletePhrase, useDialects, usePhraseVariant, usePhrases, useProgress } from '@/api/hooks';
import { PhraseCard, type AccentOption } from '@/components/PhraseParts';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useDirection } from '@/i18n';
import { Card, Text } from '@/ui';

/**
 * Speaking practice, listen-and-read mode (design mobile-03). One phrase at a time, in the learner's accent. Choosing another
 * accent fetches the variant of the current phrase only and applies to the later phrases too. Next phrase and Finish record the
 * phrase being left (mode 'listen', once per phrase per session) for the daily goal; a failure is only logged and never blocks
 * navigation. No praise, no confetti: the only feedback is a plain "N of M phrases today" line from the daily goal.
 */
export default function Practice() {
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const { user } = useAuth();
  const { lessonId, enrollmentId } = useLocalSearchParams<{ lessonId: string; enrollmentId?: string }>();
  const lessonNumber = Number(lessonId);

  const dialects = useDialects();
  const profileCode = dialects.data?.find((d) => d.id === user?.profile?.dialect_id)?.code;
  const [chosen, setChosen] = useState<string | undefined>();
  const [index, setIndex] = useState(0);
  const [tipsHidden, setTipsHidden] = useState(false);
  const complete = useCompletePhrase();
  const progress = useProgress();
  const recorded = useRef(new Set<number>());

  const phrases = usePhrases(dialects.isLoading ? undefined : lessonNumber, profileCode);
  const list = phrases.data?.phrases ?? [];
  const base = list[Math.min(index, Math.max(list.length - 1, 0))];
  const baseAccent = phrases.data?.dialect ?? '';
  const wanted = chosen && chosen !== baseAccent ? chosen : undefined;
  const variant = usePhraseVariant(wanted ? base?.id : undefined, wanted);

  const leave = () => {
    if (enrollmentId) router.replace({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: enrollmentId, lessonId: String(lessonNumber) } });
    else if (router.canGoBack()) router.back();
    else router.replace('/');
  };

  const recordAndLeave = (phraseId: number, finish: boolean) => {
    if (!recorded.current.has(phraseId)) {
      recorded.current.add(phraseId);
      complete.mutate(phraseId);
    }
    if (finish) leave();
    else setIndex(index + 1);
  };

  if (phrases.isLoading || dialects.isLoading) return <V2Screen><V2Loading /></V2Screen>;
  if (phrases.isError || !phrases.data) {
    return (
      <V2Screen>
        <V2Error error={phrases.error} onRetry={() => phrases.refetch()} />
      </V2Screen>
    );
  }
  if (!base) {
    return (
      <V2Screen>
        <Card>
          <V2Empty icon="speaker" title={t('speaking.empty')} body={t('speaking.emptyBody')} action={t('speaking.backToLesson')} onAction={leave} />
        </Card>
      </V2Screen>
    );
  }

  const label = (code: string) => {
    const d = dialects.data?.find((x) => x.code === code);
    return d ? (isArabic ? d.name_ar : d.name_en) || d.name : code;
  };
  const accents: AccentOption[] = phrases.data.available_dialects.map((code) => ({ code, label: label(code) }));
  const phrase = wanted && variant.data ? variant.data : base;
  const active = wanted && !variant.isError ? wanted : baseAccent;

  return (
    <V2Screen>
      <PhraseCard
        phrase={phrase}
        accents={accents}
        activeAccent={active}
        onAccent={setChosen}
        accentLoading={!!wanted && variant.isFetching}
        accentError={!!wanted && variant.isError}
        step={{ current: Math.min(index + 1, list.length), total: list.length }}
        onNext={() => recordAndLeave(base.id, index + 1 >= list.length)}
        onClose={leave}
        tipsHidden={tipsHidden}
        onSkipTips={() => setTipsHidden(true)}
      />
      {progress.data?.daily_goal ? (
        <Text variant="sm" tone="muted" style={{ textAlign: 'center' }}>
          {t('home.goalCount', { done: progress.data.daily_goal.done, target: progress.data.daily_goal.target })}
        </Text>
      ) : null}
    </V2Screen>
  );
}
