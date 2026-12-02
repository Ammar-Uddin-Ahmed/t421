import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Course } from '@/api/types';
import { useDirection } from '@/i18n';
import { money, shortDate } from '@/lib/format';
import { radius, space, useTheme, useTrackPalette } from '@/theme';

import { Icon } from './Icon';
import { Card, HeroGlow, MetaItem, Pill, TrackBadge } from './primitives';
import { Text } from './Text';

/** Course card: track stripe · titles (EN/AR) · level · duration · next cohort · price incl. VAT. */
export function CourseCard({ course, enrolled, onPress }: { course: Course; enrolled?: boolean; onPress: () => void }) {
  const colors = useTheme();
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const p = useTrackPalette(course.track?.code);
  const cohort = course.next_cohort;
  const secondaryTitle = isArabic ? course.title_en : course.title_ar;

  return (
    <Card onPress={onPress} padded={false} accessibilityLabel={course.title} style={{ overflow: 'hidden', borderRadius: 24 }}>
      <View style={{ minHeight: 96, backgroundColor: p.deep, padding: space.md, justifyContent: 'flex-end', overflow: 'hidden' }}>
        <HeroGlow />
        {course.track?.code === 'quran' ? <View style={{ position: 'absolute', top: 0, start: 0, height: 3, width: '30%', backgroundColor: p.accent }} /> : null}
        <View style={{ flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', gap: space.sm }}>
          <TrackBadge code={course.track?.code} inverted />
          {secondaryTitle ? (
            <Text arabic={!isArabic} variant="title" weight="bold" color={colors.onBrand} numberOfLines={1} style={{ flexShrink: 1 }}>
              {secondaryTitle}
            </Text>
          ) : null}
        </View>
      </View>
      <View style={{ padding: space.md, gap: space.sm }}>
        <View style={{ flexDirection: 'row', gap: space.xs, flexWrap: 'wrap' }}>
          <Pill label={t(`levels.${course.level}`, { defaultValue: course.level_label })} color={p.text} background={p.tint} />
          {enrolled ? <Pill label={t('courses.enrolled')} color={colors.success} background={colors.successTint} icon="checkmark-circle" /> : null}
        </View>
        <Text variant="title" weight="bold" color={colors.ink}>
          {course.title}
        </Text>
        {course.summary && course.summary !== course.title ? (
          <Text variant="small" muted numberOfLines={2}>
            {course.summary}
          </Text>
        ) : null}
        <View style={{ flexDirection: 'row', gap: space.md, flexWrap: 'wrap' }}>
          {course.duration_weeks ? <MetaItem icon="calendar-outline" label={t('common.weeks', { count: course.duration_weeks })} /> : null}
          {course.lessons_count ? <MetaItem icon="book-outline" label={t('common.lessons', { count: course.lessons_count })} /> : null}
        </View>
        <View
          style={{
            flexDirection: 'row',
            alignItems: 'center',
            justifyContent: 'space-between',
            borderTopWidth: 1,
            borderTopColor: colors.line,
            paddingTop: space.sm,
            marginTop: space.xxs,
            gap: space.sm,
          }}>
          <View style={{ flex: 1 }}>
            <Text variant="caption" muted>
              {t('courses.nextCohort')}
            </Text>
            <Text variant="small" weight="semibold" numberOfLines={1}>
              {cohort ? `${t('courses.startsOn', { date: shortDate(cohort.starts_on) })} · ${cohort.weekly_day_name ?? ''} ${cohort.weekly_time ?? ''}` : t('courses.noCohort')}
            </Text>
          </View>
          <View style={{ alignItems: 'flex-end' }}>
            <Text variant="title" weight="bold" color={p.text}>
              {money(course.price_with_vat)}
            </Text>
            <Text variant="caption" muted>
              {t('common.inclVat')}
            </Text>
          </View>
          <View style={{ width: 34, height: 34, borderRadius: radius.pill, backgroundColor: p.tint, alignItems: 'center', justifyContent: 'center' }}>
            <Icon name="arrow-forward" size={16} color={p.text} directional />
          </View>
        </View>
      </View>
    </Card>
  );
}
