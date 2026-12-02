import * as WebBrowser from 'expo-web-browser';
import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, Platform, Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import { useCompleteLesson, useEnrollment } from '@/api/hooks';
import type { EnrollmentDetail, EnrollmentLesson } from '@/api/types';
import { Button } from '@/components/Button';
import { Icon, type IconName } from '@/components/Icon';
import { Avatar, Card, Divider, ListRow, ProgressBar, SectionHeader, TrackBadge } from '@/components/primitives';
import { Screen } from '@/components/Screen';
import { SessionCard, sessionPhase } from '@/components/SessionCard';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { useJoinSession } from '@/hooks/useJoinSession';
import { useNow } from '@/hooks/useNow';
import { space, type TrackPalette, useTheme, useTrackPalette } from '@/theme';

export default function EnrollmentScreen() {
  const colors = useTheme();
  const { t } = useTranslation();
  const { id } = useLocalSearchParams<{ id: string }>();
  const enrollmentId = Number(id);
  const query = useEnrollment(enrollmentId);
  const complete = useCompleteLesson(enrollmentId);
  const { join, joiningId } = useJoinSession();
  const now = useNow(30_000);
  const p = useTrackPalette(query.data?.course.track?.code);
  const [opening, setOpening] = useState(false);

  if (query.isLoading) return <LoadingState style={{ flex: 1 }} />;
  if (!query.data) return <ErrorState error={query.error} onRetry={() => query.refetch()} />;

  const e = query.data;
  const allLessons = e.modules.flatMap((m) => m.lessons);
  const done = allLessons.filter((l) => l.completed).length;
  const upcoming = e.sessions.filter((s) => sessionPhase(s, now) !== 'ended');
  const past = e.sessions.filter((s) => sessionPhase(s, now) === 'ended').reverse();

  const messageTutor = async () => {
    setOpening(true);
    try {
      const conv = await Api.directConversation(e.cohort.id);
      router.push({ pathname: '/conversation/[id]', params: { id: String(conv.id), title: conv.title } });
    } catch (err) {
      const msg = err instanceof ApiError ? err.message : t('common.errorBody');
      if (Platform.OS === 'web') window.alert(msg);
      else Alert.alert(t('common.errorTitle'), msg);
    } finally {
      setOpening(false);
    }
  };

  const openLesson = (lesson: EnrollmentLesson) =>
    router.push({ pathname: '/enrollment/[id]/lesson/[lessonId]', params: { id: String(e.id), lessonId: String(lesson.id) } });

  return (
    <Screen edges={[]} refreshing={query.isRefetching} onRefresh={() => query.refetch()}>
      <Stack.Screen options={{ title: e.course.title }} />

      {/* Header card */}
      <View style={{ backgroundColor: p.deep, borderRadius: 28, padding: space.lg, gap: space.sm, overflow: 'hidden' }}>
        {e.course.track?.code === 'quran' ? (
          <View style={{ position: 'absolute', end: 18, top: 18, width: 52, height: 52, borderWidth: 2, borderColor: p.accent, borderRadius: 10, transform: [{ rotate: '45deg' }] }} />
        ) : (
          <View style={{ position: 'absolute', end: -40, top: -40, width: 180, height: 180, borderRadius: 90, backgroundColor: p.from, opacity: 0.75 }} />
        )}
        <TrackBadge code={e.course.track?.code} inverted />
        <Text variant="h3" weight="bold" color={colors.onBrand} style={{ letterSpacing: -0.4 }}>
          {e.course.title}
        </Text>
        <Text variant="small" color="rgba(255,255,255,0.85)">
          {e.cohort.name} · {e.cohort.schedule_label}
        </Text>
        <View style={{ gap: 6, marginTop: space.xs }}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between' }}>
            <Text variant="small" weight="semibold" color={colors.onBrand}>
              {t('enrollment.progress', { percent: e.progress_percent })}
            </Text>
            <Text variant="small" color="rgba(255,255,255,0.85)">
              {t('enrollment.lessonsDone', { done, total: allLessons.length })}
            </Text>
          </View>
          <ProgressBar value={e.progress_percent} color={colors.gold} height={8} track="rgba(255,255,255,0.22)" />
        </View>
      </View>

      {/* Tutor & chat */}
      <Card style={{ gap: space.md }}>
        {e.cohort.tutor ? (
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm }}>
            <Avatar label={e.cohort.tutor.initials} size={44} color={p.text} background={p.tint} />
            <View style={{ flex: 1 }}>
              <Text variant="caption" muted>
                {t('common.tutor')}
              </Text>
              <Text weight="semibold">{e.cohort.tutor.name}</Text>
            </View>
          </View>
        ) : null}
        <View style={{ flexDirection: 'row', gap: space.sm }}>
          <Button title={t('enrollment.messageTutor')} icon="chatbubble-ellipses-outline" variant="track" color={p.main} onPress={messageTutor} loading={opening} style={{ flex: 1 }} size="sm" />
          {e.conversation_id ? (
            <Button
              title={t('enrollment.classChat')}
              icon="people-outline"
              variant="secondary"
              size="sm"
              style={{ flex: 1 }}
              onPress={() => router.push({ pathname: '/conversation/[id]', params: { id: String(e.conversation_id) } })}
            />
          ) : null}
        </View>
      </Card>

      {/* Next session */}
      {upcoming[0] ? (
        <View>
          <SectionHeader title={t('enrollment.sessions')} />
          <View style={{ gap: space.sm }}>
            {upcoming.slice(0, 3).map((s) => (
              <SessionCard key={s.id} session={s} now={now} onJoin={join} joining={joiningId === s.id} trackCode={e.course.track?.code} courseTitle={e.course.title} />
            ))}
          </View>
        </View>
      ) : null}

      {/* Modules → lessons */}
      <View>
        <SectionHeader title={t('enrollment.content')} />
        <View style={{ gap: space.sm }}>
          {e.modules.map((m, i) => (
            <ModuleBlock key={m.id} index={i} module={m} palette={p} onOpen={openLesson} onComplete={(l) => complete.mutate(l.id)} />
          ))}
        </View>
      </View>

      {/* Materials */}
      <View>
        <SectionHeader title={t('enrollment.materials')} />
        {e.materials.length === 0 ? (
          <EmptyState icon="document-text-outline" title={t('enrollment.noMaterials')} />
        ) : (
          <Card style={{ paddingVertical: space.xxs }}>
            {e.materials.map((m, i) => (
              <View key={m.id}>
                {i > 0 ? <Divider /> : null}
                <ListRow
                  icon={materialIcon(m.type)}
                  iconColor={p.text}
                  iconBg={p.tint}
                  title={m.title}
                  subtitle={m.type.toUpperCase()}
                  onPress={() => WebBrowser.openBrowserAsync(m.url)}
                />
              </View>
            ))}
          </Card>
        )}
      </View>

      {/* Past sessions (recordings) */}
      {past.length > 0 ? (
        <View>
          <SectionHeader title={t('live.past')} />
          <View style={{ gap: space.sm }}>
            {past.slice(0, 5).map((s) => (
              <SessionCard
                key={s.id}
                session={s}
                now={now}
                onJoin={join}
                trackCode={e.course.track?.code}
                courseTitle={e.course.title}
                onRecording={(url) => WebBrowser.openBrowserAsync(url)}
              />
            ))}
          </View>
        </View>
      ) : upcoming.length === 0 ? (
        <EmptyState icon="videocam-outline" title={t('enrollment.noSessions')} />
      ) : null}
    </Screen>
  );
}

function materialIcon(type: string): IconName {
  if (type === 'pdf') return 'document-text-outline';
  if (type === 'video') return 'play-circle-outline';
  return 'link-outline';
}

function ModuleBlock({
  module,
  index,
  palette,
  onOpen,
  onComplete,
}: {
  module: EnrollmentDetail['modules'][number];
  index: number;
  palette: TrackPalette;
  onOpen: (l: EnrollmentLesson) => void;
  onComplete: (l: EnrollmentLesson) => void;
}) {
  const colors = useTheme();
  const { t } = useTranslation();
  const done = module.lessons.filter((l) => l.completed).length;
  const [open, setOpen] = useState(done < module.lessons.length);
  return (
    <Card padded={false}>
      <Pressable
        accessibilityRole="button"
        accessibilityState={{ expanded: open }}
        onPress={() => setOpen((v) => !v)}
        style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm, padding: space.md }}>
        <View
          style={{
            width: 30,
            height: 30,
            borderRadius: 10,
            backgroundColor: done === module.lessons.length ? palette.main : palette.tint,
            alignItems: 'center',
            justifyContent: 'center',
          }}>
          {done === module.lessons.length ? (
            <Icon name="checkmark" size={16} color={colors.onBrand} />
          ) : (
            <Text variant="small" weight="bold" color={palette.text}>
              {index + 1}
            </Text>
          )}
        </View>
        <View style={{ flex: 1 }}>
          <Text weight="semibold" color={colors.ink}>
            {module.title}
          </Text>
          <Text variant="caption" muted>
            {done}/{module.lessons.length}
          </Text>
        </View>
        <Icon name="chevron-down" size={18} color={colors.muted} style={{ transform: [{ rotate: open ? '180deg' : '0deg' }] }} />
      </Pressable>
      {open ? (
        <View style={{ borderTopWidth: 1, borderTopColor: colors.line }}>
          {module.lessons.map((l) => (
            <View key={l.id} style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm, paddingHorizontal: space.md, paddingVertical: space.sm }}>
              <Pressable
                accessibilityRole="checkbox"
                accessibilityState={{ checked: l.completed }}
                accessibilityLabel={l.title}
                disabled={l.completed}
                hitSlop={8}
                onPress={() => onComplete(l)}>
                <Icon name={l.completed ? 'checkmark-circle' : 'ellipse-outline'} size={24} color={l.completed ? palette.text : colors.subtle} />
              </Pressable>
              <Pressable onPress={() => onOpen(l)} style={{ flex: 1, flexDirection: 'row', alignItems: 'center', gap: space.xs }}>
                <View style={{ flex: 1 }}>
                  <Text variant="small" weight="semibold" color={l.completed ? colors.muted : colors.text}>
                    {l.title}
                  </Text>
                  {l.duration_minutes ? (
                    <Text variant="caption" muted>
                      {t('common.minutes', { count: l.duration_minutes })}
                    </Text>
                  ) : null}
                </View>
                <Icon name="chevron-forward" size={16} color={colors.subtle} directional />
              </Pressable>
            </View>
          ))}
        </View>
      ) : null}
    </Card>
  );
}
