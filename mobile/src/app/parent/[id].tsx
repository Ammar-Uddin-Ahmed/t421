import { router, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, Platform, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useAuth } from '@/auth/AuthProvider';
import { useChild, useChildAnalytics, useChildCourses, useChildProgress, useConsent, useDeleteChild, useGiveConsent, useQuranSurahs, useResendEmail, useWithdrawConsent } from '@/api/hooks';
import { LearnerAnalyticsView } from '@/components/AnalyticsParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { longDate } from '@/lib/format';
import { useFeature } from '@/lib/useFeature';
import { useQuranFlag } from '@/lib/quranStudy';
import { useRiwaq } from '@/theme';
import { OrnamentEyebrow, PageHero } from '@/components/Riwaq';
import { Button, Card, Chip, SettingsRow, Switch, Text } from '@/ui';

function confirm(title: string, message: string, cancel: string): Promise<boolean> {
  if (Platform.OS === 'web') return Promise.resolve(window.confirm(message));
  return new Promise((resolve) =>
    Alert.alert(title, message, [
      { text: cancel, style: 'cancel', onPress: () => resolve(false) },
      { text: title, style: 'destructive', onPress: () => resolve(true) },
    ]),
  );
}

export default function ChildDetail() {
  const { t } = useTranslation();
  const r = useRiwaq();
  const params = useLocalSearchParams<{ id: string }>();
  const id = Number(params.id) || 0;
  const child = useChild(id);
  const consent = useConsent(id);
  const progress = useChildProgress(id);
  const readerOn = useFeature('quran_reader');
  const hifzOn = useQuranFlag('hifz_tools') === 'on'; // F-021: the child's memorisation tracker
  // Kids hand-over: this device switches to the child; coming back needs the parent's password.
  const kidsOn = useFeature('kids_mode');
  const handoverFlag = useFeature('kids_handover');
  const handoverOn = kidsOn && handoverFlag;
  // A parent adds a course for their child and pays at checkout; the child opens it in kids mode.
  const childCourses = useChildCourses(id, handoverOn);
  const { switchAccount } = useAuth();
  const [handingOver, setHandingOver] = useState(false);
  const probe = useQuranSurahs();
  const give = useGiveConsent(id);
  const withdraw = useWithdrawConsent(id);
  const del = useDeleteChild();
  const resend = useResendEmail();

  const [guardian, setGuardian] = useState(false);
  const [special, setSpecial] = useState(false);
  const [needsEmail, setNeedsEmail] = useState(false);
  const [resent, setResent] = useState(false);
  const [message, setMessage] = useState<string | null>(null);

  const fail = (e: unknown) => {
    if (e instanceof ApiError && e.status === 403 && (e.body as { code?: string } | undefined)?.code === 'email_unverified') {
      setNeedsEmail(true);
      return;
    }
    setMessage(e instanceof ApiError && !e.isNetwork ? e.message : t('common.errorBody'));
  };

  const giveConsent = async () => {
    setMessage(null);
    setNeedsEmail(false);
    if (!consent.data) return;
    try {
      await give.mutateAsync(consent.data.current_version);
      setGuardian(false);
      setSpecial(false);
    } catch (e) {
      fail(e);
    }
  };

  const withdrawConsent = async () => {
    if (!(await confirm(t('parent.withdrawConsent'), t('parent.withdrawConfirm'), t('common.cancel')))) return;
    setMessage(null);
    try {
      await withdraw.mutateAsync();
    } catch (e) {
      fail(e);
    }
  };

  const resendEmail = async () => {
    try {
      await resend.mutateAsync();
      setResent(true);
    } catch (e) {
      fail(e);
    }
  };

  const deleteChild = async () => {
    if (!(await confirm(t('parent.delete'), t('parent.deleteConfirm'), t('common.cancel')))) return;
    try {
      await del.mutateAsync(id);
      router.back();
    } catch (e) {
      fail(e);
    }
  };

  if (child.isLoading) return <V2Screen edges={[]}><V2Loading /></V2Screen>;
  if (child.isError || !child.data) return <V2Screen edges={[]}><V2Error error={child.error} onRetry={() => child.refetch()} /></V2Screen>;

  const c = consent.data;
  const active = !!c?.has_consent && !c.needs_new_version;
  const statusLabel = active ? t('parent.consentGiven') : c?.withdrawn_at ? t('parent.consentWithdrawn') : t('parent.consentNone');

  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      <PageHero icon="user" eyebrow={t('parent.childTitle')} title={child.data.nickname}>
        <Chip tone={r.calm ? 'em' : 'dark'} label={t('parent.bandYears', { band: child.data.age_band })} />
      </PageHero>

      {message ? <Text tone="bad" accessibilityLiveRegion="polite">{message}</Text> : null}

      {needsEmail ? (
        <Card style={{ gap: 10 }}>
          <Text weight="semibold">{t('parent.emailUnverified')}</Text>
          <Text variant="sm" tone="muted">{t('parent.emailUnverifiedBody')}</Text>
          {resent ? <Text variant="sm" tone="ok" accessibilityLiveRegion="polite">{t('parent.resent')}</Text> : null}
          <Button label={t('parent.resend')} variant="quiet" full loading={resend.isPending} onPress={resendEmail} />
        </Card>
      ) : null}

      <OrnamentEyebrow label={t('parent.consent')} />
      <Card style={{ gap: 12 }}>
        {consent.isLoading ? (
          <V2Loading padded={false} />
        ) : consent.isError || !c ? (
          <V2Error error={consent.error} onRetry={() => consent.refetch()} />
        ) : (
          <>
            <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
              <Chip tone={active ? 'ok' : 'gold'} label={statusLabel} />
              <Text variant="sm" tone="muted">{t('parent.consentVersion', { version: c.current_version })}</Text>
            </View>
            {c.needs_new_version ? <Text variant="sm" tone="muted">{t('parent.consentNeedsNew')}</Text> : null}
            {active ? (
              <Button label={t('parent.withdrawConsent')} variant="quiet" full loading={withdraw.isPending} onPress={withdrawConsent} />
            ) : (
              <>
                <SettingsRow label={t('parent.guardianDeclaration')} trailing={<Switch value={guardian} onValueChange={setGuardian} label={t('parent.guardianDeclaration')} />} />
                <SettingsRow label={t('parent.specialCategory')} trailing={<Switch value={special} onValueChange={setSpecial} label={t('parent.specialCategory')} />} />
                <Button label={t('parent.giveConsent')} variant="gold" full disabled={!guardian || !special} loading={give.isPending} onPress={giveConsent} />
              </>
            )}
          </>
        )}
      </Card>

      <OrnamentEyebrow label={t('parent.progress')} />
      <Card style={{ gap: 8 }}>
        {progress.isLoading ? (
          <V2Loading padded={false} />
        ) : progress.isError || !progress.data ? (
          <V2Error error={progress.error} onRetry={() => progress.refetch()} />
        ) : (
          <>
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 12 }}>
              <Text tone="muted">{t('parent.ayatRead')}</Text>
              <Text variant="kpi" color={r.highlight}>{progress.data.ayat_read}</Text>
            </View>
            <Text variant="sm" tone="muted">
              {progress.data.last_read_at ? t('parent.lastRead', { date: longDate(progress.data.last_read_at) }) : t('parent.neverRead')}
            </Text>
            {progress.data.recent.length > 0 ? (
              <View style={{ gap: 4, marginTop: 4 }}>
                <Text variant="cap" tone="muted">{t('parent.recent')}</Text>
                {progress.data.recent.map((r, i) => (
                  <Text key={`${r.occurred_at}-${i}`} variant="sm">
                    {t('parent.recentItem', { surah: r.surah, from: r.ayah_from, to: r.ayah_to })} · {longDate(r.occurred_at)}
                  </Text>
                ))}
              </View>
            ) : null}
          </>
        )}
      </Card>

      <ChildLearning childId={id} />

      {childCourses.data && (childCourses.data.can_add || childCourses.data.enrolled.length > 0) ? (
        <>
          <OrnamentEyebrow label={t('parent.courses')} />
          <Card style={{ gap: 10 }} testID="child-courses">
            {childCourses.data.enrolled.length === 0 ? (
              <Text tone="muted">{t('parent.noCourseYet', { name: child.data.nickname })}</Text>
            ) : (
              childCourses.data.enrolled.map((e) => (
                <View key={e.enrollment_id} testID="child-course" style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 12 }}>
                  <View style={{ flex: 1 }}>
                    <Text weight="semibold">{e.course}</Text>
                    <Text variant="sm" tone="muted">{e.group}</Text>
                  </View>
                  <Text variant="sm" tone="muted">{t('parent.courseDone', { percent: e.progress })}</Text>
                </View>
              ))
            )}
            {childCourses.data.can_add ? (
              <Button
                label={t('parent.addCourse')}
                icon="plus"
                variant="gold"
                full
                testID="add-child-course"
                onPress={() => router.push({ pathname: '/parent/courses/[id]', params: { id: String(id) } })}
              />
            ) : null}
          </Card>
        </>
      ) : null}

      {handoverOn && active ? (
        <Card style={{ gap: 10 }}>
          <Text tone="muted">{t('kids.handoverHint', { name: child.data.nickname })}</Text>
          <Button
            label={t('kids.openKidsMode')}
            icon="star"
            variant="gold"
            full
            loading={handingOver}
            testID="open-kids-mode"
            onPress={async () => {
              setHandingOver(true);
              try {
                const res = await Api.kidsHandover(id);
                await switchAccount(res.token, res.user);
                router.replace('/');
              } catch (e) {
                Alert.alert(t('common.errorTitle'), e instanceof ApiError ? e.message : t('common.errorBody'));
              } finally {
                setHandingOver(false);
              }
            }}
          />
        </Card>
      ) : null}

      {readerOn && probe.isSuccess ? (
        <Button
          label={t('parent.openReader')}
          icon="book"
          variant="gold"
          full
          disabled={!active}
          onPress={() => router.push({ pathname: '/parent/reader/[id]', params: { id: String(id) } })}
        />
      ) : null}
      {readerOn && probe.isSuccess && !active ? <Text variant="sm" tone="muted">{t('parent.consentRequired')}</Text> : null}
      {hifzOn ? <Button label={t('quranStudy.childHifz')} icon="refresh" variant="quiet" full onPress={() => router.push({ pathname: '/parent/hifz/[id]', params: { id: String(id) } })} testID="child-hifz" /> : null}

      <Button label={t('parent.deleteChild')} icon="x" variant="quiet" full loading={del.isPending} onPress={deleteChild} />
    </V2Screen>
  );
}

/** F-071 / F-115: the child's learning from the learner account staff linked to this profile; shown only with consent. */
function ChildLearning({ childId }: { childId: number }) {
  const { t } = useTranslation();
  const q = useChildAnalytics(childId);
  if (q.isLoading) return <V2Loading padded={false} />;
  if (!q.data) return <V2Error error={q.error} onRetry={() => q.refetch()} />;

  return (
    <View style={{ gap: 8 }} testID="child-learning">
      <OrnamentEyebrow label={t('platform.childLearning', { days: q.data.learning?.period_days ?? 30 })} />
      <Text variant="sm" tone="muted">{t('platform.readingDays', { n: q.data.reading_days })}</Text>
      {q.data.learning ? (
        <LearnerAnalyticsView a={q.data.learning} />
      ) : (
        <Text tone="muted" testID={q.data.consent ? 'child-not-linked' : 'child-needs-consent'}>
          {q.data.consent ? t('platform.notLinked') : t('platform.needsConsent')}
        </Text>
      )}
    </View>
  );
}
