import { router, useLocalSearchParams } from 'expo-router';
import { useEffect, useMemo, useState } from 'react';
import { RefreshControl, ScrollView, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useCourses, useDialects, useEnrollments, useTracks } from '@/api/hooks';
import type { TrackCode } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { CourseCard } from '@/components/CourseCard';
import { OrnamentEyebrow } from '@/components/Riwaq';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { useDirection } from '@/i18n';
import { prefsStorage } from '@/lib/storage';
import { LOCKED_TRACK } from '@/lib/variant';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { space, useRiwaq, useTheme } from '@/theme';
import { Chip, CurvedHeader, Icon, SegmentedControl, AmbientBackground } from '@/ui';

const LEVELS = ['', 'beginner', 'intermediate', 'advanced'] as const;
/** CEFR levels the Arabic catalogue can be narrowed to (F-035); variety chips come from GET /dialects (F-030 to F-032). */
const CEFR = ['', 'A1', 'A2', 'B1', 'B2', 'C1', 'C2'] as const;

/** Courses: reachable from Home (not a tab any more). Search, track and level filters, then the course cards. */
export default function Courses() {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  const { isRTL } = useDirection();
  const { user } = useAuth();
  const tracks = useTracks();
  const { track: trackParam } = useLocalSearchParams<{ track?: string }>();
  const fromParam = trackParam === 'quran' || trackParam === 'pro' ? trackParam : null;
  const [track, setTrack] = useState<TrackCode>(LOCKED_TRACK ?? fromParam ?? 'pro');
  const [level, setLevel] = useState<string>('');
  const [variety, setVariety] = useState<string>('');
  const [cefr, setCefr] = useState<string>('');
  const dialects = useDialects();
  const [search, setSearch] = useState('');
  const [q, setQ] = useState('');
  const [focused, setFocused] = useState(false);

  // Default segment: onboarding choice, else the profile's preferred track.
  useEffect(() => {
    // /courses?track=quran starts on that track (the Home shortcut); without the param the default below applies.
    if (LOCKED_TRACK || fromParam) return;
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

  // Arabic varieties (MSA beside the spoken dialects) and CEFR levels apply to Lisan Pro only, never to the Quran track.
  const arabicFilters = track === 'pro';
  const courses = useCourses(track, level, q, arabicFilters ? variety : '', arabicFilters ? cefr : '');
  const enrollments = useEnrollments();
  const enrolledCourseIds = useMemo(() => new Set(enrollments.data?.map((e) => e.course.id) ?? []), [enrollments.data]);
  const quran = track === 'quran';
  const meta = tracks.data?.find((tr) => tr.code === track);

  const changeTrack = (code: TrackCode) => {
    setTrack(code);
    void prefsStorage.merge({ track: code });
  };

  return (
    <View style={{ flex: 1, backgroundColor: c.paper }}>
      <AmbientBackground />
      <ScrimScrollView
        contentContainerStyle={{ paddingBottom: 32 }}
        keyboardShouldPersistTaps="handled"
        refreshControl={<RefreshControl refreshing={courses.isRefetching && !courses.isLoading} onRefresh={() => void courses.refetch()} tintColor={c.teal} colors={[c.teal]} />}>
      <CurvedHeader back eyebrow={t('riwaq.coursesEyebrow')} title={t(quran ? 'tracks.quran' : 'tracks.pro')} subtitle={meta?.tagline ?? t(`tracks.${track}Tagline`)} />
      <View style={{ padding: 20, gap: space.md + 2 }}>
      {LOCKED_TRACK ? null : (
      <SegmentedControl
        label={t('courses.track')}
        value={track}
        onChange={changeTrack}
        options={[
          { value: 'pro', label: t('tracks.pro') },
          { value: 'quran', label: t('tracks.quran') },
        ]}
      />
      )}


      <View style={{ gap: space.sm }}>
        <View
          style={{
            flexDirection: 'row',
            alignItems: 'center',
            gap: 10,
            backgroundColor: c.card,
            borderWidth: focused ? 2 : 1.5,
            borderColor: focused ? c.teal : c.line2,
            borderRadius: r.radius.field,
            paddingHorizontal: 16,
            minHeight: 52,
            boxShadow: r.lift,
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
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, flexGrow: 1, justifyContent: r.calm ? 'center' : 'flex-start' }} accessibilityLabel={t('courses.level')}>
          {LEVELS.map((lv) => (
            <Chip key={lv || 'all'} label={t(lv ? `levels.${lv}` : 'levels.all')} selected={level === lv} onPress={() => setLevel(lv)} />
          ))}
        </ScrollView>
        {arabicFilters && dialects.data && dialects.data.length > 0 ? (
          <>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, flexGrow: 1 }} accessibilityLabel={t('courses.variety')} testID="variety-chips">
              <Chip label={t('courses.allVarieties')} selected={variety === ''} onPress={() => setVariety('')} />
              {dialects.data.map((d) => (
                <Chip key={d.code} label={d.name} selected={variety === d.code} onPress={() => setVariety(d.code)} />
              ))}
            </ScrollView>
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, flexGrow: 1 }} accessibilityLabel={t('courses.cefr')} testID="cefr-chips">
              {CEFR.map((lv) => (
                <Chip key={lv || 'all'} label={lv || t('courses.allCefr')} selected={cefr === lv} onPress={() => setCefr(lv)} />
              ))}
            </ScrollView>
          </>
        ) : null}
      </View>

      {courses.data ? (
        <OrnamentEyebrow label={t('courses.count', { count: courses.data.length })} />
      ) : null}

      {courses.isLoading ? (
        <LoadingState />
      ) : courses.isError && !courses.data ? (
        <ErrorState error={courses.error} onRetry={() => courses.refetch()} />
      ) : courses.data && courses.data.length > 0 && r.calm ? (
        // Lisan Quran: a calm vertical list of round, centred course cards.
        <View style={{ gap: 16 }}>
          {courses.data.map((course) => (
            <CourseCard
              key={course.id}
              course={course}
              enrolled={enrolledCourseIds.has(course.id)}
              onPress={() => router.push({ pathname: '/course/[slug]', params: { slug: course.slug } })}
            />
          ))}
        </View>
      ) : courses.data && courses.data.length > 0 ? (
        // Lisan Pro: a horizontal rail of course cards that snap.
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          snapToInterval={282}
          decelerationRate="fast"
          style={{ marginHorizontal: -20 }}
          contentContainerStyle={{ paddingHorizontal: 20, paddingBottom: 6, gap: 12 }}>
          {courses.data.map((course) => (
            <View key={course.id} style={{ width: 270 }}>
              <CourseCard
                course={course}
                enrolled={enrolledCourseIds.has(course.id)}
                onPress={() => router.push({ pathname: '/course/[slug]', params: { slug: course.slug } })}
              />
            </View>
          ))}
        </ScrollView>
      ) : (
        <EmptyState icon="book" title={t('courses.empty')} body={q || level || variety || cefr ? t('courses.emptyHint') : undefined} />
      )}
      </View>
      </ScrimScrollView>
    </View>
  );
}
