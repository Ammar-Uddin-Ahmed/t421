/**
 * A parent adds a course for their child: this app's courses with the groups the child can join. Choosing a group
 * opens the usual checkout with the child named on the order; the seat goes to the child, who opens it in kids mode.
 */
import { router, useLocalSearchParams } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useChild, useChildCourses } from '@/api/hooks';
import { PageHero } from '@/components/Riwaq';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { longDate, money2 } from '@/lib/format';
import { Button, Card, Text } from '@/ui';

export default function ChildCourses() {
  const { t } = useTranslation();
  const { id: rawId } = useLocalSearchParams<{ id: string }>();
  const id = Number(rawId);
  const child = useChild(id);
  const courses = useChildCourses(id);

  if (child.isLoading || courses.isLoading) return <V2Screen edges={[]}><V2Loading /></V2Screen>;
  if (courses.isError || !courses.data) return <V2Screen edges={[]}><V2Error error={courses.error} onRetry={() => courses.refetch()} /></V2Screen>;

  const name = child.data?.nickname ?? '';
  const list = courses.data.available;

  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      <PageHero icon="book" eyebrow={name} title={t('parent.addCourseFor', { name })} />
      <Text tone="muted">{t('parent.addCourseIntro', { name })}</Text>

      {!courses.data.can_add ? (
        <Card><Text tone="muted">{t('parent.cannotAddCourse')}</Text></Card>
      ) : list.length === 0 ? (
        <Card><Text tone="muted">{t('parent.noCourses')}</Text></Card>
      ) : (
        list.map((course) => (
          <Card key={course.id} style={{ gap: 12 }} testID="child-course-option">
            <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 12 }}>
              <View style={{ flex: 1 }}>
                <Text variant="h3">{course.title}</Text>
                {course.level ? <Text variant="sm" tone="muted">{course.level}</Text> : null}
              </View>
              <Text weight="semibold">{money2(course.price_with_vat)}</Text>
            </View>
            {course.groups.length === 0 ? (
              <Text variant="sm" tone="muted">{t('parent.noGroups')}</Text>
            ) : (
              course.groups.map((g) => (
                <View key={g.id} style={{ gap: 8 }}>
                  <Text weight="semibold">{g.name}</Text>
                  <Text variant="sm" tone="muted">
                    {t('parent.groupStarts', { date: longDate(g.starts_on) })} · {g.schedule} · {t('parent.seatsLeft', { count: g.seats_left })}
                  </Text>
                  <Button
                    label={t('parent.chooseAndPay')}
                    variant="gold"
                    iconEnd="chevron"
                    full
                    testID={`choose-group-${g.id}`}
                    onPress={() => router.push({ pathname: '/checkout', params: { cohortId: String(g.id), slug: course.slug, childId: String(id) } })}
                  />
                </View>
              ))
            )}
          </Card>
        ))
      )}
    </V2Screen>
  );
}
