import { router, Stack, useLocalSearchParams } from 'expo-router';
import { useMemo, useState } from 'react';
import { Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { useCourse, useEnrollments } from '@/api/hooks';
import type { Cohort, CourseModule } from '@/api/types';
import { Button } from '@/components/Button';
import { Icon } from '@/components/Icon';
import { Avatar, Card, MetaItem, Pill, SectionHeader, TrackBadge } from '@/components/primitives';
import { ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { useDirection } from '@/i18n';
import { longDate, money } from '@/lib/format';
import { colors, radius, shadow, space, trackPalette, type TrackPalette } from '@/theme';

export default function CourseDetail() {
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const course = useCourse(slug);
  const enrollments = useEnrollments();
  const [cohortId, setCohortId] = useState<number | null>(null);

  const data = course.data;
  const p = trackPalette(data?.track?.code);
  const enrollment = useMemo(() => enrollments.data?.find((e) => e.course.id === data?.id), [enrollments.data, data?.id]);
  const cohorts = data?.cohorts ?? [];


  if (course.isLoading) return <LoadingState style={{ flex: 1 }} />;
  if (!data) return <ErrorState error={course.error} onRetry={() => course.refetch()} />;

  const secondaryTitle = isArabic ? data.title_en : data.title_ar;
  // Default to the first cohort with seats until the learner picks one.
  const effectiveCohortId = cohortId ?? cohorts.find((c) => c.is_enrollable && c.seats_left > 0)?.id ?? null;
  const selected = cohorts.find((c) => c.id === effectiveCohortId);

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1, backgroundColor: colors.sand50 }}>
      <Stack.Screen options={{ title: data.title, headerStyle: { backgroundColor: p.main }, headerTintColor: colors.white, headerTitleStyle: { color: colors.white } }} />
      <ScrollView contentContainerStyle={{ paddingBottom: space.xxl }}>
        {/* Hero */}
        <View style={{ backgroundColor: p.main, paddingHorizontal: space.md, paddingTop: space.sm, paddingBottom: space.xl, gap: space.sm, overflow: 'hidden' }}>
          {data.track?.code === 'quran' ? (
            <View style={{ position: 'absolute', end: 24, top: 16, width: 64, height: 64, borderWidth: 2, borderColor: p.accent, borderRadius: 12, transform: [{ rotate: '45deg' }] }} />
          ) : (
            <View style={{ position: 'absolute', end: -40, top: -40, width: 180, height: 180, borderRadius: 90, backgroundColor: p.deep, opacity: 0.55 }} />
          )}
          <TrackBadge code={data.track?.code} inverted />
          <Text variant="h2" weight="bold" color={colors.white}>
            {data.title}
          </Text>
          {secondaryTitle ? (
            <Text arabic={!isArabic} variant="bodyLg" color="rgba(255,255,255,0.85)">
              {secondaryTitle}
            </Text>
          ) : null}
          {data.summary && data.summary !== data.title ? <Text color="rgba(255,255,255,0.9)">{data.summary}</Text> : null}
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: space.md, marginTop: space.xs }}>
            <MetaItem icon="stats-chart-outline" label={t(`levels.${data.level}`, { defaultValue: data.level_label })} color={colors.white} />
            {data.duration_weeks ? <MetaItem icon="calendar-outline" label={t('common.weeks', { count: data.duration_weeks })} color={colors.white} /> : null}
            {data.lessons_count ? <MetaItem icon="book-outline" label={t('common.lessons', { count: data.lessons_count })} color={colors.white} /> : null}
          </View>
        </View>

        <View style={{ padding: space.md, gap: space.lg, marginTop: -space.md, backgroundColor: colors.sand50, borderTopStartRadius: radius.lg, borderTopEndRadius: radius.lg }}>
          {enrollment ? (
            <Card style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm, backgroundColor: colors.successTint, borderColor: colors.successTint }}>
              <Icon name="checkmark-circle" size={22} color={colors.success} />
              <Text weight="medium" style={{ flex: 1 }}>
                {t('course.alreadyEnrolled')}
              </Text>
            </Card>
          ) : null}

          {data.description ? (
            <View>
              <SectionHeader title={t('course.about')} />
              <Text muted>{data.description}</Text>
            </View>
          ) : null}

          {data.outcomes && data.outcomes.length > 0 ? (
            <View>
              <SectionHeader title={t('course.outcomes')} />
              <Card style={{ gap: space.sm }}>
                {data.outcomes.map((o, i) => (
                  <View key={i} style={{ flexDirection: 'row', gap: space.sm, alignItems: 'flex-start' }}>
                    <View style={{ width: 22, height: 22, borderRadius: 11, backgroundColor: p.tint, alignItems: 'center', justifyContent: 'center', marginTop: 1 }}>
                      <Icon name="checkmark" size={14} color={p.main} />
                    </View>
                    <Text style={{ flex: 1 }}>{o}</Text>
                  </View>
                ))}
              </Card>
            </View>
          ) : null}

          {data.modules && data.modules.length > 0 ? (
            <View>
              <SectionHeader title={t('course.syllabus')} />
              <Text variant="small" muted style={{ marginTop: -space.xs, marginBottom: space.sm }}>
                {t('course.modules', { count: data.modules.length })} · {t('common.lessons', { count: data.lessons_count ?? 0 })}
              </Text>
              <Card padded={false}>
                {data.modules.map((m, i) => (
                  <ModuleAccordion key={m.id} module={m} index={i} palette={p} initiallyOpen={i === 0} last={i === data.modules!.length - 1} />
                ))}
              </Card>
            </View>
          ) : null}

          <View>
            <SectionHeader title={t('course.chooseCohort')} />
            {cohorts.length === 0 ? (
              <Card>
                <Text muted>{t('course.noCohorts')}</Text>
              </Card>
            ) : (
              <View style={{ gap: space.sm }}>
                {cohorts.map((c) => (
                  <CohortOption key={c.id} cohort={c} palette={p} selected={c.id === effectiveCohortId} onPress={() => setCohortId(c.id)} />
                ))}
              </View>
            )}
          </View>
        </View>
      </ScrollView>

      {/* Sticky enroll CTA */}
      <View
        style={{
          flexDirection: 'row',
          alignItems: 'center',
          gap: space.md,
          paddingHorizontal: space.md,
          paddingVertical: space.sm,
          backgroundColor: colors.white,
          borderTopWidth: 1,
          borderTopColor: colors.sand200,
          ...shadow.raised,
        }}>
        <View style={{ flex: 1 }}>
          <Text variant="title" weight="bold" color={p.main}>
            {money(data.price_with_vat)}
          </Text>
          <Text variant="caption" muted>
            {t('common.inclVat')}
          </Text>
        </View>
        {enrollment ? (
          <Button
            title={t('course.goToCourse')}
            variant="track"
            color={p.main}
            icon="arrow-forward"
            iconDirectional
            iconPosition="end"
            onPress={() => router.push({ pathname: '/enrollment/[id]', params: { id: String(enrollment.id) } })}
          />
        ) : (
          <Button
            title={t('course.enroll')}
            variant="track"
            color={p.main}
            size="lg"
            disabled={!selected || !selected.is_enrollable || selected.seats_left <= 0}
            onPress={() => selected && router.push({ pathname: '/checkout', params: { cohortId: String(selected.id), slug: data.slug } })}
            style={{ minWidth: 150 }}
          />
        )}
      </View>
    </SafeAreaView>
  );
}

function ModuleAccordion({ module, index, palette, initiallyOpen, last }: { module: CourseModule; index: number; palette: TrackPalette; initiallyOpen?: boolean; last?: boolean }) {
  const { t } = useTranslation();
  const [open, setOpen] = useState(!!initiallyOpen);
  const minutes = module.lessons.reduce((s, l) => s + (l.duration_minutes ?? 0), 0);
  return (
    <View style={{ borderBottomWidth: last ? 0 : 1, borderBottomColor: colors.sand200 }}>
      <Pressable
        accessibilityRole="button"
        accessibilityState={{ expanded: open }}
        onPress={() => setOpen((v) => !v)}
        style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: space.sm, padding: space.md, opacity: pressed ? 0.8 : 1 })}>
        <View style={{ width: 28, height: 28, borderRadius: 8, backgroundColor: palette.tint, alignItems: 'center', justifyContent: 'center' }}>
          <Text variant="small" weight="bold" color={palette.main}>
            {index + 1}
          </Text>
        </View>
        <View style={{ flex: 1 }}>
          <Text weight="semibold" color={colors.brand900}>
            {module.title}
          </Text>
          <Text variant="caption" muted>
            {t('common.lessons', { count: module.lessons.length })} · {t('common.minutes', { count: minutes })}
          </Text>
        </View>
        <Icon name="chevron-down" size={18} color={colors.textMuted} style={{ transform: [{ rotate: open ? '180deg' : '0deg' }] }} />
      </Pressable>
      {open ? (
        <View style={{ paddingHorizontal: space.md, paddingBottom: space.sm, gap: 2 }}>
          {module.lessons.map((l) => (
            <View key={l.id} style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm, paddingVertical: 8, paddingStart: 40 }}>
              <Icon name={l.is_preview ? 'play-circle-outline' : 'lock-closed-outline'} size={16} color={l.is_preview ? palette.main : colors.textSubtle} />
              <Text variant="small" style={{ flex: 1 }}>
                {l.title}
              </Text>
              {l.is_preview ? <Pill label={t('course.preview')} color={palette.main} background={palette.tint} /> : null}
              {l.duration_minutes ? (
                <Text variant="caption" muted>
                  {t('common.minutes', { count: l.duration_minutes })}
                </Text>
              ) : null}
            </View>
          ))}
        </View>
      ) : null}
    </View>
  );
}

function CohortOption({ cohort, palette, selected, onPress }: { cohort: Cohort; palette: TrackPalette; selected: boolean; onPress: () => void }) {
  const { t } = useTranslation();
  const full = !cohort.is_enrollable || cohort.seats_left <= 0;
  return (
    <Pressable
      accessibilityRole="radio"
      accessibilityState={{ checked: selected, disabled: full }}
      disabled={full}
      onPress={onPress}
      style={({ pressed }) => ({
        padding: space.md,
        borderRadius: radius.md,
        borderWidth: selected ? 2 : 1,
        borderColor: selected ? palette.main : colors.sand200,
        backgroundColor: selected ? palette.tint : colors.white,
        opacity: full ? 0.55 : pressed ? 0.9 : 1,
        gap: space.sm,
      })}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm }}>
        <Icon name={selected ? 'radio-button-on' : 'radio-button-off'} size={22} color={selected ? palette.main : colors.textSubtle} />
        <View style={{ flex: 1 }}>
          <Text weight="semibold" color={colors.brand900}>
            {cohort.name}
          </Text>
          <Text variant="small" muted>
            {cohort.schedule_label}
          </Text>
        </View>
        <Pill
          label={full ? t('course.full') : t('course.seatsLeft', { count: cohort.seats_left })}
          color={full ? colors.danger : cohort.seats_left <= 5 ? colors.warning : colors.success}
          background={full ? colors.dangerTint : cohort.seats_left <= 5 ? colors.warningTint : colors.successTint}
        />
      </View>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: space.md, paddingStart: 34 }}>
        {cohort.starts_on ? <MetaItem icon="calendar-outline" label={t('course.starts', { date: longDate(cohort.starts_on) })} /> : null}
        {cohort.session_minutes ? <MetaItem icon="time-outline" label={t('course.sessionLength', { count: cohort.session_minutes })} /> : null}
      </View>
      {cohort.tutor ? (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm, paddingStart: 34 }}>
          <Avatar label={cohort.tutor.initials} size={32} color={palette.main} background={selected ? colors.white : palette.tint} />
          <View style={{ flex: 1 }}>
            <Text variant="small" weight="semibold">
              {cohort.tutor.name}
            </Text>
            {cohort.tutor.headline ? (
              <Text variant="caption" muted numberOfLines={1}>
                {cohort.tutor.headline}
              </Text>
            ) : null}
          </View>
        </View>
      ) : null}
    </Pressable>
  );
}
