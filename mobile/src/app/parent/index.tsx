import { router } from 'expo-router';
import { useEffect, useRef, useState } from 'react';
import { Alert, Platform, Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useChildren, useFamilyChallenge, useSetFamilyChallenge } from '@/api/hooks';
import { useAuth } from '@/auth/AuthProvider';
import { CelebrationModal } from '@/components/CelebrationModal';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useRiwaq, useTheme } from '@/theme';
import { OrnamentEyebrow, PageHero, StatStrip } from '@/components/Riwaq';
import { Avatar, Button, Card, Chip, Icon, Text } from '@/ui';

/** Weeks already celebrated in this app session, so the modal is not shown again on every visit. */
const celebratedWeeks = new Set<string>();

export default function ParentHome() {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  const { user, logout } = useAuth();
  const children = useChildren();
  const challenge = useFamilyChallenge();
  const setGoal = useSetFamilyChallenge();

  // F-082: celebrate when the family reaches its weekly goal: when it becomes reached here (a goal change), or on the
  // first visit of the week that finds it reached.
  const [celebrate, setCelebrate] = useState(false);
  const wasReached = useRef<boolean | null>(null);
  const reached = challenge.data?.reached;
  const week = challenge.data?.days[0]?.date;
  useEffect(() => {
    if (reached === undefined || !week) return;
    const becameReached = reached && wasReached.current === false;
    const firstSeen = reached && wasReached.current === null && !celebratedWeeks.has(week);
    if (becameReached || firstSeen) {
      celebratedWeeks.add(week);
      setCelebrate(true);
    }
    wasReached.current = reached;
  }, [reached, week]);

  const doLogout = () => {
    if (Platform.OS === 'web') {
      if (window.confirm(t('parent.logoutConfirm'))) void logout();
      return;
    }
    Alert.alert(t('parent.logout'), t('parent.logoutConfirm'), [
      { text: t('common.cancel'), style: 'cancel' },
      { text: t('parent.logout'), style: 'destructive', onPress: () => void logout() },
    ]);
  };

  return (
    <V2Screen refreshing={children.isRefetching} onRefresh={() => void children.refetch()} gap={14}>
      {/* Design v5: the parent area leads with its own hero (ink panel in Pro, emerald arch in Quran) and a floating stat row. */}
      <PageHero icon="group" eyebrow={t('parent.area')} title={t('parent.welcome')} lead={user?.name ?? undefined}>
        <Button label={t('parent.addChild')} icon="plus" variant="gold" full={!r.calm} onPress={() => router.push('/parent/add')} />
      </PageHero>
      {children.data ? (
        <StatStrip
          floating={false}
          items={[
            { icon: 'group', value: String(children.data.length), label: t('riwaq.statChildren') },
            { icon: 'shield-check', value: t('riwaq.consentFirst'), label: t('parent.consent') },
          ]}
        />
      ) : null}
      <OrnamentEyebrow label={t('riwaq.childrenEyebrow')} />

      {children.isLoading ? (
        <V2Loading />
      ) : children.isError && !children.data ? (
        <V2Error error={children.error} onRetry={() => children.refetch()} />
      ) : children.data && children.data.length > 0 ? (
        <Card padding={0} style={{ paddingHorizontal: 14 }}>
          {children.data.map((ch, i) => (
            <Pressable
              key={ch.id}
              role="button"
              accessibilityLabel={ch.nickname}
              onPress={() => router.push({ pathname: '/parent/[id]', params: { id: String(ch.id) } })}
              style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 64, borderTopWidth: i === 0 ? 0 : 1, borderTopColor: c.line, opacity: pressed ? 0.85 : 1 })}>
              <Avatar initials={ch.nickname.slice(0, 1).toUpperCase()} size="m" me label={ch.nickname} />
              <View style={{ flex: 1 }}>
                <Text weight="medium" numberOfLines={1}>{ch.nickname}</Text>
              </View>
              <Chip tone="dim" label={t('parent.bandYears', { band: ch.age_band })} />
              <Icon name="chevron" size={18} color={c.ink2} />
            </Pressable>
          ))}
        </Card>
      ) : (
        <Card>
          <V2Empty icon="group" title={t('parent.childrenEmpty')} body={t('parent.childrenEmptyBody')} />
        </Card>
      )}

      {/* F-082 family challenge: one cooperative weekly goal, no ranking and no other families */}
      <Card style={{ gap: 10 }} testID="family-challenge">
        <Text variant="h3">{t('engage.familyChallenge')}</Text>
        <Text tone="muted">{t('engage.familyLead')}</Text>
        {challenge.data ? (
          <>
            <View style={{ flexDirection: 'row', alignItems: 'center', flexWrap: 'wrap', gap: 8 }}>
              <Text weight="semibold" testID="family-progress">{t('engage.familyProgress', { done: challenge.data.done_days, goal: challenge.data.goal_days })}</Text>
              {challenge.data.reached ? <Chip tone="ok" icon="check" label={t('engage.familyReachedShort')} testID="family-reached" /> : null}
            </View>
            <View style={{ flexDirection: 'row', gap: 6 }}>
              {challenge.data.days.map((d) => (
                <View
                  key={d.date}
                  accessible
                  accessibilityLabel={`${new Date(d.date).toLocaleDateString(undefined, { weekday: 'long' })}: ${d.done ? t('engage.dayDone') : t('engage.dayNone')}`}
                  style={{ width: 34, height: 34, borderRadius: 17, alignItems: 'center', justifyContent: 'center', backgroundColor: d.done ? c.teal : c.sunk }}>
                  <Text variant="sm" color={d.done ? c.onBrand : c.ink2}>{new Date(d.date).toLocaleDateString(undefined, { weekday: 'narrow' })}</Text>
                </View>
              ))}
            </View>
          </>
        ) : null}
        <Text variant="sm" weight="semibold">{t('engage.goalDays')}</Text>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }} accessibilityRole="radiogroup" accessibilityLabel={t('engage.goalDays')}>
          {[1, 2, 3, 4, 5, 6, 7].map((n) => (
            <Chip
              key={n}
              label={String(n)}
              testID={`goal-${n}`}
              accessibilityLabel={t('engage.goalOption', { count: n })}
              selected={challenge.data?.goal_days === n}
              onPress={() => setGoal.mutate(n)}
            />
          ))}
        </View>
      </Card>

      <CelebrationModal
        visible={celebrate}
        onClose={() => setCelebrate(false)}
        icon="trophy"
        eyebrow={t('engage.familyChallenge')}
        title={t('engage.familyReachedTitle')}
        body={challenge.data ? t('engage.familyReachedBody', { count: challenge.data.goal_days }) : undefined}
        testID="family-celebration"
      />

      <Button label={t('parent.logout')} icon="logout" variant="quiet" full onPress={doLogout} />
    </V2Screen>
  );
}
