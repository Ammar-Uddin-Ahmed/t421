import { router } from 'expo-router';
import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useEnrollments, useLiveSessions } from '@/api/hooks';
import type { EnrollmentSummary } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { Icon, type IconName } from '@/components/Icon';
import { Avatar, Card, ProgressBar, SectionHeader, TrackBadge } from '@/components/primitives';
import { Screen } from '@/components/Screen';
import { SessionCard, sessionPhase } from '@/components/SessionCard';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { colors, radius, space, trackPalette } from '@/theme';

function greetingKey(): 'home.morning' | 'home.afternoon' | 'home.evening' {
  const h = new Date().getHours();
  if (h < 12) return 'home.morning';
  if (h < 17) return 'home.afternoon';
  return 'home.evening';
}

export default function Home() {
  const { t } = useTranslation();
  const { user, refreshUser } = useAuth();
  const enrollments = useEnrollments();
  const upcoming = useLiveSessions('upcoming');
  const { join, joiningId } = useJoinSession();
  const now = useNow(30_000);

  const next = upcoming.data?.find((s) => sessionPhase(s, now) !== 'ended');
  const firstName = user?.name?.split(' ')[0] ?? '';

  const refreshing = (enrollments.isRefetching || upcoming.isRefetching) && !enrollments.isLoading;
  const onRefresh = () => {
    void enrollments.refetch();
    void upcoming.refetch();
    if (user && user.id === 0) void refreshUser().catch(() => {});
  };

  return (
    <Screen refreshing={refreshing} onRefresh={onRefresh}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm }}>
        <View style={{ flex: 1 }}>
          <Text variant="h3" weight="bold" color={colors.brand900}>
            {t(greetingKey(), { name: firstName })}
          </Text>
          <Text muted>{t('home.subtitle')}</Text>
        </View>
        <Pressable accessibilityRole="button" accessibilityLabel={t('tabs.profile')} onPress={() => router.navigate('/profile')}>
          <Avatar label={user?.initials || '·'} size={44} />
        </Pressable>
      </View>

      {/* Next live class */}
      {upcoming.isLoading ? (
        <LoadingState style={{ paddingVertical: space.lg }} />
      ) : upcoming.isError && !upcoming.data ? (
        <Card>
          <ErrorState error={upcoming.error} onRetry={() => upcoming.refetch()} />
        </Card>
      ) : next ? (
        <SessionCard session={next} now={now} featured onJoin={join} joining={joiningId === next.id} />
      ) : (
        <Card>
          <EmptyState icon="videocam-outline" title={t('home.noLive')} />
        </Card>
      )}

      {/* My courses */}
      <View>
        <SectionHeader title={t('home.myCourses')} />
        {enrollments.isLoading ? (
          <LoadingState style={{ paddingVertical: space.lg }} />
        ) : enrollments.isError && !enrollments.data ? (
          <ErrorState error={enrollments.error} onRetry={() => enrollments.refetch()} />
        ) : enrollments.data && enrollments.data.length > 0 ? (
          <View style={{ gap: space.sm }}>
            {enrollments.data.map((e) => (
              <EnrollmentRow key={e.id} enrollment={e} />
            ))}
          </View>
        ) : (
          <Card>
            <EmptyState icon="book-outline" title={t('home.noCourses')} action={t('home.browse')} onAction={() => router.navigate('/courses')} />
          </Card>
        )}
      </View>

      {/* Quick links */}
      <View>
        <SectionHeader title={t('home.quickLinks')} />
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: space.sm }}>
          <QuickLink icon="search" label={t('home.qlCourses')} onPress={() => router.navigate('/courses')} />
          <QuickLink icon="chatbubble-ellipses-outline" label={t('home.qlChat')} onPress={() => router.navigate('/chat')} />
          <QuickLink icon="calendar-outline" label={t('home.qlLive')} onPress={() => router.navigate('/live')} />
          <QuickLink icon="receipt-outline" label={t('home.qlInvoices')} onPress={() => router.navigate('/profile')} />
        </View>
      </View>
    </Screen>
  );
}

function EnrollmentRow({ enrollment }: { enrollment: EnrollmentSummary }) {
  const { t } = useTranslation();
  const code = enrollment.course.track?.code;
  const p = trackPalette(code);
  return (
    <Card
      onPress={() => router.push({ pathname: '/enrollment/[id]', params: { id: String(enrollment.id) } })}
      accessibilityLabel={enrollment.course.title}
      style={{ flexDirection: 'row', gap: space.sm, alignItems: 'center' }}>
      <View style={{ width: 6, alignSelf: 'stretch', borderRadius: 3, backgroundColor: p.main }} />
      <View style={{ flex: 1, gap: 6 }}>
        <TrackBadge code={code} />
        <Text weight="semibold" color={colors.brand900} numberOfLines={2}>
          {enrollment.course.title}
        </Text>
        <Text variant="small" muted numberOfLines={1}>
          {enrollment.cohort.schedule_label}
        </Text>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm }}>
          <View style={{ flex: 1 }}>
            <ProgressBar value={enrollment.progress_percent} color={p.main} />
          </View>
          <Text variant="caption" weight="semibold" color={p.main}>
            {t('home.progress', { percent: enrollment.progress_percent })}
          </Text>
        </View>
      </View>
      <Icon name="chevron-forward" size={18} color={colors.textSubtle} directional />
    </Card>
  );
}

function QuickLink({ icon, label, onPress }: { icon: IconName; label: string; onPress: () => void }) {
  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      style={({ pressed }) => ({
        flexBasis: '47%',
        flexGrow: 1,
        flexDirection: 'row',
        alignItems: 'center',
        gap: space.sm,
        padding: space.md,
        borderRadius: radius.md,
        backgroundColor: colors.white,
        borderWidth: 1,
        borderColor: colors.sand200,
        opacity: pressed ? 0.85 : 1,
      })}>
      <View style={{ width: 36, height: 36, borderRadius: radius.sm, backgroundColor: colors.brand100, alignItems: 'center', justifyContent: 'center' }}>
        <Icon name={icon} size={18} color={colors.brand700} />
      </View>
      <Text variant="small" weight="semibold" color={colors.brand900} style={{ flex: 1 }}>
        {label}
      </Text>
    </Pressable>
  );
}
