import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Course } from '@/api/types';
import { useDirection } from '@/i18n';
import { money, shortDate } from '@/lib/format';
import { colors, radius, space, trackPalette } from '@/theme';

import { Icon } from './Icon';
import { Card, MetaItem, Pill } from './primitives';
import { Text } from './Text';

/** Course card: track stripe · titles (EN/AR) · level · duration · next cohort · price incl. VAT. */
export function CourseCard({ course, enrolled, onPress }: { course: Course; enrolled?: boolean; onPress: () => void }) {
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const p = trackPalette(course.track?.code);
  const cohort = course.next_cohort;
  const secondaryTitle = isArabic ? course.title_en : course.title_ar;

  return (
    <Card onPress={onPress} padded={false} accessibilityLabel={course.title} style={{ overflow: 'hidden' }}>
      <View style={{ height: 6, backgroundColor: p.main }} />
      {course.track?.code === 'quran' ? <View style={{ height: 2, backgroundColor: p.accent, marginTop: -2, width: '30%' }} /> : null}
      <View style={{ padding: space.md, gap: space.sm }}>
        <View style={{ flexDirection: 'row', gap: space.xs, flexWrap: 'wrap' }}>
          <Pill label={t(`levels.${course.level}`, { defaultValue: course.level_label })} color={p.main} background={p.tint} />
          {enrolled ? <Pill label={t('courses.enrolled')} color={colors.success} background={colors.successTint} icon="checkmark-circle" /> : null}
        </View>
        <View>
          <Text variant="title" weight="bold" color={colors.brand900}>
            {course.title}
          </Text>
          {secondaryTitle ? (
            <Text arabic={!isArabic} variant="small" muted numberOfLines={1}>
              {secondaryTitle}
            </Text>
          ) : null}
        </View>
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
            borderTopColor: colors.sand200,
            paddingTop: space.sm,
            marginTop: space.xxs,
            gap: space.sm,
          }}>
          <View style={{ flex: 1 }}>
            <Text variant="caption" muted>
              {t('courses.nextCohort')}
            </Text>
            <Text variant="small" weight="medium" numberOfLines={1}>
              {cohort ? `${t('courses.startsOn', { date: shortDate(cohort.starts_on) })} · ${cohort.weekly_day_name ?? ''} ${cohort.weekly_time ?? ''}` : t('courses.noCohort')}
            </Text>
          </View>
          <View style={{ alignItems: 'flex-end' }}>
            <Text variant="title" weight="bold" color={p.main}>
              {money(course.price_with_vat)}
            </Text>
            <Text variant="caption" muted>
              {t('common.inclVat')}
            </Text>
          </View>
          <View style={{ width: 32, height: 32, borderRadius: radius.pill, backgroundColor: p.tint, alignItems: 'center', justifyContent: 'center' }}>
            <Icon name="arrow-forward" size={16} color={p.main} directional />
          </View>
        </View>
      </View>
    </Card>
  );
}
