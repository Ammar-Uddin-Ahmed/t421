import { router, useLocalSearchParams } from 'expo-router';
import { useMemo, useState } from 'react';
import { Pressable, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { useCourse, useEnrollments } from '@/api/hooks';
import type { Cohort, CourseModule } from '@/api/types';
import { MetaLine, SectionTitle } from '@/components/CourseParts';
import { ErrorState, LoadingState } from '@/components/States';
import { useDirection } from '@/i18n';
import { longDate, money } from '@/lib/format';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { space, useRiwaq, useTheme } from '@/theme';
import { Avatar, Button, Card, Chip, CurvedHeader, Icon, RadioOption, SoftCard, Text } from '@/ui';

export default function CourseDetail() {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const { slug } = useLocalSearchParams<{ slug: string }>();
  const course = useCourse(slug);
  const enrollments = useEnrollments();
  const [cohortId, setCohortId] = useState<number | null>(null);

  const data = course.data;
  const enrollment = useMemo(() => enrollments.data?.find((e) => e.course.id === data?.id), [enrollments.data, data?.id]);
  const cohorts = data?.cohorts ?? [];

  if (course.isLoading) return <LoadingState style={{ flex: 1 }} />;
  if (!data) return <ErrorState error={course.error} onRetry={() => course.refetch()} />;

  const quran = data.track?.code === 'quran';
  const secondaryTitle = isArabic ? data.title_en : data.title_ar;
  // Default to the first cohort with seats until the learner picks one.
  const effectiveCohortId = cohortId ?? cohorts.find((x) => x.is_enrollable && x.seats_left > 0)?.id ?? null;
  const subtitle = [quran ? t('tracks.quran') : t('tracks.pro'), t(`levels.${data.level}`, { defaultValue: data.level_label }), data.cefr_level ? `CEFR ${data.cefr_level}` : null, data.duration_weeks ? t('common.weeks', { count: data.duration_weeks }) : null].filter(Boolean).join(' · ');
  const selected = cohorts.find((x) => x.id === effectiveCohortId);
  const canEnroll = !!selected && selected.is_enrollable && selected.seats_left > 0;

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1, backgroundColor: c.paper }}>
      <ScrimScrollView contentContainerStyle={{ paddingBottom: space.xl }}>
        <CurvedHeader back eyebrow={t('riwaq.coursesEyebrow')} title={data.title} subtitle={subtitle} />
        <View style={{ padding: 20, gap: 24 }}>
        {secondaryTitle || (data.summary && data.summary !== data.title) ? (
          <View style={{ gap: 6 }}>
            {secondaryTitle ? (
              <Text arabic={!isArabic} variant="lead" color={r.highlight} align={r.calm ? 'center' : undefined}>
                {secondaryTitle}
              </Text>
            ) : null}
            {data.summary && data.summary !== data.title ? <Text tone="muted" align={r.calm ? 'center' : undefined}>{data.summary}</Text> : null}
          </View>
        ) : null}

        {enrollment ? (
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, backgroundColor: c.okT, borderRadius: 16, padding: 14 }}>
            <Icon name="check" size={20} color={c.ok} />
            <Text weight="semibold" tone="ok" style={{ flex: 1 }}>
              {t('course.alreadyEnrolled')}
            </Text>
          </View>
        ) : null}

        {data.description ? (
          <View>
            <SectionTitle title={t('course.about')} />
            <Text tone="muted">{data.description}</Text>
          </View>
        ) : null}

        {data.outcomes && data.outcomes.length > 0 ? (
          <View>
            <SectionTitle title={t('course.outcomes')} />
            <Card style={{ gap: 12 }}>
              {data.outcomes.map((o, i) => (
                <View key={i} style={{ flexDirection: 'row', gap: 12, alignItems: 'flex-start' }}>
                  <View style={{ width: 24, height: 24, borderRadius: 12, backgroundColor: quran ? c.emT : c.tealT, alignItems: 'center', justifyContent: 'center', marginTop: 1 }}>
                    <Icon name="check" size={14} color={quran ? c.emX : c.tealX} />
                  </View>
                  <Text style={{ flex: 1 }}>{o}</Text>
                </View>
              ))}
            </Card>
          </View>
        ) : null}

        {data.modules && data.modules.length > 0 ? (
          <View>
            <SectionTitle title={t('course.syllabus')} hint={`${t('course.modules', { count: data.modules.length })} · ${t('common.lessons', { count: data.lessons_count ?? 0 })}`} />
            <Card padding={0}>
              {data.modules.map((m, i) => (
                <ModuleAccordion key={m.id} module={m} index={i} quran={quran} initiallyOpen={i === 0} last={i === data.modules!.length - 1} />
              ))}
            </Card>
          </View>
        ) : null}

        <View>
          <SectionTitle title={t('course.chooseCohort')} />
          {cohorts.length === 0 ? (
            <SoftCard>
              <Text tone="muted">{t('course.noCohorts')}</Text>
            </SoftCard>
          ) : (
            <View role="radiogroup" accessibilityLabel={t('course.chooseCohort')} style={{ gap: 10 }}>
              {cohorts.map((x) => (
                <CohortOption key={x.id} cohort={x} selected={x.id === effectiveCohortId} onPress={() => setCohortId(x.id)} />
              ))}
              {selected && (selected.tutor || selected.session_minutes) ? (
                <SoftCard padding={14} style={{ gap: 10 }}>
                  {selected.session_minutes ? <MetaLine icon="video" label={t('course.sessionLength', { count: selected.session_minutes })} /> : null}
                  {selected.tutor ? (
                    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
                      <Avatar initials={selected.tutor.initials} size="m" label={selected.tutor.name} />
                      <View style={{ flex: 1 }}>
                        <Text variant="sm" weight="semibold">
                          {selected.tutor.name}
                        </Text>
                        {selected.tutor.verified ? (
                          <Text variant="sm" tone="teal" weight="semibold" testID="verified-tutor">
                            {t('course.verifiedTutor')}
                          </Text>
                        ) : null}
                        {selected.tutor.headline ? (
                          <Text variant="sm" tone="muted" numberOfLines={2}>
                            {selected.tutor.headline}
                          </Text>
                        ) : null}
                      </View>
                    </View>
                  ) : null}
                </SoftCard>
              ) : null}
            </View>
          )}
        </View>
        </View>
      </ScrimScrollView>

      {/* Enroll bar: total (incl. VAT) and the action */}
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 16, paddingHorizontal: 20, paddingVertical: 12, backgroundColor: c.card, borderTopLeftRadius: r.radius.hero, borderTopRightRadius: r.radius.hero, borderTopWidth: 1, borderTopColor: c.line, boxShadow: r.float }}>
        <View style={{ flex: 1 }}>
          <Text variant="cap" tone="muted">
            {t('course.total')}
          </Text>
          <Text variant="h2" tone={quran ? 'em' : 'teal'}>
            {money(data.price_with_vat)}
          </Text>
          <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>
            {t('common.inclVat')}
          </Text>
        </View>
        {enrollment ? (
          <Button
            label={t('course.goToCourse')}
            size="lg"
            variant="gold"
            iconEnd="chevron"
            onPress={() => router.push({ pathname: '/enrollment/[id]', params: { id: String(enrollment.id) } })}
          />
        ) : (
          <Button
            label={t('course.enroll')}
            size="lg"
            variant="gold"
            disabled={!canEnroll}
            onPress={() => selected && router.push({ pathname: '/checkout', params: { cohortId: String(selected.id), slug: data.slug } })}
          />
        )}
      </View>
    </SafeAreaView>
  );
}

function ModuleAccordion({ module, index, quran, initiallyOpen, last }: { module: CourseModule; index: number; quran: boolean; initiallyOpen?: boolean; last?: boolean }) {
  const c = useTheme();
  const { t } = useTranslation();
  const [open, setOpen] = useState(!!initiallyOpen);
  const minutes = module.lessons.reduce((s, l) => s + (l.duration_minutes ?? 0), 0);
  return (
    <View style={{ borderBottomWidth: last ? 0 : 1, borderBottomColor: c.line }}>
      <Pressable
        role="button"
        accessibilityLabel={module.title}
        aria-expanded={open}
        onPress={() => setOpen((v) => !v)}
        style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: 12, padding: 16, minHeight: 64, opacity: pressed ? 0.85 : 1 })}>
        <View style={{ width: 32, height: 32, borderRadius: 10, backgroundColor: quran ? c.emT : c.tealT, alignItems: 'center', justifyContent: 'center' }}>
          <Text variant="sm" weight="semibold" tone={quran ? 'em' : 'teal'}>
            {index + 1}
          </Text>
        </View>
        <View style={{ flex: 1 }}>
          <Text weight="semibold">{module.title}</Text>
          <Text variant="sm" tone="muted">
            {t('common.lessons', { count: module.lessons.length })} · {t('common.minutes', { count: minutes })}
          </Text>
        </View>
        <View style={{ transform: [{ rotate: open ? '180deg' : '0deg' }] }}>
          <Icon name="chevron-down" size={20} color={c.ink2} />
        </View>
      </Pressable>
      {open ? (
        <View style={{ paddingHorizontal: 16, paddingBottom: 12 }}>
          {module.lessons.map((l) => (
            <View key={l.id} style={{ flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 44, paddingStart: 44 }}>
              <Icon name={l.is_preview ? 'play' : 'lock'} size={16} color={l.is_preview ? (quran ? c.emX : c.tealX) : c.ink2} />
              <Text variant="sm" style={{ flex: 1 }}>
                {l.title}
              </Text>
              {l.is_preview ? (
                <Chip label={t('course.preview')} tone={quran ? 'em' : 'teal'} />
              ) : (
                <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>
                  {t('course.locked')}
                </Text>
              )}
              {l.duration_minutes ? (
                <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>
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

function CohortOption({ cohort, selected, onPress }: { cohort: Cohort; selected: boolean; onPress: () => void }) {
  const { t } = useTranslation();
  const full = !cohort.is_enrollable || cohort.seats_left <= 0;
  const sub = [cohort.schedule_label, cohort.starts_on ? t('course.starts', { date: longDate(cohort.starts_on) }) : null].filter(Boolean).join(' · ');
  return (
    <View style={{ opacity: full ? 0.6 : 1 }}>
      <RadioOption
        label={cohort.name}
        sublabel={sub}
        selected={selected}
        onPress={full ? undefined : onPress}
        trailing={
          full ? (
            <Chip label={t('course.full')} tone="bad" icon="x" />
          ) : (
            <Chip label={t('course.seatsLeft', { count: cohort.seats_left })} tone={cohort.seats_left <= 5 ? 'gold' : 'ok'} icon={cohort.seats_left <= 5 ? 'info' : 'check'} />
          )
        }
      />
    </View>
  );
}
