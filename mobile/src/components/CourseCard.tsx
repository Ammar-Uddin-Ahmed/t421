import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Course } from '@/api/types';
import { useDirection } from '@/i18n';
import { money, shortDate } from '@/lib/format';
import { useRiwaq, useTheme } from '@/theme';
import { Card, Chip, HeroPanel, Icon, Text } from '@/ui';

import { MetaLine, TrackLabel } from './CourseParts';
import { ArchFrame } from './Riwaq';

/**
 * Course card (design v5). Lisan Pro: an ink band header with the star lattice and a hairline gold frame, then level, title, meta,
 * next cohort and price, start-aligned. Lisan Quran: a soft round card with a small emerald arch at the top and centred text.
 */
export function CourseCard({ course, enrolled, onPress }: { course: Course; enrolled?: boolean; onPress: () => void }) {
  const r = useRiwaq();
  if (r.calm) return <CalmCourseCard course={course} enrolled={enrolled} onPress={onPress} />;
  return <CorporateCourseCard course={course} enrolled={enrolled} onPress={onPress} />;
}

function CalmCourseCard({ course, enrolled, onPress }: { course: Course; enrolled?: boolean; onPress: () => void }) {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const cohort = course.next_cohort;
  const secondaryTitle = isArabic ? course.title_en : course.title_ar;
  const cohortLine = cohort
    ? `${t('courses.startsOn', { date: shortDate(cohort.starts_on) })} · ${[cohort.weekly_day_name, cohort.weekly_time].filter(Boolean).join(' ')}`
    : t('courses.noCohort');
  return (
    <Card onPress={onPress} padding={18} accessibilityLabel={course.title} style={{ alignItems: 'center', gap: 10 }}>
      <ArchFrame size={116}>
        <Icon name="book" size={28} color={c.onBrand} />
      </ArchFrame>
      <View style={{ flexDirection: 'row', gap: 8, flexWrap: 'wrap', justifyContent: 'center' }}>
        <Chip label={t(`levels.${course.level}`, { defaultValue: course.level_label })} tone="em" />
        {course.cefr_level ? <Chip label={`CEFR ${course.cefr_level}`} tone="gold" accessibilityLabel={course.cefr_label ?? undefined} /> : null}
        {enrolled ? <Chip label={t('courses.enrolled')} tone="ok" icon="check" /> : null}
        {course.is_demo ? <Chip label={t('courses.demo')} tone="gold" testID="demo-chip" /> : null}
      </View>
      <Text variant="h3" align="center">
        {course.title}
      </Text>
      {secondaryTitle ? (
        <Text arabic={!isArabic} align="center" color={r.highlight} numberOfLines={1}>
          {secondaryTitle}
        </Text>
      ) : null}
      {course.summary && course.summary !== course.title ? (
        <Text variant="sm" tone="muted" align="center" numberOfLines={3}>
          {course.summary}
        </Text>
      ) : null}
      <View style={{ flexDirection: 'row', gap: 16, flexWrap: 'wrap', justifyContent: 'center' }}>
        {course.duration_weeks ? <MetaLine icon="calendar" label={t('common.weeks', { count: course.duration_weeks })} /> : null}
        {course.lessons_count ? <MetaLine icon="book" label={t('common.lessons', { count: course.lessons_count })} /> : null}
      </View>
      <View style={{ alignSelf: 'stretch', height: 1, backgroundColor: r.rule, opacity: 0.6 }} />
      <Text variant="sm" tone="muted" align="center" numberOfLines={2}>
        {t('courses.nextCohort')}: {cohortLine}
      </Text>
      <View style={{ alignItems: 'center' }}>
        <Text variant="h3" tone="em">
          {money(course.price_with_vat)}
        </Text>
        <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>
          {t('common.inclVat')}
        </Text>
      </View>
    </Card>
  );
}

function CorporateCourseCard({ course, enrolled, onPress }: { course: Course; enrolled?: boolean; onPress: () => void }) {
  const c = useTheme();
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const quran = course.track?.code === 'quran';
  const cohort = course.next_cohort;
  const secondaryTitle = isArabic ? course.title_en : course.title_ar;
  const cohortLine = cohort
    ? `${t('courses.startsOn', { date: shortDate(cohort.starts_on) })} · ${[cohort.weekly_day_name, cohort.weekly_time].filter(Boolean).join(' ')}`
    : t('courses.noCohort');

  return (
    <Card onPress={onPress} padding={0} accessibilityLabel={course.title} style={{ overflow: 'hidden' }}>
      <HeroPanel tone={quran ? 'em' : 'teal'} padding={16} style={{ borderRadius: 0, minHeight: 92, justifyContent: 'flex-end' }}>
        <View style={{ flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', gap: 12 }}>
          <TrackLabel code={course.track?.code} onPanel />
          {secondaryTitle ? (
            <Text arabic={!isArabic} variant="h3" color={c.onBrand} numberOfLines={1} style={{ flexShrink: 1 }}>
              {secondaryTitle}
            </Text>
          ) : null}
        </View>
      </HeroPanel>
      <View style={{ padding: 16, gap: 12 }}>
        <View style={{ flexDirection: 'row', gap: 8, flexWrap: 'wrap' }}>
          <Chip label={t(`levels.${course.level}`, { defaultValue: course.level_label })} tone={quran ? 'em' : 'teal'} />
          {enrolled ? <Chip label={t('courses.enrolled')} tone="ok" icon="check" /> : null}
          {course.is_demo ? <Chip label={t('courses.demo')} tone="gold" testID="demo-chip" /> : null}
        </View>
        <Text variant="h3">{course.title}</Text>
        {course.summary && course.summary !== course.title ? (
          <Text variant="sm" tone="muted" numberOfLines={2}>
            {course.summary}
          </Text>
        ) : null}
        <View style={{ flexDirection: 'row', gap: 16, flexWrap: 'wrap' }}>
          {course.duration_weeks ? <MetaLine icon="calendar" label={t('common.weeks', { count: course.duration_weeks })} /> : null}
          {course.lessons_count ? <MetaLine icon="book" label={t('common.lessons', { count: course.lessons_count })} /> : null}
        </View>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, borderTopWidth: 1, borderTopColor: c.line, paddingTop: 12 }}>
          <View style={{ flex: 1 }}>
            <Text variant="cap" tone="muted">
              {t('courses.nextCohort')}
            </Text>
            <Text variant="sm" weight="semibold" numberOfLines={2}>
              {cohortLine}
            </Text>
          </View>
          <View style={{ alignItems: 'flex-end' }}>
            <Text variant="h3" tone={quran ? 'em' : 'teal'}>
              {money(course.price_with_vat)}
            </Text>
            <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>
              {t('common.inclVat')}
            </Text>
          </View>
          <View style={{ width: 36, height: 36, borderRadius: 18, backgroundColor: quran ? c.emT : c.tealT, alignItems: 'center', justifyContent: 'center' }}>
            <Icon name="chevron" size={18} color={quran ? c.emX : c.tealX} />
          </View>
        </View>
      </View>
    </Card>
  );
}
