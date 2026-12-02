import { router } from 'expo-router';
import { useEffect, useMemo, useState } from 'react';
import { ScrollView, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useCourses, useEnrollments, useTracks } from '@/api/hooks';
import type { TrackCode } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { CourseCard } from '@/components/CourseCard';
import { Icon } from '@/components/Icon';
import { Chip } from '@/components/primitives';
import { PageHeader, Screen } from '@/components/Screen';
import { SegmentedControl } from '@/components/SegmentedControl';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { useDirection } from '@/i18n';
import { prefsStorage } from '@/lib/storage';
import { space, textStyle, trackPalette, useTheme, useTrackPalette } from '@/theme';

const LEVELS = ['', 'beginner', 'intermediate', 'advanced'] as const;

export default function Courses() {
  const colors = useTheme();
  const { t } = useTranslation();
  const { isArabic, isRTL } = useDirection();
  const { user } = useAuth();
  const tracks = useTracks();
  const [track, setTrack] = useState<TrackCode>('pro');
  const [level, setLevel] = useState<string>('');
  const [search, setSearch] = useState('');
  const [q, setQ] = useState('');

  // Default segment: onboarding choice, else the profile's preferred track.
  useEffect(() => {
    prefsStorage.get().then((p) => {
      if (p.track) return setTrack(p.track);
      const preferred = tracks.data?.find((tr) => tr.id === user?.profile?.preferred_track_id)?.code;
      if (preferred) setTrack(preferred);
    });
  }, [tracks.data, user?.profile?.preferred_track_id]);

  useEffect(() => {
    const id = setTimeout(() => setQ(search.trim()), 350);
    return () => clearTimeout(id);
  }, [search]);

  const courses = useCourses(track, level, q);
  const enrollments = useEnrollments();
  const enrolledCourseIds = useMemo(() => new Set(enrollments.data?.map((e) => e.course.id) ?? []), [enrollments.data]);
  const p = useTrackPalette(track);
  const meta = tracks.data?.find((tr) => tr.code === track);

  const changeTrack = (code: TrackCode) => {
    setTrack(code);
    void prefsStorage.merge({ track: code });
  };

  return (
    <Screen tabs refreshing={courses.isRefetching} onRefresh={() => courses.refetch()}>
      <PageHeader title={t('courses.title')} />
      <SegmentedControl
        value={track}
        onChange={changeTrack}
        options={[
          { value: 'pro', label: t('tracks.pro'), color: trackPalette('pro', colors).main },
          { value: 'quran', label: t('tracks.quran'), color: trackPalette('quran', colors).main },
        ]}
      />

      {/* Track hero: each world has its own colour and ornament */}
      <View style={{ backgroundColor: p.deep, borderRadius: 26, padding: space.lg, overflow: 'hidden', gap: 4 }}>
        {track === 'quran' ? (
          <View style={{ position: 'absolute', end: 18, top: 18, width: 56, height: 56, borderWidth: 2, borderColor: p.accent, borderRadius: 10, transform: [{ rotate: '45deg' }] }} />
        ) : (
          <View style={{ position: 'absolute', end: -30, top: -40, width: 160, height: 160, borderRadius: 80, backgroundColor: p.from, opacity: 0.7 }} />
        )}
        <Text arabic variant="small" weight="semibold" color={track === 'quran' ? '#F2DDB4' : '#DCE2FF'}>
          {track === 'quran' ? 'لسان القرآن' : 'لسان المهني'}
        </Text>
        <Text variant="h3" weight="bold" color={colors.onBrand} style={{ letterSpacing: -0.4 }}>
          {meta?.tagline ?? t(`tracks.${track}Tagline`)}
        </Text>
        <Text variant="small" color="rgba(255,255,255,0.85)" style={{ maxWidth: 420 }}>
          {meta?.description ?? t(`tracks.${track}Body`)}
        </Text>
      </View>

      <View style={{ gap: space.sm }}>
        <View
          style={{
            flexDirection: 'row',
            alignItems: 'center',
            gap: space.xs,
            backgroundColor: colors.surface,
            borderWidth: 1,
            borderColor: colors.line,
            borderRadius: 16,
            paddingHorizontal: space.md - 2,
            minHeight: 48,
          }}>
          <Icon name="search" size={18} color={colors.muted} />
          <TextInput
            value={search}
            onChangeText={setSearch}
            placeholder={t('courses.searchPlaceholder')}
            placeholderTextColor={colors.subtle}
            returnKeyType="search"
            accessibilityLabel={t('courses.searchPlaceholder')}
            style={[textStyle('body', 'regular', isArabic), { flex: 1, paddingVertical: 8, color: colors.text, textAlign: isRTL ? 'right' : 'left' }]}
          />
        </View>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: space.xs }}>
          {LEVELS.map((lv) => (
            <Chip key={lv || 'all'} label={t(lv ? `levels.${lv}` : 'levels.all')} selected={level === lv} color={p.main} onPress={() => setLevel(lv)} />
          ))}
        </ScrollView>
      </View>

      {courses.isLoading ? (
        <LoadingState />
      ) : courses.isError && !courses.data ? (
        <ErrorState error={courses.error} onRetry={() => courses.refetch()} />
      ) : courses.data && courses.data.length > 0 ? (
        <View style={{ gap: space.md }}>
          {courses.data.map((c) => (
            <CourseCard
              key={c.id}
              course={c}
              enrolled={enrolledCourseIds.has(c.id)}
              onPress={() => router.push({ pathname: '/course/[slug]', params: { slug: c.slug } })}
            />
          ))}
        </View>
      ) : (
        <EmptyState icon="book-outline" title={t('courses.empty')} tint={p.tint} iconColor={p.text} />
      )}
    </Screen>
  );
}
