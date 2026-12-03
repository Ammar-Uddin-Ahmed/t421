import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useMemo, useState } from 'react';
import { ScrollView, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useCourses, useEnrollments, useTracks } from '@/api/hooks';
import type { TrackCode } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { CourseCard } from '@/components/CourseCard';
import { PageHeader, Screen } from '@/components/Screen';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { useDirection } from '@/i18n';
import { prefsStorage } from '@/lib/storage';
import { onDark, space, useTheme } from '@/theme';
import { Chip, HeroPanel, Icon, SegmentedControl, Text } from '@/ui';

const LEVELS = ['', 'beginner', 'intermediate', 'advanced'] as const;

/** Courses: reachable from Home (not a tab any more). Search, track and level filters, then the course cards. */
export default function Courses() {
  const c = useTheme();
  const { t } = useTranslation();
  const { isRTL } = useDirection();
  const { user } = useAuth();
  const tracks = useTracks();
  const { track: trackParam } = useLocalSearchParams<{ track?: string }>();
  const fromParam = trackParam === 'quran' || trackParam === 'pro' ? trackParam : null;
  const [track, setTrack] = useState<TrackCode>(fromParam ?? 'pro');
  const [level, setLevel] = useState<string>('');
  const [search, setSearch] = useState('');
  const [q, setQ] = useState('');
  const [focused, setFocused] = useState(false);

  // Default segment: onboarding choice, else the profile's preferred track.
  useEffect(() => {
    // /courses?track=quran starts on that track (the Home shortcut); without the param the default below applies.
    if (fromParam) return;
    prefsStorage.get().then((p) => {
      if (p.track) return setTrack(p.track);
      const preferred = tracks.data?.find((tr) => tr.id === user?.profile?.preferred_track_id)?.code;
      if (preferred) setTrack(preferred);
    });
  }, [tracks.data, user?.profile?.preferred_track_id, fromParam]);

  useEffect(() => {
    const id = setTimeout(() => setQ(search.trim()), 350);
    return () => clearTimeout(id);
  }, [search]);

  const courses = useCourses(track, level, q);
  const enrollments = useEnrollments();
  const enrolledCourseIds = useMemo(() => new Set(enrollments.data?.map((e) => e.course.id) ?? []), [enrollments.data]);
  const quran = track === 'quran';
  const meta = tracks.data?.find((tr) => tr.code === track);

  const changeTrack = (code: TrackCode) => {
    setTrack(code);
    void prefsStorage.merge({ track: code });
  };

  return (
    <Screen tabs refreshing={courses.isRefetching} onRefresh={() => courses.refetch()}>
      <PageHeader title={t('courses.title')} />
      <SegmentedControl
        label={t('courses.track')}
        value={track}
        onChange={changeTrack}
        options={[
          { value: 'pro', label: t('tracks.pro') },
          { value: 'quran', label: t('tracks.quran') },
        ]}
      />

      <HeroPanel tone={quran ? 'em' : 'teal'} padding={20} style={{ gap: 4 }}>
        <Text arabic variant="sm" weight="semibold" color={onDark.soft}>
          {t(quran ? 'tracks.quran' : 'tracks.pro', { lng: 'ar' })}
        </Text>
        <Text variant="h2" color={c.onBrand}>
          {meta?.tagline ?? t(`tracks.${track}Tagline`)}
        </Text>
        <Text variant="sm" color={onDark.soft}>
          {meta?.description ?? t(`tracks.${track}Body`)}
        </Text>
      </HeroPanel>

      <View style={{ gap: space.sm }}>
        <View
          style={{
            flexDirection: 'row',
            alignItems: 'center',
            gap: 10,
            backgroundColor: c.card,
            borderWidth: focused ? 2 : 1.5,
            borderColor: focused ? c.teal : c.line2,
            borderRadius: 16,
            paddingHorizontal: 16,
            minHeight: 52,
          }}>
          <Icon name="search" size={20} color={c.ink2} />
          <TextInput
            value={search}
            onChangeText={setSearch}
            onFocus={() => setFocused(true)}
            onBlur={() => setFocused(false)}
            placeholder={t('courses.searchPlaceholder')}
            placeholderTextColor={c.ink2}
            returnKeyType="search"
            accessibilityLabel={t('courses.searchPlaceholder')}
            style={{ flex: 1, minHeight: 48, fontSize: 15, color: c.ink, textAlign: isRTL ? 'right' : 'left' }}
          />
        </View>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }} accessibilityLabel={t('courses.level')}>
          {LEVELS.map((lv) => (
            <Chip key={lv || 'all'} label={t(lv ? `levels.${lv}` : 'levels.all')} selected={level === lv} onPress={() => setLevel(lv)} />
          ))}
        </ScrollView>
      </View>

      {courses.isLoading ? (
        <LoadingState />
      ) : courses.isError && !courses.data ? (
        <ErrorState error={courses.error} onRetry={() => courses.refetch()} />
      ) : courses.data && courses.data.length > 0 ? (
        <View style={{ gap: space.md }}>
          {courses.data.map((course) => (
            <CourseCard
              key={course.id}
              course={course}
              enrolled={enrolledCourseIds.has(course.id)}
              onPress={() => router.push({ pathname: '/course/[slug]', params: { slug: course.slug } })}
            />
          ))}
        </View>
      ) : (
        <EmptyState icon="book" title={t('courses.empty')} body={q || level ? t('courses.emptyHint') : undefined} />
      )}
    </Screen>
  );
}
